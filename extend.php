<?php

/*
 * This file is part of datlechin/flarum-passkey.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\Passkey;

use Datlechin\Passkey\Access\PasskeyPolicy;
use Datlechin\Passkey\Access\ScopePasskeyVisibility;
use Datlechin\Passkey\Api\Resource\PasskeyResource;
use Datlechin\Passkey\Controller\BulkRevokeController;
use Datlechin\Passkey\Controller\ConfirmController;
use Datlechin\Passkey\Controller\ConfirmOptionsController;
use Datlechin\Passkey\Controller\LoginController;
use Datlechin\Passkey\Controller\LoginOptionsController;
use Datlechin\Passkey\Controller\RegistrationController;
use Datlechin\Passkey\Controller\RegistrationOptionsController;
use Datlechin\Passkey\Controller\WellKnownController;
use Datlechin\Passkey\Event\PasskeyBulkRevoked;
use Datlechin\Passkey\Event\PasskeyCounterRegression;
use Datlechin\Passkey\Event\PasskeyRegistered;
use Datlechin\Passkey\Event\PasskeyRevoked;
use Datlechin\Passkey\Event\PasskeyUsed;
use Datlechin\Passkey\Listener\SendBackupStatusChangedEmail;
use Datlechin\Passkey\Listener\SendBulkRevokedEmail;
use Datlechin\Passkey\Listener\SendCounterRegressionEmail;
use Datlechin\Passkey\Listener\SendPasswordChangedEmail;
use Datlechin\Passkey\Listener\SendRegisteredEmail;
use Datlechin\Passkey\Listener\SendRevokedEmail;
use Datlechin\Passkey\Model\Passkey;
use Datlechin\Passkey\Search\PasskeySearcher;
use Datlechin\Passkey\Search\UserFilter;
use Datlechin\Passkey\Throttle\ConfirmThrottler;
use Datlechin\Passkey\Throttle\PasskeyLoginThrottler;
use Datlechin\Passkey\Throttle\RegistrationThrottler;
use Flarum\Api\Resource\GroupResource;
use Flarum\Api\Schema;
use Flarum\Extend;
use Flarum\Group\Group;
use Flarum\Search\Database\DatabaseSearchDriver;
use Flarum\User\Event\PasswordChanged;
use Flarum\User\User;
use Tobyz\JsonApiServer\Context as JsonApiContext;
use Webauthn\Event\BackupStatusChangedEvent;

return [
    (new Extend\ServiceProvider())
        ->register(PasskeyServiceProvider::class),

    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        ->css(__DIR__.'/less/forum.less'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js')
        ->css(__DIR__.'/less/admin.less'),

    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\Routes('api'))
        ->get('/passkey/login-options', 'datlechin-passkey.login-options', LoginOptionsController::class)
        ->post('/passkey/login', 'datlechin-passkey.login', LoginController::class)
        ->get('/passkey/confirm-options', 'datlechin-passkey.confirm-options', ConfirmOptionsController::class)
        ->post('/passkey/confirm', 'datlechin-passkey.confirm', ConfirmController::class)
        ->get('/passkey/registration-options', 'datlechin-passkey.registration-options', RegistrationOptionsController::class)
        ->post('/passkey/registration', 'datlechin-passkey.registration', RegistrationController::class)
        ->delete('/passkey/bulk-revoke', 'datlechin-passkey.bulk-revoke', BulkRevokeController::class),

    // The W3C related-origins document must be served at /.well-known/webauthn
    // on the apex of the relying party origin. We register it on the forum
    // route group so it shares the canonical host without an /api prefix.
    (new Extend\Routes('forum'))
        ->get('/.well-known/webauthn', 'datlechin-passkey.well-known', WellKnownController::class),

    (new Extend\Frontend('forum'))
        ->content(function (\Flarum\Frontend\Document $document, \Psr\Http\Message\ServerRequestInterface $request) {
            $actor = \Flarum\Http\RequestUtil::getActor($request);
            if ($actor->isGuest()) {
                return;
            }

            $isRequired = $actor->groups()->where('passkey_required', true)->exists();
            if (! $isRequired) {
                return;
            }

            $hasPasskey = Passkey::query()
                ->where('user_id', $actor->id)
                ->exists();

            if ($hasPasskey) {
                return;
            }

            $document->payload['datlechinPasskey'] = ['passkeyRequired' => true];
        }),

    (new Extend\ApiResource(PasskeyResource::class)),

    (new Extend\Policy())
        ->modelPolicy(Passkey::class, PasskeyPolicy::class),

    (new Extend\ModelVisibility(Passkey::class))
        ->scope(ScopePasskeyVisibility::class),

    (new Extend\SearchDriver(DatabaseSearchDriver::class))
        ->addSearcher(Passkey::class, PasskeySearcher::class)
        ->addFilter(PasskeySearcher::class, UserFilter::class),

    (new Extend\ErrorHandling())
        ->status('passkey_confirmation_required', 403)
        ->status('passkey_verification_failed', 400),

    (new Extend\ThrottleApi())
        ->set('datlechin-passkey.login', PasskeyLoginThrottler::class)
        ->set('datlechin-passkey.confirm', ConfirmThrottler::class)
        ->set('datlechin-passkey.registration', RegistrationThrottler::class),

    (new Extend\Event())
        ->listen(PasskeyRegistered::class, SendRegisteredEmail::class)
        ->listen(PasswordChanged::class, SendPasswordChangedEmail::class)
        ->listen(PasskeyRevoked::class, SendRevokedEmail::class)
        ->listen(PasskeyBulkRevoked::class, SendBulkRevokedEmail::class)
        ->listen(PasskeyCounterRegression::class, SendCounterRegressionEmail::class)
        ->listen(BackupStatusChangedEvent::class, SendBackupStatusChangedEmail::class),

    (new Extend\Settings())
        ->default('datlechin-passkey.rp_id', '')
        ->default('datlechin-passkey.rp_name', '')
        ->default('datlechin-passkey.related_origins', '')
        ->default('datlechin-passkey.user_verification', 'required')
        ->default('datlechin-passkey.throttle_per_minute', 10),

    (new Extend\Model(Group::class))
        ->cast('passkey_required', 'bool')
        ->default('passkey_required', false),

    (new Extend\ApiResource(GroupResource::class))
        ->fields(fn () => [
            Schema\Boolean::make('passkeyRequired')
                ->property('passkey_required')
                ->writable(fn ($model, JsonApiContext $context) => $context->getActor()->isAdmin()),
        ]),

    (new Extend\Model(User::class))
        ->hasMany('passkeys', Passkey::class, 'user_id'),

    (new Extend\Conditional())
        ->whenExtensionEnabled('flarum-gdpr', function () {
            return [
                (new \Flarum\Gdpr\Extend\UserData())->addType(GDPR\Passkeys::class),
            ];
        })
        ->whenExtensionEnabled('flarum-audit', fn () => [
            (new \Flarum\Audit\Extend\Audit())
                ->listen(PasskeyRegistered::class, 'user.passkey_added', fn (PasskeyRegistered $event) => [
                    'user_id' => $event->user->id,
                    'device' => $event->passkey->device_name,
                ])
                ->listen(PasskeyRevoked::class, 'user.passkey_revoked', fn (PasskeyRevoked $event) => [
                    'user_id' => $event->owner->id,
                    'device' => $event->passkey->device_name,
                ])
                ->listen(PasskeyBulkRevoked::class, 'user.passkeys_revoked', fn (PasskeyBulkRevoked $event) => [
                    'user_id' => $event->owner->id,
                    'count' => $event->count,
                ])
                ->listen(PasskeyUsed::class, 'user.logged_in_with_passkey', fn (PasskeyUsed $event) => [
                    'user_id' => $event->user->id,
                    'device' => $event->passkey->device_name,
                ]),
        ]),
];
