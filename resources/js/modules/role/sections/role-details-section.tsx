import { ShieldCheck } from 'lucide-react';
import { InputField } from '@/core/components/form/input-field';
import { SectionCard } from '@/core/components/section-card';

type Props = {
    name: string;
    description: string | null;
    errors: { name?: string; description?: string };
    onNameChange: (value: string) => void;
    onDescriptionChange: (value: string) => void;
};

export const RoleDetailsSection = ({
    name,
    description,
    errors,
    onNameChange,
    onDescriptionChange,
}: Props) => (
    <SectionCard icon={ShieldCheck} title="Role Details">
        <div className="grid gap-4 sm:grid-cols-2">
            <InputField
                name="name"
                label="Name"
                value={name}
                onChange={onNameChange}
                error={errors.name}
                placeholder="content-editor"
                helperText="Lowercase words joined by hyphens."
                required
            />

            <InputField
                name="description"
                label="Description"
                value={description ?? ''}
                onChange={onDescriptionChange}
                error={errors.description}
                placeholder="What this role is for"
            />
        </div>
    </SectionCard>
);
