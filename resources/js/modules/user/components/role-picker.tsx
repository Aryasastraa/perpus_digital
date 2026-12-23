import { Checkbox } from '@/core/components/ui/checkbox';
import { Label } from '@/core/components/ui/label';
import type { RoleOption } from '../types';

type Props = {
    roles: RoleOption[];
    selected: string[];
    onChange: (roles: string[]) => void;
    error?: string;
    disabled?: boolean;
};

export const RolePicker = ({
    roles,
    selected,
    onChange,
    error,
    disabled,
}: Props) => {
    const toggle = (name: string) => {
        onChange(
            selected.includes(name)
                ? selected.filter((role) => role !== name)
                : [...selected, name],
        );
    };

    return (
        <div className="grid gap-2">
            {error && <p className="text-sm text-destructive">{error}</p>}

            {roles.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    No roles exist yet.
                </p>
            ) : (
                <div className="grid gap-2 sm:grid-cols-2">
                    {roles.map((role) => (
                        <div
                            key={role.id}
                            className="flex items-center gap-2 rounded-md border p-3"
                        >
                            <Checkbox
                                id={`role-${role.id}`}
                                checked={selected.includes(role.name)}
                                onCheckedChange={() => toggle(role.name)}
                                disabled={disabled}
                            />
                            <Label
                                htmlFor={`role-${role.id}`}
                                className="font-normal"
                            >
                                {role.name}
                            </Label>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
};
