<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\Passkey\Tests\integration\api;

use Datlechin\Passkey\Model\Passkey;
use Datlechin\Passkey\Tests\integration\PasskeyTestCase;
use Datlechin\Passkey\Tests\integration\SoftwareAuthenticator;
use Flarum\Http\DeveloperAccessToken;

class EnrolmentTest extends PasskeyTestCase
{
    /** @test */
    public function recent_login_can_add_a_passkey_and_is_told_by_email(): void
    {
        $queue = $this->fakeQueue();

        $this->register(new SoftwareAuthenticator);

        $this->assertSame(1, Passkey::where('user_id', 2)->count());
        $this->assertCount(1, $subjects = $this->mailSubjects($queue));
        $this->assertSame('datlechin-passkey.email.registered.subject', $subjects[0]);
    }

    /** @test */
    public function old_session_must_confirm(): void
    {
        $response = $this->call('GET', '/api/passkey/registration-options', remember: self::STALE_TOKEN);

        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame('passkey_confirmation_required', $this->errorCode($response));
    }

    /** @test */
    public function old_session_can_confirm_with_password(): void
    {
        $confirm = $this->call('POST', '/api/passkey/confirm', json: ['password' => 'too-obscure'], remember: self::STALE_TOKEN);
        $this->assertSame(204, $confirm->getStatusCode(), (string) $confirm->getBody());

        $this->assertSame(200, $this->call('GET', '/api/passkey/registration-options', $confirm)->getStatusCode());
    }

    /** @test */
    public function wrong_password_does_not_confirm_and_is_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $response = $this->call('POST', '/api/passkey/confirm', json: ['password' => 'wrong'], remember: self::STALE_TOKEN);
            $this->assertSame(401, $response->getStatusCode());
        }

        $response = $this->call('POST', '/api/passkey/confirm', json: ['password' => 'too-obscure'], remember: self::STALE_TOKEN);
        $this->assertSame(429, $response->getStatusCode());
        $this->assertSame(403, $this->call('GET', '/api/passkey/registration-options', remember: self::STALE_TOKEN)->getStatusCode());
    }

    /** @test */
    public function old_session_can_confirm_with_an_existing_passkey(): void
    {
        $this->register($authenticator = new SoftwareAuthenticator);

        $options = $this->call('GET', '/api/passkey/confirm-options', remember: self::STALE_TOKEN);
        $this->assertSame(
            SoftwareAuthenticator::encode($authenticator->credentialId),
            $this->json($options)['allowCredentials'][0]['id']
        );

        $confirm = $this->call('POST', '/api/passkey/confirm', $options, ['credential' => $authenticator->get($this->json($options))]);
        $this->assertSame(204, $confirm->getStatusCode(), (string) $confirm->getBody());
        $this->assertSame(200, $this->call('GET', '/api/passkey/registration-options', $confirm)->getStatusCode());
    }

    /** @test */
    public function someone_elses_passkey_does_not_confirm(): void
    {
        $this->register($authenticator = new SoftwareAuthenticator, 1);

        $options = $this->call('GET', '/api/passkey/confirm-options', remember: self::STALE_TOKEN);
        $confirm = $this->call('POST', '/api/passkey/confirm', $options, ['credential' => $authenticator->get($this->json($options))]);

        $this->assertGreaterThanOrEqual(400, $confirm->getStatusCode());
        $this->assertSame(403, $this->call('GET', '/api/passkey/registration-options', remember: self::STALE_TOKEN)->getStatusCode());
    }

    /** @test */
    public function token_header_cannot_borrow_the_freshness_of_another_users_session(): void
    {
        $attacker = $this->freshSession(1);
        $victimToken = DeveloperAccessToken::generate(2)->token;

        $request = $this->request('GET', '/api/passkey/registration-options')
            ->withCookieParams(['flarum_remember' => $attacker])
            ->withHeader('Authorization', "Token $victimToken");

        $this->assertSame(403, $this->send($request)->getStatusCode());
    }

    /** @test */
    public function registered_credentials_are_excluded_by_their_real_id(): void
    {
        $this->register($authenticator = new SoftwareAuthenticator);

        $options = $this->json($this->call('GET', '/api/passkey/registration-options', remember: $this->freshSession()));

        $this->assertSame(
            SoftwareAuthenticator::encode($authenticator->credentialId),
            $options['excludeCredentials'][0]['id']
        );
    }
}
