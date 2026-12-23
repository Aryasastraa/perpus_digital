import { Link } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Lock, Plus } from 'lucide-react';
import { useMemo } from 'react';
import { DataTable } from '@/core/components/table/data-table';
import { RowActions } from '@/core/components/table/row-actions';
import { Badge } from '@/core/components/ui/badge';
import { Button } from '@/core/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/core/components/ui/tooltip';
import { useCan } from '@/core/hooks/use-access';
import { AuthenticatedLayout } from '@/core/layouts/authenticated-layout';
import type { Paginated, RoleRow } from '../types';

type Props = {
    roles: Paginated<RoleRow>;
    filters: {
        search?: string;
        per_page?: number;
    };
};

const RoleIndex = ({ roles, filters }: Props) => {
    const canCreate = useCan('role.create');
    const canUpdate = useCan('role.update');
    const canDelete = useCan('role.delete');

    const columns = useMemo<ColumnDef<RoleRow, unknown>[]>(
        () => [
            {
                accessorKey: 'name',
                header: 'Name',
                enableSorting: true,
                cell: ({ row }) => (
                    <span className="flex items-center gap-2 font-medium">
                        {row.original.name}
                        {row.original.is_system && (
                            <Tooltip>
                                <TooltipTrigger asChild>
                                    <Badge variant="outline">
                                        <Lock className="size-3" />
                                        system
                                    </Badge>
                                </TooltipTrigger>
                                <TooltipContent>
                                    Defined in code. Cannot be edited or
                                    deleted.
                                </TooltipContent>
                            </Tooltip>
                        )}
                    </span>
                ),
            },
            {
                accessorKey: 'description',
                header: 'Description',
                enableSorting: true,
                cell: ({ row }) => (
                    <span className="text-muted-foreground">
                        {row.original.description ?? '—'}
                    </span>
                ),
            },
            {
                id: 'permissions',
                header: 'Permissions',
                cell: ({ row }) => (
                    <Badge variant="secondary">
                        {row.original.permissions?.length ?? 0}
                    </Badge>
                ),
            },
            {
                accessorKey: 'users',
                header: 'Users',
                enableSorting: true,
                cell: ({ row }) => (
                    <span className="text-muted-foreground">
                        {row.original.users_count ?? 0}
                    </span>
                ),
            },
            {
                id: 'actions',
                header: '',
                cell: ({ row }) => (
                    <RowActions
                        label={row.original.name}
                        editHref={`/roles/${row.original.id}/edit`}
                        deleteHref={`/roles/${row.original.id}`}
                        deleteDescription="Anyone holding this role loses the access it granted, immediately."
                        canEdit={canUpdate && !row.original.is_system}
                        canDelete={canDelete && !row.original.is_system}
                    />
                ),
            },
        ],
        [canUpdate, canDelete],
    );

    return (
        <AuthenticatedLayout
            head="Roles"
            breadcrumbs={[{ title: 'Roles' }]}
            headerAction={
                canCreate && (
                    <Button asChild>
                        <Link href="/roles/create">
                            <Plus className="size-4.5" />
                            New role
                        </Link>
                    </Button>
                )
            }
        >
            <DataTable
                columns={columns}
                data={roles}
                url="/roles"
                filters={filters}
            />
        </AuthenticatedLayout>
    );
};

export default RoleIndex;
