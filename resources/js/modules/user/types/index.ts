export type UserRow = {
    id: number;
    name: string;
    email: string;
    should_change_password: boolean;
    last_login_at: string | null;
    created_at: string | null;
    roles?: { id: number; name: string }[];
};

export type RoleOption = {
    id: number;
    name: string;
};

export type { Paginated } from '@/core/components/table/data-table-pagination';
