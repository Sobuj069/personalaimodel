<?php

namespace App\Services;

use App\Models\BiometricCredential;
use RuntimeException;

class WebAuthnService
{
    public static function base64UrlEncode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $encoded): string
    {
        $pad = (4 - strlen($encoded) % 4) % 4;
        $raw = base64_decode(strtr($encoded, '-_', '+/').str_repeat('=', $pad), true);
        if ($raw === false) {
            throw new RuntimeException('Invalid base64url encoding.');
        }

        return $raw;
    }

    public function generateChallenge(): string
    {
        return self::base64UrlEncode(random_bytes(32));
    }

    /**
     * Validate a WebAuthn registration response and return extracted PEM public key + sign count.
     *
     * @return array{credential_id: string, public_key_pem: string, sign_count: int}
     */
    public function verifyRegistration(
        string $credentialIdB64Url,
        string $clientDataJsonB64Url,
        string $attestationObjectB64Url,
        ?string $publicKeySpkiB64Url,
        string $expectedChallenge,
        string $expectedRpId,
    ): array {
        $clientDataRaw = self::base64UrlDecode($clientDataJsonB64Url);
        $clientData = json_decode($clientDataRaw, true);

        if (! is_array($clientData)) {
            throw new RuntimeException('Invalid WebAuthn clientDataJSON.');
        }
        if (($clientData['type'] ?? '') !== 'webauthn.create') {
            throw new RuntimeException('Invalid WebAuthn ceremony type.');
        }
        if (! hash_equals($expectedChallenge, (string) ($clientData['challenge'] ?? ''))) {
            throw new RuntimeException('WebAuthn challenge mismatch.');
        }
        $this->assertOriginMatchesRpId((string) ($clientData['origin'] ?? ''), $expectedRpId);

        $attBin = self::base64UrlDecode($attestationObjectB64Url);
        $offset = 0;
        $att = $this->decodeCbor($attBin, $offset);
        if (! is_array($att) || ! isset($att['authData']) || ! is_string($att['authData'])) {
            throw new RuntimeException('Invalid WebAuthn attestationObject.');
        }

        $authData = $att['authData'];
        if (strlen($authData) < 55) {
            throw new RuntimeException('Authenticator data too short.');
        }

        $rpIdHash = substr($authData, 0, 32);
        if (! hash_equals(hash('sha256', $expectedRpId, true), $rpIdHash)) {
            throw new RuntimeException('RP ID hash mismatch.');
        }

        $flags = ord($authData[32]);
        if (($flags & 0x01) === 0) {
            throw new RuntimeException('User presence flag missing.');
        }

        $signCount = unpack('N', substr($authData, 33, 4))[1];
        $pem = null;

        // 1. Prefer SPKI DER public key when provided by modern browsers (Chrome/Edge/Safari)
        if ($publicKeySpkiB64Url !== null && $publicKeySpkiB64Url !== '') {
            $spkiDer = self::base64UrlDecode($publicKeySpkiB64Url);
            $candidatePem = "-----BEGIN PUBLIC KEY-----\n"
                .chunk_split(base64_encode($spkiDer), 64, "\n")
                ."-----END PUBLIC KEY-----\n";
            if (openssl_pkey_get_public($candidatePem) !== false) {
                $pem = $candidatePem;
            }
        }

        // 2. Fallback: extract COSE public key directly from authData attestedCredentialData
        if ($pem === null && ($flags & 0x40) !== 0) {
            $credIdLen = unpack('n', substr($authData, 53, 2))[1];
            $coseOffset = 55 + $credIdLen;
            $coseKey = $this->decodeCbor($authData, $coseOffset);
            $pem = $this->coseKeyToPem($coseKey);
        }

        if ($pem === null || openssl_pkey_get_public($pem) === false) {
            throw new RuntimeException('Could not extract valid biometric public key.');
        }

        return [
            'credential_id' => $credentialIdB64Url,
            'public_key_pem' => $pem,
            'sign_count' => (int) $signCount,
        ];
    }

    /**
     * Cryptographically verify a WebAuthn biometric login assertion against the stored public key.
     */
    public function verifyAssertion(
        BiometricCredential $credential,
        string $clientDataJsonB64Url,
        string $authenticatorDataB64Url,
        string $signatureB64Url,
        string $expectedChallenge,
        string $expectedRpId,
    ): int {
        $clientDataRaw = self::base64UrlDecode($clientDataJsonB64Url);
        $clientData = json_decode($clientDataRaw, true);

        if (! is_array($clientData)) {
            throw new RuntimeException('Invalid clientDataJSON.');
        }
        if (($clientData['type'] ?? '') !== 'webauthn.get') {
            throw new RuntimeException('Invalid assertion ceremony type.');
        }
        if (! hash_equals($expectedChallenge, (string) ($clientData['challenge'] ?? ''))) {
            throw new RuntimeException('Biometric challenge expired or invalid.');
        }
        $this->assertOriginMatchesRpId((string) ($clientData['origin'] ?? ''), $expectedRpId);

        $authData = self::base64UrlDecode($authenticatorDataB64Url);
        if (strlen($authData) < 37) {
            throw new RuntimeException('Authenticator data invalid.');
        }

        $rpIdHash = substr($authData, 0, 32);
        if (! hash_equals(hash('sha256', $expectedRpId, true), $rpIdHash)) {
            throw new RuntimeException('RP ID hash mismatch.');
        }

        $flags = ord($authData[32]);
        if (($flags & 0x01) === 0) {
            throw new RuntimeException('Biometric user presence check failed.');
        }

        $signature = self::base64UrlDecode($signatureB64Url);
        $signedPayload = $authData.hash('sha256', $clientDataRaw, true);

        $verified = openssl_verify($signedPayload, $signature, $credential->public_key_pem, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            throw new RuntimeException('Cryptographic biometric signature verification failed.');
        }

        $newSignCount = (int) unpack('N', substr($authData, 33, 4))[1];
        if ($newSignCount > 0 && $credential->sign_count > 0 && $newSignCount <= $credential->sign_count) {
            throw new RuntimeException('Possible cloned biometric authenticator detected.');
        }

        return $newSignCount;
    }

    /**
     * Compute Euclidean distance between two 128-point Face ID descriptors.
     *
     * @param  array<int, float>  $a
     * @param  array<int, float>  $b
     */
    public function faceDistance(array $a, array $b): float
    {
        if (count($a) !== 128 || count($b) !== 128) {
            return 999.0;
        }
        $sum = 0.0;
        for ($i = 0; $i < 128; $i++) {
            $d = (float) $a[$i] - (float) $b[$i];
            $sum += $d * $d;
        }

        return sqrt($sum);
    }

    private function assertOriginMatchesRpId(string $origin, string $expectedRpId): void
    {
        $host = strtolower((string) parse_url($origin, PHP_URL_HOST));
        $rp = strtolower($expectedRpId);
        if ($host === '' || ($host !== $rp && ! str_ends_with($host, '.'.$rp))) {
            throw new RuntimeException("Origin '{$host}' does not match RP ID '{$rp}'.");
        }
    }

    private function coseKeyToPem(mixed $cose): ?string
    {
        if (! is_array($cose)) {
            return null;
        }
        $kty = $cose[1] ?? null;

        // EC2 P-256 (ES256): kty=2, crv(-1)=1, x(-2)=32 bytes, y(-3)=32 bytes
        if ($kty === 2 && ($cose[-1] ?? null) === 1 && isset($cose[-2], $cose[-3])) {
            $x = (string) $cose[-2];
            $y = (string) $cose[-3];
            if (strlen($x) === 32 && strlen($y) === 32) {
                // Standard ASN.1 DER SubjectPublicKeyInfo prefix for prime256v1 uncompressed EC point
                $derPrefix = hex2bin('3059301306072a8648ce3d020106082a8648ce3d03010703420004');
                $der = $derPrefix.$x.$y;

                return "-----BEGIN PUBLIC KEY-----\n"
                    .chunk_split(base64_encode($der), 64, "\n")
                    ."-----END PUBLIC KEY-----\n";
            }
        }

        return null;
    }

    /**
     * Minimal RFC 8949 CBOR decoder sufficient for WebAuthn attestationObject & COSE keys.
     */
    private function decodeCbor(string $bin, int &$offset): mixed
    {
        if ($offset >= strlen($bin)) {
            throw new RuntimeException('Unexpected end of CBOR data.');
        }

        $initial = ord($bin[$offset++]);
        $major = $initial >> 5;
        $info = $initial & 0x1F;

        $readLen = function () use ($bin, &$offset, $info): int {
            if ($info < 24) {
                return $info;
            }
            if ($info === 24) {
                return ord($bin[$offset++]);
            }
            if ($info === 25) {
                $val = unpack('n', substr($bin, $offset, 2))[1];
                $offset += 2;

                return $val;
            }
            if ($info === 26) {
                $val = unpack('N', substr($bin, $offset, 4))[1];
                $offset += 4;

                return $val;
            }
            if ($info === 27) {
                $val = unpack('J', substr($bin, $offset, 8))[1];
                $offset += 8;

                return (int) $val;
            }
            throw new RuntimeException('Unsupported CBOR length info.');
        };

        return match ($major) {
            0 => $readLen(),
            1 => -1 - $readLen(),
            2, 3 => (function () use ($bin, &$offset, $readLen): string {
                $len = $readLen();
                $str = substr($bin, $offset, $len);
                $offset += $len;

                return $str;
            })(),
            4 => (function () use ($bin, &$offset, $readLen): array {
                $len = $readLen();
                $arr = [];
                for ($i = 0; $i < $len; $i++) {
                    $arr[] = $this->decodeCbor($bin, $offset);
                }

                return $arr;
            })(),
            5 => (function () use ($bin, &$offset, $readLen): array {
                $len = $readLen();
                $map = [];
                for ($i = 0; $i < $len; $i++) {
                    $k = $this->decodeCbor($bin, $offset);
                    $v = $this->decodeCbor($bin, $offset);
                    $map[$k] = $v;
                }

                return $map;
            })(),
            7 => match ($info) {
                20 => false,
                21 => true,
                22, 23 => null,
                default => null,
            },
            default => null,
        };
    }
}
