import { useForm } from '@inertiajs/react';
import { useCan } from '@/core/hooks/use-access';
import type { RoleOption, UserRow } from '../types';

type Props = {
    roles: RoleOption[];
    user?: UserRow;
};

/**
 * ⚠️ `roles` is part of Props but deliberately not destructured — same reason
 * as `matrix` in use-role-form: the options belong to the component that
 * renders them, not to the hook that submits the form.
 */
export const useUserForm = ({ user }: Props) => {
    const editing = user !== undefined;
    const canAssignRoles = useCan('user.assign-role');

    const { data, setData, post, put, processing, errors, transform } =
        useForm<{
            name: string;
            email: string;
            password: string;
            roles: string[];
        }>({
            name: user?.name ?? '',
            email: user?.email ?? '',
            password: '',
            roles: user?.roles?.map((role) => role.name) ?? [],
        });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        // The role picker is hidden without this permission, and the server
        // refuses `roles` from anyone who lacks it.
        transform(({ roles, ...rest }) =>
            canAssignRoles ? { ...rest, roles } : rest,
        );

        if (editing) {
            put(`/users/${user!.id}`);
        } else {
            post('/users');
        }
    };

    const title = editing ? `Edit ${user!.name}` : 'Add User';
    const submitLabel = editing ? 'Save Changes' : 'Add User';
    const passwordLabel = editing ? 'New Password' : 'Password';
    const passwordPlaceholder = editing
        ? 'Input new password'
        : 'Input your password';
    const passwordHelperText = editing
        ? 'Leave blank to keep the current one.'
        : 'Leave blank to generate one — it is shown once after saving. Either way, the account must change it at first sign-in.';

    return {
        editing,
        title,
        submitLabel,
        passwordLabel,
        passwordPlaceholder,
        passwordHelperText,
        data,
        setData,
        processing,
        errors,
        submit,
    };
};
