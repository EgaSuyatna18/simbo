<?php

namespace Tests\Feature;

use App\Models\WebAuthnCredential;
use App\Services\WebAuthnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebAuthnTest extends TestCase
{
    use RefreshDatabase;

    private WebAuthnService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new WebAuthnService();
    }

    public function test_registration_endpoints_require_unlocked_session(): void
    {
        $this->postJson('/webauthn/register/options')->assertUnauthorized();
        $this->postJson('/webauthn/register', [])->assertUnauthorized();
        $this->deleteJson('/webauthn/abc')->assertUnauthorized();
    }

    public function test_assertion_options_returns_404_when_no_credentials_registered(): void
    {
        $this->postJson('/unlock/webauthn/options')->assertNotFound();
    }

    public function test_can_register_and_unlock_with_ecdsa_credential(): void
    {
        $privateKey = openssl_pkey_new([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ]);
        $details = openssl_pkey_get_details($privateKey);
        $x = str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT);
        $y = str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);

        // Encode COSE EC2 P-256 map: {1: 2, 3: -7, -1: 1, -2: x, -3: y}
        $cose = "\xA5"
            . "\x01\x02"
            . "\x03\x26"
            . "\x20\x01"
            . "\x21\x58\x20" . $x
            . "\x22\x58\x20" . $y;

        $credentialIdRaw = random_bytes(16);
        $rpIdHash = hash('sha256', 'localhost', true);
        $flags = chr(0x01 | 0x04 | 0x40); // UP + UV + AT
        $authData = $rpIdHash . $flags . pack('N', 1) . str_repeat("\x00", 16) . pack('n', 16) . $credentialIdRaw . $cose;

        // CBOR map: {"fmt": "none", "attStmt": {}, "authData": <bytes>}
        $attestationObject = "\xA3"
            . "\x63fmt\x64none"
            . "\x67attStmt\xA0"
            . "\x68authData\x58" . chr(strlen($authData)) . $authData;

        // 1. Register while unlocked
        $optionsResponse = $this->withSession(['unlocked' => true])
            ->postJson('/webauthn/register/options')
            ->assertOk();

        $challenge = $optionsResponse->json('challenge');
        $clientDataJson = json_encode([
            'type' => 'webauthn.create',
            'challenge' => $challenge,
            'origin' => 'http://localhost',
        ]);

        $registerResponse = $this->withSession(['unlocked' => true])
            ->postJson('/webauthn/register', [
                'clientDataJSON' => $this->service->base64UrlEncode($clientDataJson),
                'attestationObject' => $this->service->base64UrlEncode($attestationObject),
            ])
            ->assertCreated();

        $credentialId = $registerResponse->json('credential_id');
        $this->assertDatabaseHas('webauthn_credentials', [
            'credential_id' => $credentialId,
        ]);

        // 2. Unlock in a fresh locked session
        $this->flushSession();

        $assertionOptions = $this->postJson('/unlock/webauthn/options')
            ->assertOk()
            ->assertJsonPath('allowCredentials.0.id', $credentialId);

        $loginChallenge = $assertionOptions->json('challenge');
        $loginClientData = json_encode([
            'type' => 'webauthn.get',
            'challenge' => $loginChallenge,
            'origin' => 'http://localhost',
        ]);
        $loginAuthData = $rpIdHash . chr(0x01 | 0x04) . pack('N', 2);
        $signedPayload = $loginAuthData . hash('sha256', $loginClientData, true);

        openssl_sign($signedPayload, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        $this->postJson('/unlock/webauthn', [
            'id' => $credentialId,
            'clientDataJSON' => $this->service->base64UrlEncode($loginClientData),
            'authenticatorData' => $this->service->base64UrlEncode($loginAuthData),
            'signature' => $this->service->base64UrlEncode($signature),
        ])
            ->assertNoContent()
            ->assertSessionHas('unlocked', true);

        $this->assertSame(2, WebAuthnCredential::where('credential_id', $credentialId)->value('sign_count'));
    }

    public function test_invalid_signature_stays_locked(): void
    {
        $privateKey = openssl_pkey_new([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ]);
        $details = openssl_pkey_get_details($privateKey);

        $credential = WebAuthnCredential::create([
            'credential_id' => $this->service->base64UrlEncode('cred-1'),
            'public_key' => $details['key'],
            'algorithm' => -7,
            'sign_count' => 0,
        ]);

        $options = $this->postJson('/unlock/webauthn/options')->assertOk();
        $clientData = json_encode([
            'type' => 'webauthn.get',
            'challenge' => $options->json('challenge'),
            'origin' => 'http://localhost',
        ]);
        $authData = hash('sha256', 'localhost', true) . chr(0x01 | 0x04) . pack('N', 1);

        $this->postJson('/unlock/webauthn', [
            'id' => $credential->credential_id,
            'clientDataJSON' => $this->service->base64UrlEncode($clientData),
            'authenticatorData' => $this->service->base64UrlEncode($authData),
            'signature' => $this->service->base64UrlEncode('invalid-signature'),
        ])
            ->assertUnauthorized()
            ->assertSessionMissing('unlocked');
    }

    public function test_can_delete_credential_when_unlocked(): void
    {
        $credential = WebAuthnCredential::create([
            'credential_id' => 'cred-delete-1',
            'public_key' => 'dummy-key',
            'algorithm' => -7,
            'sign_count' => 0,
        ]);

        $this->withSession(['unlocked' => true])
            ->deleteJson('/webauthn/' . $credential->credential_id)
            ->assertNoContent();

        $this->assertDatabaseMissing('webauthn_credentials', [
            'credential_id' => 'cred-delete-1',
        ]);
    }
}
