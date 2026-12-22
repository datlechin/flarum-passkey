<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\Passkey\Access;

use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;

class ScopePasskeyVisibility
{
    public function __invoke(User $actor, Builder $query): void
    {
        if ($actor->isGuest()) {
            $query->whereRaw('FALSE');
        } elseif (! $actor->isAdmin()) {
            $query->where('user_id', $actor->id);
        }
    }
}
