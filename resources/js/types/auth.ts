export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    last_login_at?: string | null;
    /** Null until the welcome tour has been shown once. */
    guide_seen_at?: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User | null;
};

export type Flash = {
    status: string | null;
    /** Fresh per response, so a repeated message still reads as new. */
    id: string | null;
};

export type SharedProps = {
    name: string;
    auth: Auth;
    flash: Flash;
};
