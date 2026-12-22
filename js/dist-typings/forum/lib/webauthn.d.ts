import type { PublicKeyCredentialCreationOptionsJSON, PublicKeyCredentialRequestOptionsJSON, RegistrationResponseJSON, AuthenticationResponseJSON } from '@simplewebauthn/browser';
import type RequestError from 'flarum/common/utils/RequestError';
export declare class PasskeyClientError extends Error {
    readonly kind: 'unsupported' | 'cancelled' | 'invalid_state' | 'security' | 'unknown';
    readonly cause?: unknown;
    constructor(kind: 'unsupported' | 'cancelled' | 'invalid_state' | 'security' | 'unknown', message: string, cause?: unknown);
}
export declare function isSupported(): boolean;
export declare function isAutofillSupported(): Promise<boolean>;
export declare function isConfirmationRequired(err: unknown): boolean;
export declare function fetchConfirmOptions(): Promise<PublicKeyCredentialRequestOptionsJSON>;
export declare function submitConfirmation(body: {
    password: string;
} | {
    credential: AuthenticationResponseJSON;
}, errorHandler?: (err: RequestError) => false | void): Promise<void>;
export declare function fetchRegistrationOptions(): Promise<PublicKeyCredentialCreationOptionsJSON>;
export declare function performRegistration(options: PublicKeyCredentialCreationOptionsJSON, useAutoRegister?: boolean): Promise<RegistrationResponseJSON>;
export declare function submitRegistration(credential: RegistrationResponseJSON, deviceName: string): Promise<{
    data: {
        id: string;
        attributes: Record<string, unknown>;
    };
}>;
export declare function fetchLoginOptions(): Promise<PublicKeyCredentialRequestOptionsJSON>;
export declare function performAuthentication(options: PublicKeyCredentialRequestOptionsJSON, useBrowserAutofill?: boolean): Promise<AuthenticationResponseJSON>;
export declare function submitLogin(credential: AuthenticationResponseJSON, remember?: boolean): Promise<{
    token: string;
    userId: number;
}>;
export declare function bulkRevoke(): Promise<void>;
