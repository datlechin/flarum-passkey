<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

use Datlechin\Passkey\Model\Passkey;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return [
    'up' => function (Builder $schema) {
        $schema->table('passkeys', function (Blueprint $table) {
            $table->string('user_handle', 88)->default('')->after('user_id');
        });

        $passkeys = $schema->getConnection()->table('passkeys');

        // Passkeys made before this column carry the user id as their handle, and authenticators keep sending it.
        foreach ($passkeys->clone()->distinct()->pluck('user_id') as $userId) {
            $passkeys->clone()
                ->where('user_id', $userId)
                ->update(['user_handle' => Passkey::base64UrlEncode((string) $userId)]);
        }
    },
    'down' => function (Builder $schema) {
        $schema->table('passkeys', function (Blueprint $table) {
            $table->dropColumn('user_handle');
        });
    },
];
