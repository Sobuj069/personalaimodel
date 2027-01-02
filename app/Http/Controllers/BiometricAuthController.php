<?php

namespace App\Http\Controllers;

use App\Models\AssistantSetting;
use App\Models\BiometricCredential;
use App\Models\KnownFace;
use App\Models\User;
use App\Services\WebAuthnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BiometricAuthController extends Controller
{
    public static function isBiometricOnlyActive(): bool
    {
        $hasAny = BiometricCredential::exists()
            || KnownFace::where('is_owner_login', true)->exists();

        if (! $hasAny) {
            return false;
        }

        return AssistantSetting::getValue('biometric_only_login', '1') === '1';
    }

    /**
     * Authenticated owner: view enrolled fingerprints/passkeys & owner camera Face IDs.
     */
    public function status(Request $request): JsonResponse
    {
        $passkeys = BiometricCredential::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get(['id', 'device_name', 'last_used_at', 'created_at']);

        $ownerFaces = KnownFace::query()
            ->where('is_owner_login', true)
            ->latest('id')
            ->get(['id', 'name', 'avatar_base64', 'last_seen_at', 'created_at']);

        $hasAny = $passkeys->isNotEmpty() || $ownerFaces->isNotEmpty();

        return response()->json([
            'ok' => true,
            'passkeys' => $passkeys,
            'owner_faces' => $ownerFaces,
            'has_biometrics' => $hasAny,
            'biometric_only_login' => self::isBiometricOnlyActive(),
        ]);
    }

    /**
     * Authenticated owner: start WebAuthn Fingerprint / Face ID / Windows Hello registration.
     */
    public function registerPasskeyOptions(Request $request, WebAuthnService $webAuthn): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $challenge = $webAuthn->generateChallenge();
        $rpId = $request->getHost();

        $request->session()->put('webauthn_reg_challenge', $challenge);
        $request->session()->put('webauthn_reg_rpid', $rpId);

        $existing = BiometricCredential::where('user_id', $user->id)
            ->pluck('credential_id')
            ->map(fn (string $id) => ['type' => 'public-key', 'id' => $id])
            ->values()
            ->all();

        return response()->json([
            'ok' => true,
            'publicKey' => [
                'challenge' => $challenge,
                'rp' => [
                    'name' => 'Q.U.B.I.T. Personal AI',
                    'id' => $rpId,
                ],
                'user' => [
                    'id' => WebAuthnService::base64UrlEncode((string) $user->id),
                    'name' => $user->email,
                    'displayName' => $user->name ?: 'Sobuj',
                ],
                'pubKeyCredParams' => [
                    ['type' => 'public-key', 'alg' => -7],   // ES256 (Android/iOS/Windows Hello)
                    ['type' => 'public-key', 'alg' => -257], // RS256 fallback
                ],
                'authenticatorSelection' => [
                    'authenticatorAttachment' => 'platform',
                    'residentKey' => 'preferred',
                    'userVerification' => 'required',
                ],
                'timeout' => 60000,
                'attestation' => 'none',
                'excludeCredentials' => $existing,
            ],
        ]);
    }

    /**
     * Authenticated owner: verify & save new Fingerprint / Device Face ID credential.
     */
    public function registerPasskeyVerify(Request $request, WebAuthnService $webAuthn): JsonResponse
    {
        $data = $request->validate([
            'device_name' => ['nullable', 'string', 'max:120'],
            'credential_id' => ['required', 'string', 'max:512'],
            'client_data_json' => ['required', 'string'],
            'attestation_object' => ['required', 'string'],
            'public_key_spki' => ['nullable', 'string'],
        ]);

        $expectedChallenge = (string) $request->session()->pull('webauthn_reg_challenge', '');
        $expectedRpId = (string) $request->session()->pull('webauthn_reg_rpid', $request->getHost());

        if ($expectedChallenge === '') {
            return response()->json(['ok' => false, 'error' => 'Registration session expired. Please try again.'], 422);
        }

        try {
            $verified = $webAuthn->verifyRegistration(
                $data['credential_id'],
                $data['client_data_json'],
                $data['attestation_object'],
                $data['public_key_spki'] ?? null,
                $expectedChallenge,
                $expectedRpId,
            );
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }

        $deviceName = trim((string) ($data['device_name'] ?? ''));
        if ($deviceName === '') {
            $deviceName = $this->guessDeviceName((string) $request->userAgent());
        }

        $cred = BiometricCredential::updateOrCreate(
            ['credential_id' => $verified['credential_id']],
            [
                'user_id' => $request->user()->id,
                'device_name' => $deviceName,
                'public_key_pem' => $verified['public_key_pem'],
                'sign_count' => $verified['sign_count'],
            ]
        );

        // Automatically activate Biometric-Only Lock once enrolled!
        AssistantSetting::setValue('biometric_only_login', '1');

        return response()->json([
            'ok' => true,
            'credential' => $cred,
            'biometric_only_login' => true,
            'message' => "Fingerprint / Face ID enrolled for {$deviceName}! Password login is now LOCKED.",
        ], 201);
    }

    public function deletePasskey(Request $request, BiometricCredential $credential): JsonResponse
    {
        if ($credential->user_id !== $request->user()->id) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 403);
        }

        $name = $credential->device_name;
        $credential->delete();

        $this->ensureLockoutSafety();

        return response()->json([
            'ok' => true,
            'biometric_only_login' => self::isBiometricOnlyActive(),
            'message' => "Removed biometric device: {$name}.",
        ]);
    }

    /**
     * Authenticated owner: enroll Camera Face ID for passwordless login.
     */
    public function enrollOwnerFace(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'descriptor' => ['required', 'array', 'size:128'],
            'descriptor.*' => ['numeric'],
            'avatar_base64' => ['nullable', 'string', 'max:150000'],
        ]);

        $ownerName = trim((string) ($data['name'] ?? AssistantSetting::getValue('owner_name', 'Sobuj'))) ?: 'Sobuj';

        $face = KnownFace::create([
            'name' => $ownerName,
            'relation' => 'Owner Login Face ID',
            'notes' => 'Authorized biometric login face for Q.U.B.I.T.',
            'is_owner_login' => true,
            'descriptor' => array_map('floatval', $data['descriptor']),
            'avatar_base64' => $data['avatar_base64'] ?? null,
        ]);

        AssistantSetting::setValue('biometric_only_login', '1');

        return response()->json([
            'ok' => true,
            'face' => $face,
            'biometric_only_login' => true,
            'message' => "Camera Face ID enrolled for {$ownerName}! Password login is now LOCKED.",
        ], 201);
    }

    public function deleteOwnerFace(KnownFace $face): JsonResponse
    {
        $face->delete();
        $this->ensureLockoutSafety();

        return response()->json([
            'ok' => true,
            'biometric_only_login' => self::isBiometricOnlyActive(),
            'message' => 'Owner Camera Face ID removed.',
        ]);
    }

    public function toggleBiometricOnly(Request $request): JsonResponse
    {
        $enable = $request->boolean('enabled', true);
        $hasAny = BiometricCredential::exists()
            || KnownFace::where('is_owner_login', true)->exists();

        if ($enable && ! $hasAny) {
            return response()->json([
                'ok' => false,
                'error' => 'Enroll at least 1 Fingerprint/Passkey or Camera Face ID first before locking password login.',
            ], 422);
        }

        AssistantSetting::setValue('biometric_only_login', $enable ? '1' : '0');

        return response()->json([
            'ok' => true,
            'biometric_only_login' => $enable,
            'message' => $enable
                ? 'Biometric-Only Lock ENABLED — only your Fingerprint or Face ID can unlock Q.U.B.I.T.!'
                : 'Password fallback temporarily re-enabled.',
        ]);
    }

    /**
     * Public login step 1: issue WebAuthn challenge for Fingerprint / Face ID / Windows Hello unlock.
     */
    public function loginPasskeyOptions(Request $request, WebAuthnService $webAuthn): JsonResponse
    {
        $creds = BiometricCredential::query()
            ->pluck('credential_id')
            ->map(fn (string $id) => ['type' => 'public-key', 'id' => $id])
            ->values()
            ->all();

        if (empty($creds)) {
            return response()->json([
                'ok' => false,
                'error' => 'No Fingerprint / Device Face ID registered yet.',
            ], 404);
        }

        $challenge = $webAuthn->generateChallenge();
        $rpId = $request->getHost();

        $request->session()->put('webauthn_login_challenge', $challenge);
        $request->session()->put('webauthn_login_rpid', $rpId);

        return response()->json([
            'ok' => true,
            'publicKey' => [
                'challenge' => $challenge,
                'rpId' => $rpId,
                'allowCredentials' => $creds,
                'userVerification' => 'required',
                'timeout' => 60000,
            ],
        ]);
    }

    /**
     * Public login step 2: verify Fingerprint / Device Face ID cryptographic signature and log in.
     */
    public function loginPasskeyVerify(Request $request, WebAuthnService $webAuthn): JsonResponse
    {
        $data = $request->validate([
            'credential_id' => ['required', 'string', 'max:512'],
            'client_data_json' => ['required', 'string'],
            'authenticator_data' => ['required', 'string'],
            'signature' => ['required', 'string'],
        ]);

        $expectedChallenge = (string) $request->session()->pull('webauthn_login_challenge', '');
        $expectedRpId = (string) $request->session()->pull('webauthn_login_rpid', $request->getHost());

        if ($expectedChallenge === '') {
            return response()->json(['ok' => false, 'error' => 'Biometric challenge expired. Tap unlock again.'], 422);
        }

        $credential = BiometricCredential::with('user')
            ->where('credential_id', $data['credential_id'])
            ->first();

        if (! $credential || ! $credential->user) {
            return response()->json(['ok' => false, 'error' => 'Unrecognized biometric device.'], 401);
        }

        try {
            $newSignCount = $webAuthn->verifyAssertion(
                $credential,
                $data['client_data_json'],
                $data['authenticator_data'],
                $data['signature'],
                $expectedChallenge,
                $expectedRpId,
            );
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 401);
        }

        $credential->update([
            'sign_count' => $newSignCount,
            'last_used_at' => now(),
        ]);

        Auth::login($credential->user, true);
        $request->session()->regenerate();
        $request->session()->flash('trigger_morning_briefing', true);

        return response()->json([
            'ok' => true,
            'redirect' => route('dashboard'),
            'message' => 'Biometric verified! Welcome back.',
        ]);
    }

    /**
     * Public login: verify Owner's live Camera Face ID descriptor server-side and log in.
     */
    public function loginFaceVerify(Request $request, WebAuthnService $webAuthn): JsonResponse
    {
        $data = $request->validate([
            'descriptor' => ['required', 'array', 'size:128'],
            'descriptor.*' => ['numeric'],
        ]);

        $ownerFaces = KnownFace::where('is_owner_login', true)->get();
        if ($ownerFaces->isEmpty()) {
            return response()->json(['ok' => false, 'error' => 'No Owner Camera Face ID enrolled yet.'], 404);
        }

        $incoming = array_map('floatval', $data['descriptor']);
        $bestFace = null;
        $bestDist = 0.46; // Strict threshold to prevent unauthorized look-alikes

        foreach ($ownerFaces as $face) {
            if (! is_array($face->descriptor) || count($face->descriptor) !== 128) {
                continue;
            }
            $dist = $webAuthn->faceDistance($incoming, $face->descriptor);
            if ($dist < $bestDist) {
                $bestDist = $dist;
                $bestFace = $face;
            }
        }

        if (! $bestFace) {
            return response()->json([
                'ok' => false,
                'error' => 'Face ID did not match Owner profile. Move into clear light and look straight at the camera.',
            ], 401);
        }

        $owner = User::orderBy('id')->first();
        if (! $owner) {
            return response()->json(['ok' => false, 'error' => 'Owner account missing.'], 500);
        }

        $bestFace->update(['last_seen_at' => now()]);

        Auth::login($owner, true);
        $request->session()->regenerate();
        $request->session()->flash('trigger_morning_briefing', true);

        return response()->json([
            'ok' => true,
            'matched_name' => $bestFace->name,
            'confidence' => max(60, min(99, (int) round((1 - $bestDist) * 100))),
            'redirect' => route('dashboard'),
        ]);
    }

    private function ensureLockoutSafety(): void
    {
        $hasAny = BiometricCredential::exists()
            || KnownFace::where('is_owner_login', true)->exists();
        if (! $hasAny) {
            AssistantSetting::setValue('biometric_only_login', '0');
        }
    }

    private function guessDeviceName(string $ua): string
    {
        if (str_contains($ua, 'iPhone')) {
            return 'iPhone Face ID / Touch ID';
        }
        if (str_contains($ua, 'iPad')) {
            return 'iPad Biometric';
        }
        if (str_contains($ua, 'Android')) {
            return 'Android Fingerprint / Face';
        }
        if (str_contains($ua, 'Windows')) {
            return 'Windows Hello (PC)';
        }
        if (str_contains($ua, 'Macintosh')) {
            return 'Mac Touch ID';
        }

        return 'Trusted Biometric Device';
    }
}
