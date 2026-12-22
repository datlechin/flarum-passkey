import { extend } from 'flarum/common/extend';
import type Mithril from 'mithril';
import { fetchLoginOptions, performAuthentication, submitLogin, isAutofillSupported } from '../lib/webauthn';

export default function setupConditionalUi(): void {
  extend('flarum/forum/components/LogInModal', 'oncreate', function (_returnValue: void, ...args: unknown[]) {
    const vnode = args[0] as Mithril.VnodeDOM;
    const input = (vnode.dom as HTMLElement).querySelector<HTMLInputElement>('input[name="identification"]');
    if (!input) return;

    attach(input).catch(() => {});
  });
}

async function attach(input: HTMLInputElement): Promise<void> {
  if (!(await isAutofillSupported())) return;

  // Preserve any existing autocomplete tokens (Flarum sets `username` on this
  // field) and append `webauthn` so the picker has somewhere to anchor.
  const existing = (input.getAttribute('autocomplete') ?? '').split(/\s+/).filter(Boolean);
  if (!existing.includes('webauthn')) existing.push('webauthn');
  input.setAttribute('autocomplete', existing.join(' '));

  await listen(input);
}

async function listen(input: HTMLInputElement): Promise<void> {
  if (!input.isConnected) return;

  const options = await fetchLoginOptions();

  // Browsers ignore the timeout for autofill, so swap the challenge before the server drops it.
  const refresh = setTimeout(() => listen(input).catch(() => {}), options.timeout);

  try {
    const credential = await performAuthentication(options, true);
    await submitLogin(credential, true);
    window.location.reload();
  } finally {
    clearTimeout(refresh);
  }
}
