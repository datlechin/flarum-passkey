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

use Carbon\Carbon;
use Illuminate\Contracts\Session\Session;

class ChallengeStore
{
    public const REGISTRATION_KEY = 'datlechin-passkey.registration_options';
    public const ASSERTION_KEY = 'datlechin-passkey.assertion_options';
    public const CONFIRMATION_KEY = 'datlechin-passkey.confirmation_options';

    // A little longer than the browser's own timeout, to leave room for the request itself.
    private const LIFETIME_SECONDS = OptionsBuilder::TIMEOUT_MS / 1000 + 30;

    public function putRegistration(Session $session, string $serializedOptions): void
    {
        $this->put($session, self::REGISTRATION_KEY, $serializedOptions);
    }

    public function takeRegistration(Session $session): ?string
    {
        return $this->take($session, self::REGISTRATION_KEY);
    }

    public function putAssertion(Session $session, string $serializedOptions): void
    {
        $this->put($session, self::ASSERTION_KEY, $serializedOptions);
    }

    public function takeAssertion(Session $session): ?string
    {
        return $this->take($session, self::ASSERTION_KEY);
    }

    public function putConfirmation(Session $session, string $serializedOptions): void
    {
        $this->put($session, self::CONFIRMATION_KEY, $serializedOptions);
    }

    public function takeConfirmation(Session $session): ?string
    {
        return $this->take($session, self::CONFIRMATION_KEY);
    }

    private function put(Session $session, string $key, string $serializedOptions): void
    {
        $session->put($key, [
            'options' => $serializedOptions,
            'expires_at' => Carbon::now()->getTimestamp() + self::LIFETIME_SECONDS,
        ]);
    }

    private function take(Session $session, string $key): ?string
    {
        $challenge = $session->pull($key);

        // Core doesn't save the session when a request ends in an exception, which would leave the challenge usable.
        $session->save();

        if (! is_array($challenge) || $challenge['expires_at'] < Carbon::now()->getTimestamp()) {
            return null;
        }

        return $challenge['options'];
    }
}
