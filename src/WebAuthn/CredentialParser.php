<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\Passkey\WebAuthn;

use Datlechin\Passkey\Exception\PasskeyVerificationException;
use Throwable;
use Webauthn\PublicKeyCredential;

class CredentialParser
{
    public function __construct(
        private readonly ServerFactory $server,
    ) {
    }

    public function parse(mixed $credential): PublicKeyCredential
    {
        if (! is_array($credential) && ! is_string($credential)) {
            throw new PasskeyVerificationException('Missing credential payload.');
        }

        try {
            $payload = is_string($credential) ? $credential : json_encode($credential, JSON_THROW_ON_ERROR);

            return $this->server->serializer()->deserialize($payload, PublicKeyCredential::class, 'json');
        } catch (Throwable $e) {
            throw new PasskeyVerificationException('Malformed credential payload.', $e);
        }
    }
}
