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
use Webauthn\Event\BackupStatusChangedEvent;

class SendBackupStatusChangedEmail
{
    public function __construct(
        private readonly PasskeyMailer $mailer,
    ) {
    }

    public function handle(BackupStatusChangedEvent $event): void
    {
        $passkey = Passkey::query()
            ->where('credential_id', Passkey::base64UrlEncode($event->credentialRecord->publicKeyCredentialId))
            ->with('user')
            ->first();

        if ($passkey === null || $passkey->user === null) {
            return;
        }

        $stateKey = $event->newValue
            ? 'datlechin-passkey.email.backup_state.synced'
            : 'datlechin-passkey.email.backup_state.unsynced';

        $this->mailer->send($passkey->user, 'backup_state', [
            'device' => $passkey->device_name,
            'state' => $this->mailer->trans($passkey->user, $stateKey),
        ]);
    }
}
