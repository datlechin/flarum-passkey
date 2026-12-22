<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

use Illuminate\Database\Schema\Builder;

return [
    'up' => function (Builder $schema) {
        $schema->getConnection()->table('settings')
            ->where('key', 'datlechin-passkey.user_verification')
            ->where('value', 'discouraged')
            ->delete();
    },
    'down' => function (Builder $schema) {
    },
];
