<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

use Carbon\Carbon;
use Illuminate\Database\Schema\Builder;

return [
    'up' => function (Builder $schema) {
        $schema->getConnection()->table('login_providers')->where('provider', 'passkey')->delete();
    },
    'down' => function (Builder $schema) {
        $db = $schema->getConnection();

        $db->table('passkeys')->orderBy('id')->each(function ($passkey) use ($db) {
            $db->table('login_providers')->insert([
                'user_id' => $passkey->user_id,
                'provider' => 'passkey',
                'identifier' => $passkey->credential_id,
                'created_at' => $passkey->created_at,
                'last_login_at' => $passkey->last_used_at ?? Carbon::now(),
            ]);
        });
    },
];
