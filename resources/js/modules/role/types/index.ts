export type PermissionOption = {
    name: string;
    label: string;

    /**
     * The module this permission came from, when it is not the card's own.
     *
     * Present on permissions borrowed from a module with no sidebar page of
     * its own. The matrix is read against the sidebar, so those have no heading
     * to be found by; they are drawn under the page that uses them, with this as
     * a sub-heading.
     */
    section?: string;
};

export type MatrixModule = {
    key: string;
    name: string;
    description: string;
    permissions: PermissionOption[];
};

export type MatrixGroup = {
    group: string;
    modules: MatrixModule[];
};

export type RoleRow = {
    id: number;
    name: string;
    description: string | null;
    is_system: boolean;
    users_count?: number;
    permissions?: string[];
};

export type { Paginated } from '@/core/components/table/data-table-pagination';
