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

use Datlechin\Passkey\Event\PasskeyBulkRevoked;
use Datlechin\Passkey\Mail\PasskeyMailer;

class SendBulkRevokedEmail
{
    public function __construct(
        private readonly PasskeyMailer $mailer,
    ) {
    }

    public function handle(PasskeyBulkRevoked $event): void
    {
        $actorKey = $event->actor->id === $event->owner->id
            ? 'datlechin-passkey.email.bulk_revoked.actor_self'
            : 'datlechin-passkey.email.bulk_revoked.actor_admin';

        $this->mailer->send($event->owner, 'bulk_revoked', [
            'count' => $event->count,
            'actor' => $this->mailer->trans($event->owner, $actorKey),
        ]);
    }
}
