<?php

namespace App\Http\Controllers;

use App\Models\WebAuthnCredential;
use App\Services\WebAuthnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

class WebAuthnController extends Controller
{
    public function __construct(public WebAuthnService $webAuthn) {}

    public function assertionOptions(Request $request): JsonResponse
    {
        $credentials = WebAuthnCredential::query()
            ->pluck('credential_id')
            ->map(fn (string $id): array => [
                'type' => 'public-key',
                'id' => $id,
                'transports' => ['internal'],
            ])
            ->values()
            ->all();

        abort_if($credentials === [], 404, 'Belum ada sidik jari terdaftar.');

        $challenge = $this->webAuthn->generateChallenge();
        $request->session()->put('webauthn_challenge', $challenge);

        return response()->json([
            'challenge' => $challenge,
            'timeout' => 60000,
            'rpId' => $this->webAuthn->rpId($request),
            'userVerification' => 'required',
            'allowCredentials' => $credentials,
        ]);
    }

    public function verifyAssertion(Request $request): Response
    {
        $data = $request->validate([
            'id' => ['required', 'string', 'max:512'],
            'clientDataJSON' => ['required', 'string'],
            'authenticatorData' => ['required', 'string'],
            'signature' => ['required', 'string'],
        ]);

        $challenge = $request->session()->pull('webauthn_challenge');
        abort_unless(is_string($challenge) && $challenge !== '', 401);

        $credential = WebAuthnCredential::where('credential_id', $data['id'])->first();
        abort_unless($credential !== null, 401);

        try {
            $newSignCount = $this->webAuthn->verifyAssertion(
                $credential,
                $data['clientDataJSON'],
                $data['authenticatorData'],
                $data['signature'],
                $challenge,
                $this->webAuthn->rpId($request),
                $this->webAuthn->expectedOrigin($request),
            );
        } catch (RuntimeException) {
            abort(401);
        }

        $credential->update([
            'sign_count' => $newSignCount,
            'last_used_at' => now(),
        ]);

        $request->session()->regenerate();
        $request->session()->put('unlocked', true);

        return response()->noContent();
    }

    public function registrationOptions(Request $request): JsonResponse
    {
        $challenge = $this->webAuthn->generateChallenge();
        $request->session()->put('webauthn_register_challenge', $challenge);

        $excludeCredentials = WebAuthnCredential::query()
            ->pluck('credential_id')
            ->map(fn (string $id): array => [
                'type' => 'public-key',
                'id' => $id,
            ])
            ->values()
            ->all();

        return response()->json([
            'challenge' => $challenge,
            'rp' => [
                'name' => config('app.name', 'Simbo'),
                'id' => $this->webAuthn->rpId($request),
            ],
            'user' => [
                'id' => $this->webAuthn->base64UrlEncode('simbo-gate-owner'),
                'name' => 'owner',
                'displayName' => config('app.name', 'Simbo'),
            ],
            'pubKeyCredParams' => [
                ['type' => 'public-key', 'alg' => -7],
                ['type' => 'public-key', 'alg' => -257],
            ],
            'timeout' => 60000,
            'attestation' => 'none',
            'authenticatorSelection' => [
                'authenticatorAttachment' => 'platform',
                'userVerification' => 'required',
                'residentKey' => 'preferred',
            ],
            'excludeCredentials' => $excludeCredentials,
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'clientDataJSON' => ['required', 'string'],
            'attestationObject' => ['required', 'string'],
        ]);

        $challenge = $request->session()->pull('webauthn_register_challenge');
        abort_unless(is_string($challenge) && $challenge !== '', 422);

        try {
            $verified = $this->webAuthn->verifyRegistration(
                $data['clientDataJSON'],
                $data['attestationObject'],
                $challenge,
                $this->webAuthn->rpId($request),
                $this->webAuthn->expectedOrigin($request),
            );
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $credential = WebAuthnCredential::updateOrCreate(
            ['credential_id' => $verified['credential_id']],
            [
                'public_key' => $verified['public_key'],
                'algorithm' => $verified['algorithm'],
                'sign_count' => $verified['sign_count'],
                'label' => substr((string) $request->userAgent(), 0, 120),
            ],
        );

        return response()->json([
            'credential_id' => $credential->credential_id,
        ], 201);
    }

    public function destroy(string $credentialId): Response
    {
        WebAuthnCredential::where('credential_id', $credentialId)->delete();

        return response()->noContent();
    }
}
