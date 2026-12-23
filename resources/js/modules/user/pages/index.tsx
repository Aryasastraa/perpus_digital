import { Link } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Plus } from 'lucide-react';
import { useMemo } from 'react';
import { RoleBadge } from '@/core/components/role-badge';
import { DataTable } from '@/core/components/table/data-table';
import { RowActions } from '@/core/components/table/row-actions';
import { Button } from '@/core/components/ui/button';
import { useCan } from '@/core/hooks/use-access';
import { AuthenticatedLayout } from '@/core/layouts/authenticated-layout';
import { GeneratedPasswordDialog } from '../components/generated-password-dialog';
import type { GeneratedPassword } from '../components/generated-password-dialog';
import type { Paginated, RoleOption, UserRow } from '../types';

type Props = {
    users: Paginated<UserRow>;
    roles: RoleOption[];
    filters: { search?: string; role?: string; per_page?: number };
    generated: GeneratedPassword | null;
};

const UserIndex = ({ users, roles, filters, generated }: Props) => {
    const canCreate = useCan('user.create');
    const canUpdate = useCan('user.update');
    const canDelete = useCan('user.delete');

    const columns = useMemo<ColumnDef<UserRow, unknown>[]>(
        () => [
            {
                accessorKey: 'name',
                header: 'Full Name',
                // Sortable columns are the ones UserService::SORTABLE lists;
                // the accessorKey doubles as the `sort` key it matches on.
                enableSorting: true,
                cell: ({ row }) => (
                    <Link
                        href={`/users/${row.original.id}`}
                        className="font-medium hover:underline"
                    >
                        {row.original.name}
                    </Link>
                ),
            },
            {
                accessorKey: 'email',
                header: 'Email',
                enableSorting: true,
            },
            {
                id: 'roles',
                header: 'Role',
                cell: ({ row }) => {
                    const held = row.original.roles ?? [];

                    if (held.length === 0) {
                        return <span className="text-slate-400">—</span>;
                    }

                    return (
                        <div className="flex flex-wrap gap-1">
                            {held.map((role) => (
                                <RoleBadge key={role.id} role={role.name} />
                            ))}
                        </div>
                    );
                },
            },
            {
                accessorKey: 'last_login_at',
                header: 'Last Signed In',
                enableSorting: true,
                cell: ({ row }) =>
                    row.original.last_login_at ? (
                        new Date(
                            row.original.last_login_at,
                        ).toLocaleDateString()
                    ) : (
                        <span className="text-slate-400">Never</span>
                    ),
            },
            {
                id: 'actions',
                header: 'Actions',
                cell: ({ row }) => (
                    <RowActions
                        label={row.original.name}
                        editHref={`/users/${row.original.id}/edit`}
                        deleteHref={`/users/${row.original.id}`}
                        deleteDescription={
                            <span>
                                This will deactivate the user{' '}
                                <span className="font-semibold text-foreground">
                                    {row.original.name}
                                </span>{' '}
                                (
                                <span className="text-muted-foreground">
                                    {row.original.email}
                                </span>
                                ). Everything they created stays exactly where
                                it is.
                            </span>
                        }
                        canEdit={canUpdate}
                        canDelete={canDelete}
                    />
                ),
            },
        ],
        [canUpdate, canDelete],
    );

    return (
        <AuthenticatedLayout
            head="User Management"
            breadcrumbs={[{ title: 'User Management' }]}
            headerAction={
                canCreate && (
                    <Button variant="outline" asChild>
                        <Link href="/users/create">
                            <Plus className="mr-2 h-4 w-4" />
                            Add User
                        </Link>
                    </Button>
                )
            }
        >
            <DataTable
                columns={columns}
                data={users}
                url="/users"
                filters={filters}
                tableFilters={[
                    {
                        key: 'role',
                        label: 'Role',
                        allLabel: 'All Role',
                        options: roles.map((role) => ({
                            value: role.name,
                            label: role.name,
                        })),
                    },
                ]}
            />

            {/* Keyed so a second account created in a row opens it afresh. */}
            <GeneratedPasswordDialog
                key={generated?.password}
                generated={generated}
            />
        </AuthenticatedLayout>
    );
};

export default UserIndex;
