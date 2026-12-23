import { useForm } from '@inertiajs/react';
import type { MatrixGroup, RoleRow } from '../types';

type Props = {
    matrix: MatrixGroup[];
    role?: RoleRow;
};

/**
 * ⚠️ `matrix` is part of Props but deliberately not destructured: the caller
 * passes it because the form component needs it, while the hook itself only
 * ever deals with the values being submitted. Naming it here would be an
 * unused binding.
 */
export const useRoleForm = ({ role }: Props) => {
    const editing = role !== undefined;

    const { data, setData, post, put, processing, errors } = useForm<{
        name: string;
        description: string | null;
        permissions: string[];
    }>({
        name: role?.name ?? '',
        description: role?.description ?? '',
        permissions: role?.permissions ?? [],
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        if (editing) {
            put(`/roles/${role!.id}`);
        } else {
            post('/roles');
        }
    };

    const title = editing ? `Edit ${role!.name}` : 'New role';
    const submitLabel = editing ? 'Save changes' : 'Create role';

    return {
        editing,
        title,
        submitLabel,
        data,
        setData,
        processing,
        errors,
        submit,
    };
};
