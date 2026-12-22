<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\Passkey\GDPR;

use Datlechin\Passkey\Model\Passkey;
use Flarum\Gdpr\Data\Type;
use Illuminate\Support\Arr;

class Passkeys extends Type
{
    public static function piiFields(): array
    {
        return ['last_used_ip', 'user_agent_summary'];
    }

    public static function exportDescription(): string
    {
        return self::staticTranslator()->trans('datlechin-passkey.gdpr.export_description');
    }

    public static function anonymizeDescription(): string
    {
        return self::staticTranslator()->trans('datlechin-passkey.gdpr.anonymize_description');
    }

    public static function deleteDescription(): string
    {
        return self::staticTranslator()->trans('datlechin-passkey.gdpr.delete_description');
    }

    public function export(): ?array
    {
        $rows = Passkey::query()
            ->where('user_id', $this->user->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Passkey $p) => Arr::except($p->toArray(), ['public_key_cose', 'credential_id', 'user_handle', 'user_id']))
            ->all();

        if ($rows === []) {
            return null;
        }

        return ['passkeys.json' => $this->encodeForExport($rows)];
    }

    public function anonymize(): void
    {
        $this->delete();
    }

    public function delete(): void
    {
        Passkey::query()->where('user_id', $this->user->id)->delete();
    }
}
