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

class RegistrationThrottler
{
    private const MAX_ATTEMPTS = 10;
    private const DECAY_SECONDS = 600;

    public function __construct(
        private readonly RateLimiter $limiter,
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ?bool
    {
        if ($request->getAttribute('routeName') !== 'datlechin-passkey.registration') {
            return null;
        }

        $key = 'datlechin-passkey.registration:'.RequestUtil::getActor($request)->id;

        return $this->limiter->hit($key, self::DECAY_SECONDS) > self::MAX_ATTEMPTS ? true : null;
    }
}
