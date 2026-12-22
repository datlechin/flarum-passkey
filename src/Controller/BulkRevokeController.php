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

use Datlechin\Passkey\Event\PasskeyBulkRevoked;
use Datlechin\Passkey\Model\Passkey;
use Flarum\Http\RequestUtil;
use Flarum\User\Exception\NotAuthenticatedException;
use Illuminate\Contracts\Events\Dispatcher;
use Laminas\Diactoros\Response\EmptyResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

// Outside PasskeyResource because its /passkeys/{id} route shadows static siblings.
class BulkRevokeController implements RequestHandlerInterface
{
    public function __construct(
        private readonly Dispatcher $events,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $actor = RequestUtil::getActor($request);
        if ($actor->isGuest()) {
            throw new NotAuthenticatedException;
        }

        $count = Passkey::query()->where('user_id', $actor->id)->delete();

        if ($count === 0) {
            return new EmptyResponse(204);
        }

        $this->events->dispatch(new PasskeyBulkRevoked(
            owner: $actor,
            actor: $actor,
            count: $count,
        ));

        return new EmptyResponse(204);
    }
}
