<?php

namespace App\Services;

use App\Models\WebAuthnCredential;
use Illuminate\Http\Request;
use RuntimeException;

class WebAuthnService
{
    public function generateChallenge(): string
    {
        return $this->base64UrlEncode(random_bytes(32));
    }

    public function rpId(Request $request): string
    {
        return $request->getHost();
    }

    public function expectedOrigin(Request $request): string
    {
        return $request->getSchemeAndHttpHost();
    }

    /**
     * @return array{credential_id: string, public_key: string, algorithm: int, sign_count: int}
     */
    public function verifyRegistration(
        string $clientDataJsonB64,
        string $attestationObjectB64,
        string $expectedChallenge,
        string $rpId,
        string $expectedOrigin,
    ): array {
        $clientDataRaw = $this->base64UrlDecode($clientDataJsonB64);
        $clientData = json_decode($clientDataRaw, true);

        if (! is_array($clientData)) {
            throw new RuntimeException('Invalid clientDataJSON.');
        }

        if (($clientData['type'] ?? null) !== 'webauthn.create') {
            throw new RuntimeException('Invalid WebAuthn ceremony type.');
        }

        if (! hash_equals($expectedChallenge, (string) ($clientData['challenge'] ?? ''))) {
            throw new RuntimeException('Challenge mismatch.');
        }

        if (! hash_equals($expectedOrigin, (string) ($clientData['origin'] ?? ''))) {
            throw new RuntimeException('Origin mismatch.');
        }

        $attestationBytes = $this->base64UrlDecode($attestationObjectB64);
        $offset = 0;
        $attestation = $this->decodeCbor($attestationBytes, $offset);

        if (! is_array($attestation) || ! isset($attestation['authData']) || ! is_string($attestation['authData'])) {
            throw new RuntimeException('Invalid attestationObject.');
        }

        $authData = $attestation['authData'];
        if (strlen($authData) < 55) {
            throw new RuntimeException('Authenticator data too short.');
        }

        $rpIdHash = substr($authData, 0, 32);
        if (! hash_equals(hash('sha256', $rpId, true), $rpIdHash)) {
            throw new RuntimeException('RP ID hash mismatch.');
        }

        $flags = ord($authData[32]);
        $userPresent = ($flags & 0x01) !== 0;
        $userVerified = ($flags & 0x04) !== 0;
        $attestedData = ($flags & 0x40) !== 0;

        if (! $userPresent || ! $userVerified || ! $attestedData) {
            throw new RuntimeException('Authenticator flags invalid.');
        }

        $signCount = unpack('N', substr($authData, 33, 4))[1];
        $credIdLen = unpack('n', substr($authData, 53, 2))[1];

        if (strlen($authData) < 55 + $credIdLen) {
            throw new RuntimeException('Credential ID truncated.');
        }

        $credentialIdRaw = substr($authData, 55, $credIdLen);
        $coseBytes = substr($authData, 55 + $credIdLen);
        $coseOffset = 0;
        $coseKey = $this->decodeCbor($coseBytes, $coseOffset);

        if (! is_array($coseKey)) {
            throw new RuntimeException('Invalid COSE public key.');
        }

        [$pem, $algorithm] = $this->coseToPem($coseKey);

        return [
            'credential_id' => $this->base64UrlEncode($credentialIdRaw),
            'public_key' => $pem,
            'algorithm' => $algorithm,
            'sign_count' => $signCount,
        ];
    }

    public function verifyAssertion(
        WebAuthnCredential $credential,
        string $clientDataJsonB64,
        string $authenticatorDataB64,
        string $signatureB64,
        string $expectedChallenge,
        string $rpId,
        string $expectedOrigin,
    ): int {
        $clientDataRaw = $this->base64UrlDecode($clientDataJsonB64);
        $clientData = json_decode($clientDataRaw, true);

        if (! is_array($clientData)) {
            throw new RuntimeException('Invalid clientDataJSON.');
        }

        if (($clientData['type'] ?? null) !== 'webauthn.get') {
            throw new RuntimeException('Invalid WebAuthn ceremony type.');
        }

        if (! hash_equals($expectedChallenge, (string) ($clientData['challenge'] ?? ''))) {
            throw new RuntimeException('Challenge mismatch.');
        }

        if (! hash_equals($expectedOrigin, (string) ($clientData['origin'] ?? ''))) {
            throw new RuntimeException('Origin mismatch.');
        }

        $authData = $this->base64UrlDecode($authenticatorDataB64);
        if (strlen($authData) < 37) {
            throw new RuntimeException('Authenticator data too short.');
        }

        $rpIdHash = substr($authData, 0, 32);
        if (! hash_equals(hash('sha256', $rpId, true), $rpIdHash)) {
            throw new RuntimeException('RP ID hash mismatch.');
        }

        $flags = ord($authData[32]);
        $userPresent = ($flags & 0x01) !== 0;
        $userVerified = ($flags & 0x04) !== 0;

        if (! $userPresent || ! $userVerified) {
            throw new RuntimeException('User verification failed.');
        }

        $signCount = unpack('N', substr($authData, 33, 4))[1];
        if ($signCount > 0 && $credential->sign_count > 0 && $signCount <= $credential->sign_count) {
            throw new RuntimeException('Sign count regression detected.');
        }

        $signature = $this->base64UrlDecode($signatureB64);
        $signedData = $authData . hash('sha256', $clientDataRaw, true);

        $verified = openssl_verify($signedData, $signature, $credential->public_key, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            throw new RuntimeException('Signature verification failed.');
        }

        return $signCount;
    }

    public function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public function base64UrlDecode(string $data): string
    {
        $padded = strtr($data, '-_', '+/');
        $remainder = strlen($padded) % 4;
        if ($remainder !== 0) {
            $padded .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode($padded, true);
        if ($decoded === false) {
            throw new RuntimeException('Invalid base64url data.');
        }

        return $decoded;
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function coseToPem(array $cose): array
    {
        $kty = $cose[1] ?? null;
        $alg = $cose[3] ?? null;

        // EC2 P-256 (ES256)
        if ($kty === 2 && $alg === -7 && ($cose[-1] ?? null) === 1) {
            $x = $cose[-2] ?? '';
            $y = $cose[-3] ?? '';
            if (! is_string($x) || ! is_string($y) || strlen($x) !== 32 || strlen($y) !== 32) {
                throw new RuntimeException('Invalid EC2 key coordinates.');
            }

            // SubjectPublicKeyInfo header for P-256 uncompressed point
            $derPrefix = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200');
            $der = $derPrefix . "\x04" . $x . $y;

            return [$this->derToPem($der), -7];
        }

        // RSA (RS256)
        if ($kty === 3 && $alg === -257) {
            $n = $cose[-1] ?? '';
            $e = $cose[-2] ?? '';
            if (! is_string($n) || ! is_string($e) || $n === '' || $e === '') {
                throw new RuntimeException('Invalid RSA key parameters.');
            }

            $modulus = $this->asn1Integer($n);
            $exponent = $this->asn1Integer($e);
            $rsaPublicKey = $this->asn1Sequence($modulus . $exponent);
            $algIdentifier = hex2bin('300d06092a864886f70d0101010500');
            $bitString = $this->asn1BitString($rsaPublicKey);
            $der = $this->asn1Sequence($algIdentifier . $bitString);

            return [$this->derToPem($der), -257];
        }

        throw new RuntimeException('Unsupported COSE key algorithm.');
    }

    private function derToPem(string $der): string
    {
        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    private function asn1Integer(string $bytes): string
    {
        if (ord($bytes[0]) > 0x7F) {
            $bytes = "\x00" . $bytes;
        }

        return "\x02" . $this->asn1Length(strlen($bytes)) . $bytes;
    }

    private function asn1Sequence(string $content): string
    {
        return "\x30" . $this->asn1Length(strlen($content)) . $content;
    }

    private function asn1BitString(string $content): string
    {
        return "\x03" . $this->asn1Length(strlen($content) + 1) . "\x00" . $content;
    }

    private function asn1Length(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $bytes = ltrim(pack('N', $length), "\x00");

        return chr(0x80 | strlen($bytes)) . $bytes;
    }

    private function decodeCbor(string $data, int &$offset): mixed
    {
        if ($offset >= strlen($data)) {
            throw new RuntimeException('Unexpected end of CBOR data.');
        }

        $initial = ord($data[$offset++]);
        $majorType = $initial >> 5;
        $additional = $initial & 0x1F;

        $value = match (true) {
            $additional < 24 => $additional,
            $additional === 24 => $this->readUint($data, $offset, 1),
            $additional === 25 => $this->readUint($data, $offset, 2),
            $additional === 26 => $this->readUint($data, $offset, 4),
            $additional === 27 => $this->readUint($data, $offset, 8),
            default => throw new RuntimeException('Unsupported CBOR length encoding.'),
        };

        return match ($majorType) {
            0 => $value,
            1 => -1 - $value,
            2, 3 => $this->readBytes($data, $offset, $value),
            4 => $this->readArray($data, $offset, $value),
            5 => $this->readMap($data, $offset, $value),
            7 => match ($additional) {
                20 => false,
                21 => true,
                22 => null,
                default => null,
            },
            default => throw new RuntimeException('Unsupported CBOR major type.'),
        };
    }

    private function readUint(string $data, int &$offset, int $bytes): int
    {
        if ($offset + $bytes > strlen($data)) {
            throw new RuntimeException('Unexpected end of CBOR integer.');
        }

        $slice = substr($data, $offset, $bytes);
        $offset += $bytes;

        return match ($bytes) {
            1 => ord($slice),
            2 => unpack('n', $slice)[1],
            4 => unpack('N', $slice)[1],
            8 => unpack('J', $slice)[1],
        };
    }

    private function readBytes(string $data, int &$offset, int $length): string
    {
        if ($offset + $length > strlen($data)) {
            throw new RuntimeException('Unexpected end of CBOR byte string.');
        }

        $slice = substr($data, $offset, $length);
        $offset += $length;

        return $slice;
    }

    /**
     * @return list<mixed>
     */
    private function readArray(string $data, int &$offset, int $count): array
    {
        $result = [];
        for ($i = 0; $i < $count; $i++) {
            $result[] = $this->decodeCbor($data, $offset);
        }

        return $result;
    }

    /**
     * @return array<int|string, mixed>
     */
    private function readMap(string $data, int &$offset, int $count): array
    {
        $result = [];
        for ($i = 0; $i < $count; $i++) {
            $key = $this->decodeCbor($data, $offset);
            $val = $this->decodeCbor($data, $offset);
            $result[$key] = $val;
        }

        return $result;
    }
}
