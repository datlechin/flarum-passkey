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

use Datlechin\Passkey\Event\PasskeyUsed;
use Datlechin\Passkey\Exception\PasskeyVerificationException;
use Datlechin\Passkey\Throttle\PasskeyLoginThrottler;
use Datlechin\Passkey\WebAuthn\AssertionVerifier;
use Datlechin\Passkey\WebAuthn\ChallengeStore;
use Flarum\Http\RememberAccessToken;
use Flarum\Http\Rememberer;
use Flarum\Http\SessionAccessToken;
use Flarum\Http\SessionAuthenticator;
use Flarum\User\Event\LoggedIn;
use Flarum\User\Exception\NotAuthenticatedException;
use Flarum\User\LoginProvider;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Arr;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

class LoginController implements RequestHandlerInterface
{
    public function __construct(
        private readonly AssertionVerifier $verifier,
        private readonly ChallengeStore $challengeStore,
        private readonly SessionAuthenticator $authenticator,
        private readonly Rememberer $rememberer,
        private readonly Dispatcher $events,
        private readonly LoggerInterface $logger,
        private readonly PasskeyLoginThrottler $throttler,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        try {
            return $this->logIn($request);
        } catch (NotAuthenticatedException|PasskeyVerificationException $e) {
            $this->throttler->recordFailure($request);

            throw $e;
        }
    }

    private function logIn(ServerRequestInterface $request): ResponseInterface
    {
        $body = $request->getParsedBody();
        $remember = (bool) Arr::get($body, 'remember', true);
        $session = $request->getAttribute('session');

        $passkey = $this->verifier->verify(
            $request,
            $this->challengeStore->takeAssertion($session),
            Arr::get($body, 'credential'),
        );

        $user = $passkey->user;
        if (! $user->is_email_confirmed || ! $user->can('viewForum')) {
            throw new NotAuthenticatedException;
        }

        $loginProviderUser = LoginProvider::logIn('passkey', $passkey->getProviderIdentifier());
        if ($loginProviderUser === null || $loginProviderUser->id !== $user->id) {
            $this->logger->error('Passkey verified but login_providers link missing or mismatched', [
                'user_id' => $user->id,
                'passkey_id' => $passkey->id,
            ]);
            throw new PasskeyVerificationException;
        }

        $token = $remember
            ? RememberAccessToken::generate($user->id)
            : SessionAccessToken::generate($user->id);
        $token->touch(request: $request);

        $this->authenticator->logIn($session, $token);

        $this->events->dispatch(new LoggedIn($user, $token));
        $this->events->dispatch(new PasskeyUsed(
            user: $user,
            passkey: $passkey,
            request: $request,
            backupStateChanged: $passkey->wasChanged('backup_state'),
        ));

        $response = new JsonResponse([
            'token' => $token->token,
            'userId' => $user->id,
        ]);

        return $token instanceof RememberAccessToken
            ? $this->rememberer->remember($response, $token)
            : $response;
    }
}
