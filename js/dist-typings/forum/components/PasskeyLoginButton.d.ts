import Component, { ComponentAttrs } from 'flarum/common/Component';
import type Mithril from 'mithril';
export interface IPasskeyLoginButtonAttrs extends ComponentAttrs {
    className?: string;
}
export default class PasskeyLoginButton extends Component<IPasskeyLoginButtonAttrs> {
    protected loading: boolean;
    view(): Mithril.Children;
    protected signIn(e: MouseEvent): void;
}
