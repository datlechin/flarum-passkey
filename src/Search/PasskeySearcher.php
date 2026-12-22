<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\Passkey\Search;

use Datlechin\Passkey\Model\Passkey;
use Flarum\Search\Database\AbstractSearcher;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;

class PasskeySearcher extends AbstractSearcher
{
    public function getQuery(User $actor): Builder
    {
        return Passkey::query()->whereVisibleTo($actor);
    }
}
