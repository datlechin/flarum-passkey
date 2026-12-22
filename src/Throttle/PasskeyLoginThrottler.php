<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\Passkey\Throttle;

use Flarum\Settings\SettingsRepositoryInterface;
use Illuminate\Cache\RateLimiter;
use Psr\Http\Message\ServerRequestInterface;

class PasskeyLoginThrottler
{
    private const DEFAULT_PER_MINUTE = 10;
    private const DECAY_SECONDS = 60;

    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly SettingsRepositoryInterface $settings,
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ?bool
    {
        if ($request->getAttribute('routeName') !== 'datlechin-passkey.login') {
            return null;
        }

        // Returning false would switch off every other throttler.
        return $this->limiter->tooManyAttempts($this->key($request), $this->limit()) ? true : null;
    }

    public function recordFailure(ServerRequestInterface $request): void
    {
        $this->limiter->hit($this->key($request), self::DECAY_SECONDS);
    }

    // Not per account, or anyone could lock someone else out by failing on purpose.
    private function key(ServerRequestInterface $request): string
    {
        return 'datlechin-passkey.login:'.sha1((string) $request->getAttribute('ipAddress'));
    }

    private function limit(): int
    {
        $configured = (int) $this->settings->get('datlechin-passkey.throttle_per_minute');

        return $configured > 0 ? $configured : self::DEFAULT_PER_MINUTE;
    }
}
