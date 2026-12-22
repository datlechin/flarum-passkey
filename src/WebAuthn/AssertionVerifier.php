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
use Datlechin\Passkey\Event\PasskeyCounterRegression;
use Datlechin\Passkey\Exception\PasskeyVerificationException;
use Datlechin\Passkey\Model\Passkey;
use Flarum\User\Exception\NotAuthenticatedException;
use Illuminate\Contracts\Events\Dispatcher;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Throwable;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\Exception\CounterException;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialRequestOptions;

class AssertionVerifier
{
    public function __construct(
        private readonly ServerFactory $server,
        private readonly Dispatcher $events,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function verify(ServerRequestInterface $request, ?string $serializedOptions, mixed $credential): Passkey
    {
        if (! is_array($credential) && ! is_string($credential)) {
            throw new PasskeyVerificationException('Missing credential payload.');
        }

        if ($serializedOptions === null) {
            throw new PasskeyVerificationException('Assertion challenge expired or missing.');
        }

        $serializer = $this->server->serializer();
        $options = $serializer->deserialize($serializedOptions, PublicKeyCredentialRequestOptions::class, 'json');

        $payload = is_string($credential) ? $credential : json_encode($credential, JSON_THROW_ON_ERROR);
        $publicKeyCredential = $serializer->deserialize($payload, PublicKeyCredential::class, 'json');

        $response = $publicKeyCredential->response;
        if (! $response instanceof AuthenticatorAssertionResponse) {
            throw new PasskeyVerificationException('Expected an assertion response.');
        }

        $passkey = Passkey::where('credential_id', Passkey::base64UrlEncode($publicKeyCredential->rawId))->first();
        if ($passkey === null || $passkey->user === null) {
            throw new NotAuthenticatedException;
        }

        $record = $passkey->toCredentialRecord();

        try {
            $updated = $this->server->assertionValidator()->check(
                credentialRecord: $record,
                authenticatorAssertionResponse: $response,
                publicKeyCredentialRequestOptions: $options,
                host: $request->getUri()->getHost(),
                userHandle: null,
            );
        } catch (Throwable $e) {
            if ($this->isCounterRegression($e)) {
                $this->events->dispatch(new PasskeyCounterRegression(
                    owner: $passkey->user,
                    passkey: $passkey,
                    previousCounter: $record->counter,
                    observedCounter: (int) $response->authenticatorData->signCount,
                    request: $request,
                ));
            }

            // The client gets a fixed message, so it can't probe which step rejected it.
            $this->logger->warning('Passkey assertion verification failed', ['exception' => $e]);

            throw new PasskeyVerificationException;
        }

        $passkey->syncFromCredentialRecord($updated);
        $passkey->last_used_at = Carbon::now();
        $passkey->last_used_ip = $request->getAttribute('ipAddress');
        $passkey->save();

        return $passkey;
    }

    private function isCounterRegression(Throwable $e): bool
    {
        for ($current = $e; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof CounterException) {
                return true;
            }
        }

        return false;
    }
}
