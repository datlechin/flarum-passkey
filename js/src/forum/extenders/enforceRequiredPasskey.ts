import app from 'flarum/forum/app';
import AddPasskeyModal from '../components/AddPasskeyModal';
import { isSupported } from '../lib/webauthn';

export default function enforceRequiredPasskey(): void {
  if (!isSupported()) return;

  const required = (app.data as Record<string, any> | undefined)?.datlechinPasskey?.passkeyRequired;
  if (!required) return;

  // Wait one tick so other initializers finish wiring app.alerts.
  setTimeout(() => {
    app.alerts.show(
      {
        type: 'warning',
        dismissible: false,
        controls: [
          m(
            'a',
            {
              className: 'Button Button--link',
              onclick: (e: MouseEvent) => {
                e.preventDefault();
                app.modal.show(AddPasskeyModal, {
                  onSuccess: () => window.location.reload(),
                });
              },
              href: '#',
            },
            app.translator.trans('datlechin-passkey.forum.required.set_up')
          ),
        ],
      },
      app.translator.trans('datlechin-passkey.forum.required.body')
    );
  }, 0);
}
