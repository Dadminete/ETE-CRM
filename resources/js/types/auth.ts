export type User = {
    id: number;
    name: string;
    email: string;
    role_label?: string | null;
    avatar?: string | null;
    email_verified_at: string | null;
    /* @chisel-2fa */
    two_factor_enabled?: boolean;
    /* @end-chisel-2fa */
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User | null;
    canViewDashboard: boolean;
    canViewUsers: boolean;
    canManageUsers: boolean;
    canManageRoles: boolean;
    canViewClients: boolean;
    canManageClients: boolean;
    canViewServices: boolean;
    canViewAccounting: boolean;
    canViewInvoices: boolean;
    canViewStationery: boolean;
    canViewExpenses: boolean;
    inactiveClientsCount: number | null;
};

export type BankAccountNavItem = {
    id: string;
    nombre: string;
    tipo: 'caja' | 'ahorro' | 'digital' | 'tarjeta';
};

export type BankGroupNavItem = {
    id: string;
    nombre: string;
    accounts: BankAccountNavItem[];
};

/* @chisel-passkeys */
export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};
/* @end-chisel-passkeys */

/* @chisel-2fa */
export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
/* @end-chisel-2fa */
