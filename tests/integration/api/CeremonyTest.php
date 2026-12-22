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

use Carbon\Carbon;
use Datlechin\Passkey\Model\Passkey;
use Datlechin\Passkey\Tests\integration\PasskeyTestCase;
use Datlechin\Passkey\Tests\integration\SoftwareAuthenticator;
use Illuminate\Database\ConnectionInterface;
use PHPUnit\Framework\Attributes\Test;

class CeremonyTest extends PasskeyTestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function malformed_credential_is_a_client_error_and_uses_up_the_challenge(): void
    {
        $this->register($authenticator = new SoftwareAuthenticator);
        $options = $this->call('GET', '/api/passkey/login-options');

        foreach ([['id' => 'x'], 'not json', 5] as $credential) {
            $response = $this->call('POST', '/api/passkey/login', $options, ['credential' => $credential]);
            $this->assertSame(400, $response->getStatusCode());
            $this->assertSame('passkey_verification_failed', $this->errorCode($response));
        }

        $response = $this->call('POST', '/api/passkey/login', $options, ['credential' => $authenticator->get($this->json($options))]);
        $this->assertSame(400, $response->getStatusCode());
    }

    #[Test]
    public function challenge_expires(): void
    {
        $this->register($authenticator = new SoftwareAuthenticator);

        foreach ([300 => 200, 331 => 400] as $seconds => $status) {
            Carbon::setTestNow();
            $options = $this->call('GET', '/api/passkey/login-options');
            Carbon::setTestNow(Carbon::now()->addSeconds($seconds));

            $response = $this->call('POST', '/api/passkey/login', $options, ['credential' => $authenticator->get($this->json($options))]);
            $this->assertSame($status, $response->getStatusCode(), "after $seconds seconds");
        }
    }

    #[Test]
    public function failed_logins_are_throttled_and_successful_ones_are_not_counted(): void
    {
        $this->setting('datlechin-passkey.throttle_per_minute', 2);
        $this->register($authenticator = new SoftwareAuthenticator);

        $attempt = function (mixed $credential) use ($authenticator) {
            $options = $this->call('GET', '/api/passkey/login-options');

            return $this->call('POST', '/api/passkey/login', $options, [
                'credential' => $credential ?? $authenticator->get($this->json($options)),
            ])->getStatusCode();
        };

        $this->assertSame([200, 200, 200], [$attempt(null), $attempt(null), $attempt(null)]);
        $this->assertSame([400, 400, 429], [$attempt('x'), $attempt('x'), $attempt(null)]);
    }

    #[Test]
    public function user_handle_is_random_and_shared_by_the_accounts_passkeys(): void
    {
        $first = new SoftwareAuthenticator;
        $second = new SoftwareAuthenticator;
        $other = new SoftwareAuthenticator;

        $this->register($first);
        $this->register($second);
        $this->register($other, 1);

        $this->assertSame(64, strlen($first->userHandle));
        $this->assertSame($first->userHandle, $second->userHandle);
        $this->assertNotSame($first->userHandle, $other->userHandle);
    }

    #[Test]
    public function migration_keeps_older_passkeys_working(): void
    {
        $passkey = $this->register($authenticator = new SoftwareAuthenticator);

        $schema = $this->app()->getContainer()->make(ConnectionInterface::class)->getSchemaBuilder();
        $migration = require __DIR__.'/../../../migrations/2026_12_23_000001_add_user_handle_to_passkeys.php';
        $migration['down']($schema);
        $migration['up']($schema);

        $this->assertSame('2', Passkey::base64UrlDecode($passkey->fresh()->user_handle));

        $authenticator->userHandle = '2';
        $options = $this->call('GET', '/api/passkey/login-options');
        $response = $this->call('POST', '/api/passkey/login', $options, ['credential' => $authenticator->get($this->json($options))]);
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
    }

    #[Test]
    public function registration_is_throttled_per_user(): void
    {
        $session = $this->freshSession();

        for ($i = 0; $i < 10; $i++) {
            $this->assertSame(400, $this->call('POST', '/api/passkey/registration', json: ['credential' => 'x'], remember: $session)->getStatusCode());
        }

        $this->assertSame(429, $this->call('POST', '/api/passkey/registration', json: ['credential' => 'x'], remember: $session)->getStatusCode());
        $this->assertSame(400, $this->call('POST', '/api/passkey/registration', json: ['credential' => 'x'], remember: $this->freshSession(1))->getStatusCode());
    }
}
