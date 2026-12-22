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

use Carbon\Carbon;
use Datlechin\Passkey\Model\Passkey;
use Flarum\Http\RememberAccessToken;
use Flarum\Mail\Job\SendInformationalEmailJob;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use Illuminate\Contracts\Queue\Queue;
use Illuminate\Support\Testing\Fakes\QueueFake;
use Psr\Http\Message\ResponseInterface;

abstract class PasskeyTestCase extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected const STALE_TOKEN = 'stale-session-token-0000000000000000000';

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('datlechin-passkey');

        $this->prepareDatabase([
            User::class => [$this->normalUser()],
            'access_tokens' => [[
                'id' => 10,
                'token' => self::STALE_TOKEN,
                'user_id' => 2,
                'type' => 'session_remember',
                'created_at' => Carbon::now()->subHour(),
                'last_activity_at' => Carbon::now(),
            ]],
        ]);
    }

    protected function call(string $method, string $path, ?ResponseInterface $previous = null, array $json = [], ?string $remember = null): ResponseInterface
    {
        $request = $this->request($method, $path, array_filter([
            'cookiesFrom' => $previous,
            'json' => $json,
        ]))->withAttribute('bypassCsrfToken', true);

        if ($remember !== null) {
            $request = $request->withCookieParams(['flarum_remember' => $remember]);
        }

        return $this->send($request);
    }

    protected function freshSession(int $userId = 2): string
    {
        $this->app();

        return RememberAccessToken::generate($userId)->token;
    }

    protected function register(SoftwareAuthenticator $authenticator, int $userId = 2): Passkey
    {
        $options = $this->call('GET', '/api/passkey/registration-options', remember: $this->freshSession($userId));
        $this->assertSame(200, $options->getStatusCode(), (string) $options->getBody());

        $response = $this->call('POST', '/api/passkey/registration', $options, [
            'credential' => $authenticator->create($this->json($options)),
            'deviceName' => 'Test key',
        ]);
        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());

        return Passkey::findOrFail($this->json($response)['data']['id']);
    }

    protected function json(ResponseInterface $response): array
    {
        return json_decode((string) $response->getBody(), true);
    }

    protected function errorCode(ResponseInterface $response): ?string
    {
        return $this->json($response)['errors'][0]['code'] ?? null;
    }

    protected function fakeQueue(): QueueFake
    {
        $container = $this->app()->getContainer();
        $fake = new QueueFake($container);
        $container->instance(Queue::class, $fake);

        return $fake;
    }

    /** @return string[] */
    protected function mailSubjects(QueueFake $queue): array
    {
        return $queue->pushed(SendInformationalEmailJob::class)
            ->map(fn (SendInformationalEmailJob $job) => (fn () => $this->subject)->call($job))
            ->all();
    }
}
