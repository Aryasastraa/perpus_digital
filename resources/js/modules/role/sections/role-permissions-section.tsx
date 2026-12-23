import { KeyRound } from 'lucide-react';
import { SectionCard } from '@/core/components/section-card';
import { PermissionMatrix } from '../components/permission-matrix';
import type { MatrixGroup } from '../types';

type Props = {
    matrix: MatrixGroup[];
    selected: string[];
    ungrantable: string[];
    error?: string;
    disabled?: boolean;
    onChange: (permissions: string[]) => void;
};

export const RolePermissionsSection = ({
    matrix,
    selected,
    ungrantable,
    error,
    disabled,
    onChange,
}: Props) => (
    <SectionCard
        icon={KeyRound}
        title="Permissions"
        description="Tick what people holding this role should be able to do."
    >
        {error && (
            <p className="mb-4 rounded-md bg-destructive/10 px-4 py-3 text-sm text-destructive">
                {error}
            </p>
        )}
        <PermissionMatrix
            matrix={matrix}
            selected={selected}
            onChange={onChange}
            ungrantable={ungrantable}
            disabled={disabled}
        />
    </SectionCard>
);
