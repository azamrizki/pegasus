/**
 * The signed-in operator as shared in `auth.user`. Dates are `Y-m-d H:i:s` strings, shown verbatim.
 */
export type Operator = {
    id: number;
    username: string;
    fullname: string | null;
    email: string | null;
    phone: string | null;
    active: boolean;
    blocked: boolean;
    status: 'online' | 'offline';
    last_login: string | null;
    last_seen: string | null;
    totp_enabled: boolean;
    totp_confirmed_at: string | null;
    created_at: string | null;
    updated_at: string | null;
};

export type Auth = {
    /** Null for guests. */
    user: Operator | null;
    /** Abilities the operator holds, as `permission.name => true`; a superadmin gets the whole catalogue. */
    can: Record<string, boolean>;
    /** Whether the operator set a PIN: the confirm dialog asks for it and the screen can be locked. */
    pin: boolean;
};

export type Flash = {
    success: string | null;
    error: string | null;
    warning: string | null;
    info: string | null;
};

export type AppRelease = {
    version: string;
    commit: string | null;
    released_at: string | null;
};
