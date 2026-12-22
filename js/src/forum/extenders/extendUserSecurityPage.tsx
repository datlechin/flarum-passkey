import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import type UserSecurityPage from 'flarum/forum/components/UserSecurityPage';
import FieldSet from 'flarum/common/components/FieldSet';
import type ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';
import PasskeyList from '../components/PasskeyList';

export default function extendUserSecurityPage(): void {
  extend('flarum/forum/components/UserSecurityPage', 'settingsItems', function (this: UserSecurityPage, items: ItemList<Mithril.Children>) {
    // Only admins can see someone else's passkeys.
    if (this.user !== app.session.user && !app.session.user!.isAdmin()) return;

    items.add(
      'datlechin-passkeys',
      <FieldSet className="UserSecurityPage-passkeys" label={app.translator.trans('datlechin-passkey.forum.settings.heading')}>
        <PasskeyList user={this.user!} />
      </FieldSet>,
      90
    );
  });
}
