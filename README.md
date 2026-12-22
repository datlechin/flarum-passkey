# Passkey

[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE.md) [![Latest Stable Version](https://img.shields.io/packagist/v/datlechin/flarum-passkey.svg)](https://packagist.org/packages/datlechin/flarum-passkey) [![Total Downloads](https://img.shields.io/packagist/dt/datlechin/flarum-passkey.svg)](https://packagist.org/packages/datlechin/flarum-passkey) [![Sponsor](https://img.shields.io/github/sponsors/datlechin?logo=githubsponsors&label=Sponsor)](https://github.com/sponsors/datlechin)

A [Flarum](https://flarum.org) extension. Lets users sign in with a passkey: Face ID, Touch ID, Windows Hello, a phone or a security key. Passwords keep working next to it.

![The login modal with the passkey button](screenshots/login-modal.png)

## Features

- A passkey button in the login modal, and passkeys in the browser's autofill. No username needed.
- Users add, rename and revoke passkeys on their security page. Admins can revoke anyone's.
- Suggests adding a passkey after a password login. Dismissing it hides it for 30 days.
- A reminder banner for the groups you choose, until the member adds a passkey.
- Adding a passkey needs a login from the last 10 minutes, or the password or an existing passkey again.
- Emails the owner when a passkey is added or revoked, when it starts or stops syncing between devices, when it looks cloned, and when their password changes while they have passkeys.
- Names the passkey provider, such as iCloud Keychain, Google Password Manager, 1Password or YubiKey.
- Logs passkey activity to [Audit](https://github.com/flarum/audit) when it is installed.
- Passkeys are part of the exports and erasures of [GDPR](https://github.com/flarum/gdpr) when it is installed.
- English and Vietnamese.

![Passkeys on the security page](screenshots/passkeys-list.png)

| Adding a passkey | Suggestion after a password login |
| --- | --- |
| ![The add passkey modal](screenshots/add-passkey-modal.png) | ![The suggestion modal](screenshots/suggest-modal.png) |

## Installation

Requires Flarum 2.0 and PHP 8.3 or later. For Flarum 1.8, the same command installs version 1.x, which needs PHP 8.2.

```sh
composer require datlechin/flarum-passkey:"*"
```

Browsers only allow passkeys over HTTPS, or on `localhost`.

## Updating

```sh
composer update datlechin/flarum-passkey:"*"
php flarum migrate
php flarum cache:clear
```

## Configuration

![The settings page](screenshots/admin-settings.png)

| Setting | Default | Description |
| --- | --- | --- |
| Relying Party ID | The forum's host | The domain passkeys belong to. Changing it invalidates every existing passkey. |
| Relying Party display name | The forum title | Shown in the browser's passkey prompt. |
| Related origins | Empty | Other origins that may use the forum's passkeys, one per line. |
| User verification | Required | Always asks for a biometric or PIN. With `Preferred`, a stolen security key without a PIN is enough to sign in. |
| Failed passkey logins allowed per minute, per IP address | 10 | Successful logins are not counted. |

### Group reminder

Edit a group in **Admin > Permissions** and turn on **Remind members to add a passkey**. It does not block password login.

![The reminder setting of a group](screenshots/group-modal.png)

### Relying Party ID

Use the forum's host, such as `forum.example.com`, or a parent domain, such as `example.com`, to share passkeys between subdomains. Leave it empty unless you need that.

### Related origins

If the forum is reachable from more than one origin, list the others here. The extension serves the list at `/.well-known/webauthn`, where browsers look for it.

## Losing a passkey

Users can still sign in with their password, or reset it by email. Resetting the password does not remove passkeys, so revoke a lost one on the security page.

## Events

Listeners subscribe via the standard Flarum event bus.

| Event | Fired when |
|---|---|
| `Datlechin\Passkey\Event\PasskeyRegistered` | A new passkey has been verified and persisted. |
| `Datlechin\Passkey\Event\PasskeyRevoked` | A single passkey has been deleted via the API. |
| `Datlechin\Passkey\Event\PasskeyBulkRevoked` | The owner used the bulk-revoke action. Carries the count, fires once. |
| `Datlechin\Passkey\Event\PasskeyUsed` | A successful sign-in. `backupStateChanged` flags credentials whose BS bit moved. |
| `Datlechin\Passkey\Event\PasskeyCounterRegression` | An assertion failed the signature counter check. |
| `Flarum\User\Event\LoggedIn` | Also fires on a successful passkey sign-in. |

The web-auth library also emits `Webauthn\Event\BackupEligibilityChangedEvent` and `Webauthn\Event\BackupStatusChangedEvent` through the same bus.

## Sponsors

If this extension is useful to you, you can sponsor the work via [GitHub Sponsors](https://github.com/sponsors/datlechin) or [Buy Me a Coffee](https://buymeacoffee.com/ngoquocdat).

## Links

- [Packagist](https://packagist.org/packages/datlechin/flarum-passkey)
- [GitHub](https://github.com/datlechin/flarum-passkey)
- [Discuss](https://discuss.flarum.org/d/39230)
- [W3C WebAuthn Level 3](https://www.w3.org/TR/webauthn-3/)
- [FIDO Alliance Passkeys](https://fidoalliance.org/passkeys/)
