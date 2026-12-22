<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\Passkey\Tests\integration;

use OpenSSLAsymmetricKey;

class SoftwareAuthenticator
{
    public string $credentialId;
    public string $userHandle = '';
    public bool $userVerified = true;
    public int $counter = 0;

    private OpenSSLAsymmetricKey $key;

    public function __construct(
        private readonly string $origin = 'http://localhost',
        private readonly string $rpId = 'localhost',
    ) {
        $this->credentialId = random_bytes(16);
        $this->key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
    }

    public function create(array $options): array
    {
        $this->userHandle = self::decode($options['user']['id']);

        $ec = openssl_pkey_get_details($this->key)['ec'];
        $cose = "\xa5\x01\x02\x03\x26\x20\x01"
            ."\x21\x58\x20".str_pad($ec['x'], 32, "\0", STR_PAD_LEFT)
            ."\x22\x58\x20".str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);

        $authData = $this->authData(0x40)
            .str_repeat("\0", 16)
            .pack('n', strlen($this->credentialId))
            .$this->credentialId
            .$cose;

        $attestation = "\xa3\x63fmt\x64none\x67attStmt\xa0\x68authData\x58".chr(strlen($authData)).$authData;

        return $this->credential([
            'clientDataJSON' => self::encode($this->clientData('webauthn.create', $options['challenge'])),
            'attestationObject' => self::encode($attestation),
            'transports' => ['internal'],
        ]);
    }

    public function get(array $options): array
    {
        $authData = $this->authData();
        $clientData = $this->clientData('webauthn.get', $options['challenge']);

        openssl_sign($authData.hash('sha256', $clientData, true), $signature, $this->key, OPENSSL_ALGO_SHA256);

        return $this->credential([
            'clientDataJSON' => self::encode($clientData),
            'authenticatorData' => self::encode($authData),
            'signature' => self::encode($signature),
            'userHandle' => self::encode($this->userHandle),
        ]);
    }

    public static function encode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    public static function decode(string $encoded): string
    {
        return base64_decode(strtr($encoded, '-_', '+/'));
    }

    private function authData(int $flags = 0): string
    {
        $flags |= 0x01 | ($this->userVerified ? 0x04 : 0);

        return hash('sha256', $this->rpId, true).chr($flags).pack('N', $this->counter);
    }

    private function clientData(string $type, string $challenge): string
    {
        return json_encode([
            'type' => $type,
            'challenge' => $challenge,
            'origin' => $this->origin,
            'crossOrigin' => false,
        ], JSON_UNESCAPED_SLASHES);
    }

    private function credential(array $response): array
    {
        $id = self::encode($this->credentialId);

        return [
            'id' => $id,
            'rawId' => $id,
            'type' => 'public-key',
            'response' => $response,
            'clientExtensionResults' => (object) [],
        ];
    }
}
