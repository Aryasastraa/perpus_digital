import { ShieldCheck } from 'lucide-react';
import { SectionCard } from '@/core/components/section-card';
import { RolePicker } from '../components/role-picker';
import type { RoleOption } from '../types';

type Props = {
    roles: RoleOption[];
    selected: string[];
    error?: string;
    disabled?: boolean;
    onChange: (roles: string[]) => void;
};

export const UserRolesSection = ({
    roles,
    selected,
    error,
    disabled,
    onChange,
}: Props) => (
    <SectionCard
        icon={ShieldCheck}
        title="Roles"
        description="You can only grant roles whose permissions you hold yourself."
    >
        {error && (
            <p className="mb-4 rounded-md bg-destructive/10 px-4 py-3 text-sm text-destructive">
                {error}
            </p>
        )}
        <RolePicker
            roles={roles}
            selected={selected}
            onChange={onChange}
            error={error}
            disabled={disabled}
        />
    </SectionCard>
);
