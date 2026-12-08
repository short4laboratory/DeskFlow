export type UserRole = 'member' | 'admin';

/** The logged-in user as shared by HandleInertiaRequests (deliberately minimal). */
export type User = {
    id: number;
    name: string;
    email: string;
    role: UserRole;
};

export type Auth = {
    user: User | null;
    /** Link to the Filament admin panel; only set for admins. */
    adminUrl: string | null;
};
