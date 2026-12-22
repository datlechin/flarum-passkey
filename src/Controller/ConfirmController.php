<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\Passkey\Controller;

use Datlechin\Passkey\Auth\RecentAuthentication;
use Datlechin\Passkey\Exception\PasskeyVerificationException;
use Datlechin\Passkey\Throttle\ConfirmThrottler;
use Datlechin\Passkey\WebAuthn\AssertionVerifier;
use Datlechin\Passkey\WebAuthn\ChallengeStore;
use Flarum\Http\RequestUtil;
use Flarum\User\Exception\NotAuthenticatedException;
use Flarum\User\User;
use Illuminate\Support\Arr;
use Laminas\Diactoros\Response\EmptyResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class ConfirmController implements RequestHandlerInterface
{
    public function __construct(
        private readonly RecentAuthentication $recentAuthentication,
        private readonly AssertionVerifier $verifier,
        private readonly ChallengeStore $challengeStore,
        private readonly ConfirmThrottler $throttler,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();

        try {
            $this->authenticate($actor, $request);
        } catch (NotAuthenticatedException|PasskeyVerificationException $e) {
            $this->throttler->recordFailure($request);

            throw $e;
        }

        $this->recentAuthentication->confirm($request);

        return new EmptyResponse(204);
    }

    private function authenticate(User $actor, ServerRequestInterface $request): void
    {
        $body = (array) $request->getParsedBody();

        if (Arr::has($body, 'credential')) {
            $passkey = $this->verifier->verify(
                $request,
                $this->challengeStore->takeConfirmation($request->getAttribute('session')),
                Arr::get($body, 'credential'),
            );

            if ($passkey->user_id !== $actor->id) {
                throw new NotAuthenticatedException;
            }

            return;
        }

        $password = Arr::get($body, 'password');

        if (! is_string($password) || ! $actor->checkPassword($password)) {
            throw new NotAuthenticatedException;
        }
    }
}
