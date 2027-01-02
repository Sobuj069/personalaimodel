<?php

namespace Tests\Feature;

use App\Models\BiometricCredential;
use App\Models\KnownFace;
use App\Models\User;
use App\Services\WebAuthnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BiometricAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_webauthn_passkey_registration_locks_password_login_and_unlocks_with_cryptographic_signature(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@myai.local',
            'password' => Hash::make('assistant123'),
        ]);

        // Generate a real ECDSA P-256 keypair (same algorithm used by Android/iOS/Windows Hello)
        $keyConfig = [
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => 'prime256v1',
        ];
        $windowsOpenSslCnf = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf';
        if (is_file($windowsOpenSslCnf)) {
            $keyConfig['config'] = $windowsOpenSslCnf;
        }
        $keyPair = openssl_pkey_new($keyConfig);
        $this->assertNotFalse($keyPair, 'OpenSSL EC P-256 key generation failed.');

        $details = openssl_pkey_get_details($keyPair);
        $pubPem = (string) $details['key'];
        $spkiDer = base64_decode(preg_replace('/-----(BEGIN|END) PUBLIC KEY-----|\s+/', '', $pubPem), true);
        $this->assertIsString($spkiDer);

        // 1. Fetch WebAuthn registration options while logged in
        $optRes = $this->actingAs($user)->postJson('/api/biometric/passkey/register/options');
        $optRes->assertOk()->assertJsonPath('ok', true);

        $challenge = (string) $optRes->json('publicKey.challenge');
        $rpId = (string) $optRes->json('publicKey.rp.id');
        $credentialId = WebAuthnService::base64UrlEncode(random_bytes(32));

        $regClientDataRaw = json_encode([
            'type' => 'webauthn.create',
            'challenge' => $challenge,
            'origin' => 'http://'.$rpId,
        ], JSON_THROW_ON_ERROR);

        $rawCredId = WebAuthnService::base64UrlDecode($credentialId);
        $authData = hash('sha256', $rpId, true)
            .chr(0x45) // UP + UV + AT flags
            .pack('N', 0)
            .str_repeat("\x00", 16) // AAGUID
            .pack('n', strlen($rawCredId))
            .$rawCredId;

        // Minimal CBOR map: { "authData": <bytes> }
        $attObjBin = $this->encodeSimpleCborMap(['authData' => $authData]);

        // 2. Verify registration — auto-enables Biometric-Only Lock
        $regRes = $this->actingAs($user)->postJson('/api/biometric/passkey/register/verify', [
            'device_name' => 'Sobuj Pixel Fingerprint',
            'credential_id' => $credentialId,
            'client_data_json' => WebAuthnService::base64UrlEncode($regClientDataRaw),
            'attestation_object' => WebAuthnService::base64UrlEncode($attObjBin),
            'public_key_spki' => WebAuthnService::base64UrlEncode($spkiDer),
        ]);

        $regRes->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('biometric_only_login', true);

        $this->assertDatabaseHas('biometric_credentials', [
            'user_id' => $user->id,
            'device_name' => 'Sobuj Pixel Fingerprint',
            'credential_id' => $credentialId,
        ]);

        // 3. Log out and verify password UI is hidden & POST /login is blocked (HTTP 403)
        $this->post('/logout');
        $this->assertGuest();

        $this->get('/login')
            ->assertOk()
            ->assertSee('PASSWORD LOGIN DISABLED')
            ->assertSee('Unlock with Fingerprint / Face ID')
            ->assertDontSee('name="password"', false);

        $this->post('/login', [
            'email' => 'owner@myai.local',
            'password' => 'assistant123',
        ])->assertForbidden();
        $this->assertGuest();

        // 4. Reject forged biometric signature
        $badOptRes = $this->postJson('/auth/biometric/passkey/options');
        $badOptRes->assertOk();
        $badChallenge = (string) $badOptRes->json('publicKey.challenge');

        $badClientDataRaw = json_encode([
            'type' => 'webauthn.get',
            'challenge' => $badChallenge,
            'origin' => 'http://'.$rpId,
        ], JSON_THROW_ON_ERROR);
        $badAuthData = hash('sha256', $rpId, true).chr(0x05).pack('N', 1);

        $this->postJson('/auth/biometric/passkey/verify', [
            'credential_id' => $credentialId,
            'client_data_json' => WebAuthnService::base64UrlEncode($badClientDataRaw),
            'authenticator_data' => WebAuthnService::base64UrlEncode($badAuthData),
            'signature' => WebAuthnService::base64UrlEncode(random_bytes(64)),
        ])->assertUnauthorized();
        $this->assertGuest();

        // 5. Unlock with genuine cryptographic ECDSA P-256 signature
        $loginOptRes = $this->postJson('/auth/biometric/passkey/options');
        $loginOptRes->assertOk()->assertJsonPath('ok', true);
        $loginChallenge = (string) $loginOptRes->json('publicKey.challenge');

        $loginClientDataRaw = json_encode([
            'type' => 'webauthn.get',
            'challenge' => $loginChallenge,
            'origin' => 'http://'.$rpId,
        ], JSON_THROW_ON_ERROR);
        $loginAuthData = hash('sha256', $rpId, true).chr(0x05).pack('N', 1);
        $signedPayload = $loginAuthData.hash('sha256', $loginClientDataRaw, true);

        $signature = '';
        $this->assertTrue(openssl_sign($signedPayload, $signature, $keyPair, OPENSSL_ALGO_SHA256));

        $unlockRes = $this->postJson('/auth/biometric/passkey/verify', [
            'credential_id' => $credentialId,
            'client_data_json' => WebAuthnService::base64UrlEncode($loginClientDataRaw),
            'authenticator_data' => WebAuthnService::base64UrlEncode($loginAuthData),
            'signature' => WebAuthnService::base64UrlEncode($signature),
        ]);

        $unlockRes->assertOk()->assertJsonPath('ok', true);
        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, BiometricCredential::first()?->sign_count);
    }

    public function test_camera_face_id_enrollment_blocks_wrong_face_unlocks_owner_and_resets_lock_on_delete(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@myai.local',
            'password' => Hash::make('assistant123'),
        ]);

        $ownerDescriptor = array_fill(0, 128, 0.25);

        // 1. Enroll Owner Camera Face ID
        $enrollRes = $this->actingAs($user)->postJson('/api/biometric/face/enroll', [
            'name' => 'Sobuj',
            'descriptor' => $ownerDescriptor,
        ]);

        $enrollRes->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('biometric_only_login', true);

        $faceId = (int) $enrollRes->json('face.id');
        $this->assertTrue((bool) KnownFace::find($faceId)?->is_owner_login);

        // 2. Log out — password login is now blocked
        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', [
            'email' => 'owner@myai.local',
            'password' => 'assistant123',
        ])->assertForbidden();

        // 3. Reject an unknown stranger's face descriptor
        $strangerDescriptor = array_fill(0, 128, -0.35);
        $this->postJson('/auth/biometric/face/verify', [
            'descriptor' => $strangerDescriptor,
        ])->assertUnauthorized();
        $this->assertGuest();

        // 4. Accept Owner's face descriptor with realistic slight camera variance
        $slightlyNoisyOwner = array_map(fn (float $v) => $v + 0.005, $ownerDescriptor);
        $unlockRes = $this->postJson('/auth/biometric/face/verify', [
            'descriptor' => $slightlyNoisyOwner,
        ]);

        $unlockRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('matched_name', 'Sobuj');
        $this->assertAuthenticatedAs($user);

        // 5. Deleting the last biometric safely disables biometric-only lock so user is never locked out
        $delRes = $this->actingAs($user)->deleteJson("/api/biometric/face/{$faceId}");
        $delRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('biometric_only_login', false);
    }

    /**
     * Minimal RFC 8949 CBOR encoder for a string-keyed map with byte-string values.
     *
     * @param  array<string, string>  $map
     */
    private function encodeSimpleCborMap(array $map): string
    {
        $out = chr(0xA0 | count($map));
        foreach ($map as $key => $bytes) {
            $out .= $this->encodeCborHeader(3, strlen($key)).$key;
            $out .= $this->encodeCborHeader(2, strlen($bytes)).$bytes;
        }

        return $out;
    }

    private function encodeCborHeader(int $major, int $len): string
    {
        $prefix = $major << 5;
        if ($len < 24) {
            return chr($prefix | $len);
        }
        if ($len < 256) {
            return chr($prefix | 24).chr($len);
        }

        return chr($prefix | 25).pack('n', $len);
    }
}
