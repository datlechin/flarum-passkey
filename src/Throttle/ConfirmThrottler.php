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

use Flarum\Http\RequestUtil;
use Illuminate\Cache\RateLimiter;
use Psr\Http\Message\ServerRequestInterface;

class ConfirmThrottler
{
    private const MAX_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;

    public function __construct(
        private readonly RateLimiter $limiter,
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ?bool
    {
        if ($request->getAttribute('routeName') !== 'datlechin-passkey.confirm') {
            return null;
        }

        return $this->limiter->tooManyAttempts($this->key($request), self::MAX_ATTEMPTS) ? true : null;
    }

    public function recordFailure(ServerRequestInterface $request): void
    {
        $this->limiter->hit($this->key($request), self::DECAY_SECONDS);
    }

    private function key(ServerRequestInterface $request): string
    {
        return 'datlechin-passkey.confirm:'.RequestUtil::getActor($request)->id;
    }
}
