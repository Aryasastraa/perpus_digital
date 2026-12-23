import { Link } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import { Button } from '@/core/components/ui/button';
import { useAccess } from '@/core/hooks/use-access';
import { AuthenticatedLayout } from '@/core/layouts/authenticated-layout';
import { useRoleForm } from '../hooks/use-role-form';
import { RoleDetailsSection } from '../sections/role-details-section';
import { RolePermissionsSection } from '../sections/role-permissions-section';
import type { MatrixGroup, RoleRow } from '../types';

type Props = {
    matrix: MatrixGroup[];
    role?: RoleRow;
};

export const RoleForm = ({ matrix, role }: Props) => {
    const { permissions: held } = useAccess();
    const { title, submitLabel, data, setData, processing, errors, submit } =
        useRoleForm({ matrix, role });

    const roleError = (errors as Record<string, string | undefined>).role;

    const ungrantable = matrix
        .flatMap((group) => group.modules)
        .flatMap((module) => module.permissions.map((p) => p.name))
        .filter((name) => !held.includes(name));

    return (
        <AuthenticatedLayout
            head={title}
            breadcrumbs={[{ title: 'Roles', href: '/roles' }, { title }]}
        >
            <form onSubmit={submit} className="space-y-4">
                <RoleDetailsSection
                    name={data.name}
                    description={data.description}
                    errors={errors}
                    onNameChange={(value) => setData('name', value)}
                    onDescriptionChange={(value) =>
                        setData('description', value)
                    }
                />

                <RolePermissionsSection
                    matrix={matrix}
                    selected={data.permissions}
                    ungrantable={ungrantable}
                    error={errors.permissions ?? roleError}
                    disabled={processing}
                    onChange={(permissions) =>
                        setData('permissions', permissions)
                    }
                />

                <div className="flex items-center gap-3">
                    <Button
                        type="submit"
                        disabled={processing}
                        className="border-0 bg-brand-accent font-semibold text-white hover:bg-brand-accent/90"
                    >
                        {processing && (
                            <Loader2 className="h-4 w-4 animate-spin" />
                        )}
                        {submitLabel}
                    </Button>
                    <Button variant="outline" asChild>
                        <Link href="/roles">Cancel</Link>
                    </Button>
                </div>
            </form>
        </AuthenticatedLayout>
    );
};
