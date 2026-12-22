<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\Passkey\Tests\integration;

use Flarum\Audit\AuditLog;
use Flarum\User\LoginProvider;
use PHPUnit\Framework\Attributes\Test;

class IntegrationsTest extends PasskeyTestCase
{
    #[Test]
    public function passkeys_do_not_skip_the_gdpr_password_check(): void
    {
        $this->extension('flarum-gdpr');
        $this->register(new SoftwareAuthenticator);

        $this->assertSame(0, LoginProvider::where('user_id', 2)->count());

        $response = $this->send($this->request('POST', '/api/user-erasure-requests', [
            'authenticatedAs' => 2,
            'json' => [
                'data' => ['type' => 'user-erasure-requests', 'attributes' => ['reason' => 'x']],
                'meta' => ['password' => 'wrong'],
            ],
        ]));

        $this->assertSame(422, $response->getStatusCode());
    }

    #[Test]
    public function passkey_activity_is_audited(): void
    {
        $this->extension('flarum-audit');
        $passkey = $this->register($authenticator = new SoftwareAuthenticator);

        $options = $this->call('GET', '/api/passkey/login-options');
        $this->call('POST', '/api/passkey/login', $options, ['credential' => $authenticator->get($this->json($options))]);
        $this->send($this->request('DELETE', "/api/passkeys/$passkey->id", ['authenticatedAs' => 2]));

        $this->assertSame(
            ['user.passkey_added', 'user.logged_in_with_passkey', 'user.passkey_revoked'],
            AuditLog::where('action', 'like', '%passkey%')->orderBy('id')->pluck('action')->all()
        );
    }
}
