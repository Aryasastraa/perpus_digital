import { Link } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import { Button } from '@/core/components/ui/button';
import { useCan } from '@/core/hooks/use-access';
import { AuthenticatedLayout } from '@/core/layouts/authenticated-layout';
import { useUserForm } from '../hooks/use-user-form';
import { UserDetailsSection } from '../sections/user-details-section';
import { UserRolesSection } from '../sections/user-roles-section';
import type { RoleOption, UserRow } from '../types';

type Props = {
    roles: RoleOption[];
    user?: UserRow;
};

export const UserForm = ({ roles, user }: Props) => {
    const canAssignRoles = useCan('user.assign-role');
    const {
        editing,
        title,
        submitLabel,
        passwordHelperText,
        passwordLabel,
        passwordPlaceholder,
        data,
        setData,
        processing,
        errors,
        submit,
    } = useUserForm({ roles, user });

    return (
        <AuthenticatedLayout
            head={title}
            breadcrumbs={
                editing
                    ? [
                          { title: 'User Management', href: '/users' },
                          { title: user!.name, href: `/users/${user!.id}` },
                          { title: 'Edit' },
                      ]
                    : [
                          { title: 'User Management', href: '/users' },
                          { title: 'Add User' },
                      ]
            }
        >
            <form
                onSubmit={submit}
                className="grid items-start gap-4 lg:grid-cols-2"
            >
                <UserDetailsSection
                    name={data.name}
                    email={data.email}
                    password={data.password}
                    passwordHelperText={passwordHelperText}
                    passwordLabel={passwordLabel}
                    passwordPlaceholder={passwordPlaceholder}
                    errors={errors}
                    onNameChange={(value) => setData('name', value)}
                    onEmailChange={(value) => setData('email', value)}
                    onPasswordChange={(value) => setData('password', value)}
                />

                {canAssignRoles && (
                    <UserRolesSection
                        roles={roles}
                        selected={data.roles}
                        error={errors.roles}
                        disabled={processing}
                        onChange={(value) => setData('roles', value)}
                    />
                )}

                <div className="flex items-center gap-3 lg:col-span-2">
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
                        <Link href="/users">Cancel</Link>
                    </Button>
                </div>
            </form>
        </AuthenticatedLayout>
    );
};
