<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\Passkey\Listener;

use Datlechin\Passkey\Event\PasskeyRevoked;
use Datlechin\Passkey\Mail\PasskeyMailer;

class SendRevokedEmail
{
    public function __construct(
        private readonly PasskeyMailer $mailer,
    ) {
    }

    public function handle(PasskeyRevoked $event): void
    {
        $actorKey = $event->actor->id === $event->owner->id
            ? 'datlechin-passkey.email.revoked.actor_self'
            : 'datlechin-passkey.email.revoked.actor_admin';

        $this->mailer->send($event->owner, 'revoked', [
            'device' => $event->passkey->device_name,
            'actor' => $this->mailer->trans($event->owner, $actorKey),
        ]);
    }
}
