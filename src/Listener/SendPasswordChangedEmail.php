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

use Datlechin\Passkey\Mail\PasskeyMailer;
use Datlechin\Passkey\Model\Passkey;
use Flarum\User\Event\PasswordChanged;

class SendPasswordChangedEmail
{
    public function __construct(
        private readonly PasskeyMailer $mailer,
    ) {
    }

    public function handle(PasswordChanged $event): void
    {
        $count = Passkey::where('user_id', $event->user->id)->count();

        if ($count > 0) {
            $this->mailer->send($event->user, 'password_changed', ['count' => $count]);
        }
    }
}
