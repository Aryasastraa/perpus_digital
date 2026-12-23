import { UserRound } from 'lucide-react';
import { InputField } from '@/core/components/form/input-field';
import { PasswordField } from '@/core/components/form/password-field';
import { SectionCard } from '@/core/components/section-card';

type Props = {
    name: string;
    email: string;
    password: string;
    passwordHelperText: string;
    passwordLabel: string;
    passwordPlaceholder: string;
    errors: { name?: string; email?: string; password?: string };
    onNameChange: (value: string) => void;
    onEmailChange: (value: string) => void;
    onPasswordChange: (value: string) => void;
};

export const UserDetailsSection = ({
    name,
    email,
    password,
    passwordHelperText,
    passwordLabel,
    passwordPlaceholder,
    errors,
    onNameChange,
    onEmailChange,
    onPasswordChange,
}: Props) => (
    <SectionCard icon={UserRound} title="User Details">
        <div className="space-y-4">
            <InputField
                name="name"
                label="Full Name"
                value={name}
                onChange={onNameChange}
                error={errors.name}
                placeholder="Input your name"
                required
            />

            <InputField
                name="email"
                label="Email"
                type="email"
                value={email}
                onChange={onEmailChange}
                error={errors.email}
                placeholder="Input your email"
                required
            />

            <PasswordField
                name="password"
                label={passwordLabel}
                value={password}
                onChange={onPasswordChange}
                error={errors.password}
                placeholder={passwordPlaceholder}
                helperText={passwordHelperText}
            />
        </div>
    </SectionCard>
);
