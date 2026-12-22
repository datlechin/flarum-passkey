<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\Passkey\Mail;

use Flarum\Http\SlugManager;
use Flarum\Http\UrlGenerator;
use Flarum\Mail\Job\SendRawEmailJob;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\User;
use Illuminate\Contracts\Queue\Queue;
use Symfony\Contracts\Translation\TranslatorInterface;

class PasskeyMailer
{
    public function __construct(
        private readonly Queue $queue,
        private readonly SettingsRepositoryInterface $settings,
        private readonly TranslatorInterface $translator,
        private readonly UrlGenerator $url,
        private readonly SlugManager $slugs,
    ) {
    }

    /** @param array<string, string|int> $parameters */
    public function send(User $owner, string $key, array $parameters = []): void
    {
        if (! $owner->is_email_confirmed) {
            return;
        }

        $parameters += [
            'username' => $owner->display_name,
            'forum' => (string) $this->settings->get('forum_title'),
            'url' => $this->url->to('forum')->route('user', [
                'username' => $this->slugs->forResource(User::class)->toSlug($owner),
                'filter' => 'security',
            ]),
        ];

        $this->queue->push(new SendRawEmailJob(
            $owner->email,
            $this->trans($owner, "datlechin-passkey.email.$key.subject", $parameters),
            $this->trans($owner, "datlechin-passkey.email.$key.body", $parameters),
        ));
    }

    /** @param array<string, string|int> $parameters */
    public function trans(User $owner, string $key, array $parameters = []): string
    {
        $locale = $owner->getPreference('locale') ?: $this->settings->get('default_locale');

        return $this->translator->trans($key, $parameters, null, $locale ?: null);
    }
}
