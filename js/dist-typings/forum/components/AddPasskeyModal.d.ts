import Modal, { IInternalModalAttrs } from 'flarum/common/components/Modal';
import ItemList from 'flarum/common/utils/ItemList';
import Stream from 'flarum/common/utils/Stream';
import type Mithril from 'mithril';
import type RequestError from 'flarum/common/utils/RequestError';
export interface IAddPasskeyModalAttrs extends IInternalModalAttrs {
    onSuccess?: () => void;
}
export default class AddPasskeyModal extends Modal<IAddPasskeyModalAttrs> {
    deviceName: Stream<string>;
    password: Stream<string>;
    confirming: boolean;
    oninit(vnode: Mithril.Vnode<IAddPasskeyModalAttrs, this>): void;
    className(): string;
    title(): Mithril.Children;
    content(): Mithril.Children;
    fields(): ItemList<Mithril.Children>;
    confirmFields(): ItemList<Mithril.Children>;
    hasPasskey(): boolean;
    onsubmit(e: SubmitEvent): void;
    register(): void;
    confirmWithPassword(): void;
    confirmWithPasskey(): void;
    confirmed(): void;
    onConfirmError(error: RequestError): void;
    private run;
    private showClientError;
    private guessDeviceName;
}
