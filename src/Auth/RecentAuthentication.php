<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\Passkey\Auth;

use Carbon\Carbon;
use Datlechin\Passkey\Exception\ConfirmationRequiredException;
use Flarum\Http\AccessToken;
use Flarum\Http\RememberAccessToken;
use Flarum\Http\RequestUtil;
use Flarum\Http\SessionAccessToken;
use Flarum\User\Exception\NotAuthenticatedException;
use Psr\Http\Message\ServerRequestInterface;

class RecentAuthentication
{
    private const SESSION_KEY = 'datlechin-passkey.confirmed';
    private const WINDOW_MINUTES = 10;

    public function assertRecent(ServerRequestInterface $request): void
    {
        if (! $this->isRecent($request)) {
            throw new ConfirmationRequiredException;
        }
    }

    public function isRecent(ServerRequestInterface $request): bool
    {
        $token = $this->sessionToken($request);
        if ($token === null) {
            return false;
        }

        $since = Carbon::now()->subMinutes(self::WINDOW_MINUTES);
        if ($token->created_at->greaterThan($since)) {
            return true;
        }

        $confirmed = $request->getAttribute('session')->get(self::SESSION_KEY);

        return is_array($confirmed)
            && ($confirmed['token_id'] ?? null) === $token->id
            && ($confirmed['at'] ?? 0) > $since->getTimestamp();
    }

    public function confirm(ServerRequestInterface $request): void
    {
        $token = $this->sessionToken($request);
        if ($token === null) {
            throw new NotAuthenticatedException;
        }

        $request->getAttribute('session')->put(self::SESSION_KEY, [
            'token_id' => $token->id,
            'at' => Carbon::now()->getTimestamp(),
        ]);
    }

    // Read from the session, not the request's token: a developer token's age says nothing about a login,
    // and a Token header can name a different user than the session does.
    private function sessionToken(ServerRequestInterface $request): ?AccessToken
    {
        $value = $request->getAttribute('session')?->get('access_token');
        $token = is_string($value) ? AccessToken::findValid($value) : null;

        $isLogin = $token instanceof SessionAccessToken || $token instanceof RememberAccessToken;

        return $isLogin && $token->user_id === RequestUtil::getActor($request)->id ? $token : null;
    }
}
