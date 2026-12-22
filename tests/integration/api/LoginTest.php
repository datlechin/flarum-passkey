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
use Flarum\User\Event\PasswordChanged;
use Flarum\User\User;
use Illuminate\Contracts\Events\Dispatcher;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

class LoginTest extends PasskeyTestCase
{
    private function logIn(SoftwareAuthenticator $authenticator): ResponseInterface
    {
        $options = $this->call('GET', '/api/passkey/login-options');

        return $this->call('POST', '/api/passkey/login', $options, ['credential' => $authenticator->get($this->json($options))]);
    }

    #[Test]
    public function passkey_logs_its_owner_in(): void
    {
        $this->register($authenticator = new SoftwareAuthenticator);

        $response = $this->logIn($authenticator);

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame(2, $this->json($response)['userId']);
    }

    #[Test]
    public function user_verification_is_required_by_default(): void
    {
        $this->register($authenticator = new SoftwareAuthenticator);
        $authenticator->userVerified = false;

        $this->assertNotSame(200, $this->logIn($authenticator)->getStatusCode());
    }

    #[Test]
    public function user_verification_can_be_relaxed_to_preferred(): void
    {
        $this->setting('datlechin-passkey.user_verification', 'preferred');
        $this->register($authenticator = new SoftwareAuthenticator);
        $authenticator->userVerified = false;

        $this->assertSame(200, $this->logIn($authenticator)->getStatusCode());
    }

    #[Test]
    public function password_change_keeps_passkeys_and_emails_the_owner(): void
    {
        $queue = $this->fakeQueue();
        $this->register($authenticator = new SoftwareAuthenticator);

        $events = $this->app()->getContainer()->make(Dispatcher::class);
        $events->dispatch(new PasswordChanged(User::findOrFail(2)));
        $events->dispatch(new PasswordChanged(User::findOrFail(1)));

        $this->assertSame(1, Passkey::where('user_id', 2)->count());
        $this->assertCount(2, $subjects = $this->mailSubjects($queue));
        $this->assertStringContainsString('Review the passkeys', $subjects[1]);
        $this->assertSame(200, $this->logIn($authenticator)->getStatusCode());
    }
}
