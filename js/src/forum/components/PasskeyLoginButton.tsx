import app from 'flarum/forum/app';
import Component, { ComponentAttrs } from 'flarum/common/Component';
import Button from 'flarum/common/components/Button';
import type Mithril from 'mithril';
import { fetchLoginOptions, performAuthentication, submitLogin, isSupported, PasskeyClientError } from '../lib/webauthn';

export interface IPasskeyLoginButtonAttrs extends ComponentAttrs {
  className?: string;
}

export default class PasskeyLoginButton extends Component<IPasskeyLoginButtonAttrs> {
  protected loading = false;

  view(): Mithril.Children {
    if (!isSupported()) {
      return null;
    }

    // Reuse the `LogInButton` class from core so the passkey button picks up
    // the same width, icon, and spacing treatment as OAuth provider buttons
    // (GitHub, Google, etc.) without copying their popup onclick handler.
    return (
      <Button
        type="button"
        className={`Button LogInButton ${this.attrs.className ?? ''}`}
        icon="fas fa-key"
        loading={this.loading}
        onclick={this.signIn.bind(this)}
      >
        {app.translator.trans('datlechin-passkey.forum.log_in.sign_in_with_passkey')}
      </Button>
    );
  }

  protected signIn(e: MouseEvent): void {
    e.preventDefault();

    this.loading = true;
    m.redraw();

    (async () => {
      const options = await fetchLoginOptions();
      const credential = await performAuthentication(options, false);
      await submitLogin(credential, true);
    })()
      .then(() => {
        window.location.reload();
      })
      .catch((err) => {
        this.loading = false;
        m.redraw();

        if (err instanceof PasskeyClientError && err.kind === 'cancelled') {
          return;
        }

        // Server errors have already shown an alert.
        if (!(err instanceof PasskeyClientError)) {
          return;
        }

        const messageByKind: Record<string, string> = {
          unsupported: 'datlechin-passkey.forum.log_in.unsupported',
          security: 'datlechin-passkey.forum.log_in.security_error',
        };
        const messageKey = messageByKind[err.kind] ?? 'datlechin-passkey.forum.log_in.failed';

        app.alerts.show({ type: 'error' }, app.translator.trans(messageKey));
      });
  }
}
