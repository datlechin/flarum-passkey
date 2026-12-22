<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\Passkey\Tests\integration\throttle;

use Datlechin\Passkey\Throttle\PasskeyLoginThrottler;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\Testing\integration\TestCase;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\Repository;
use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\Attributes\Test;

class PasskeyLoginThrottlerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('datlechin-passkey');
        $this->prepareDatabase([]);
    }

    #[Test]
    public function it_only_acts_on_the_login_route(): void
    {
        $throttler = $this->make($limit = 5);

        $result = $throttler($this->buildRequest(routeName: 'datlechin-passkey.registration', ip: '203.0.113.1'));

        $this->assertNull($result);
    }

    #[Test]
    public function it_has_no_opinion_below_the_limit(): void
    {
        $throttler = $this->make($limit = 2);
        $request = $this->buildRequest(routeName: 'datlechin-passkey.login', ip: '203.0.113.5');

        $throttler->recordFailure($request);

        $this->assertNull($throttler($request));
    }

    #[Test]
    public function it_blocks_after_too_many_failures(): void
    {
        $throttler = $this->make($limit = 2);
        $request = $this->buildRequest(routeName: 'datlechin-passkey.login', ip: '203.0.113.7');

        $throttler->recordFailure($request);
        $throttler->recordFailure($request);

        $this->assertTrue($throttler($request));
    }

    #[Test]
    public function buckets_are_isolated_per_ip(): void
    {
        $throttler = $this->make($limit = 1);

        $a = $this->buildRequest(routeName: 'datlechin-passkey.login', ip: '203.0.113.1');
        $b = $this->buildRequest(routeName: 'datlechin-passkey.login', ip: '203.0.113.2');

        $throttler->recordFailure($a);

        $this->assertTrue($throttler($a));
        $this->assertNull($throttler($b));
    }

    private function make(int $limit): PasskeyLoginThrottler
    {
        $limiter = new RateLimiter(new Repository(new ArrayStore()));

        $settings = $this->app()->getContainer()->make(SettingsRepositoryInterface::class);
        $settings->set('datlechin-passkey.throttle_per_minute', (string) $limit);

        return new PasskeyLoginThrottler($limiter, $settings);
    }

    private function buildRequest(string $routeName, string $ip): ServerRequest
    {
        return (new ServerRequest())
            ->withAttribute('routeName', $routeName)
            ->withAttribute('ipAddress', $ip);
    }
}
