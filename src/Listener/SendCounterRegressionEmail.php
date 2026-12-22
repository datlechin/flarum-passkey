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

use Datlechin\Passkey\Event\PasskeyCounterRegression;
use Datlechin\Passkey\Mail\PasskeyMailer;

class SendCounterRegressionEmail
{
    public function __construct(
        private readonly PasskeyMailer $mailer,
    ) {
    }

    public function handle(PasskeyCounterRegression $event): void
    {
        $this->mailer->send($event->owner, 'counter_regression', ['device' => $event->passkey->device_name]);
    }
}
