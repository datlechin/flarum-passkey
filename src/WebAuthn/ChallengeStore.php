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

use Illuminate\Contracts\Session\Session;

class ChallengeStore
{
    public const REGISTRATION_KEY = 'datlechin-passkey.registration_options';
    public const ASSERTION_KEY = 'datlechin-passkey.assertion_options';
    public const CONFIRMATION_KEY = 'datlechin-passkey.confirmation_options';

    public function putRegistration(Session $session, string $serializedOptions): void
    {
        $session->put(self::REGISTRATION_KEY, $serializedOptions);
    }

    public function takeRegistration(Session $session): ?string
    {
        return $this->take($session, self::REGISTRATION_KEY);
    }

    public function putAssertion(Session $session, string $serializedOptions): void
    {
        $session->put(self::ASSERTION_KEY, $serializedOptions);
    }

    public function takeAssertion(Session $session): ?string
    {
        return $this->take($session, self::ASSERTION_KEY);
    }

    public function putConfirmation(Session $session, string $serializedOptions): void
    {
        $session->put(self::CONFIRMATION_KEY, $serializedOptions);
    }

    public function takeConfirmation(Session $session): ?string
    {
        return $this->take($session, self::CONFIRMATION_KEY);
    }

    private function take(Session $session, string $key): ?string
    {
        $value = $session->get($key);
        $session->forget($key);

        return is_string($value) ? $value : null;
    }
}
