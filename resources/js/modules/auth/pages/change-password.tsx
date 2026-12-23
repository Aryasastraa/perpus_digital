import { router, useForm } from '@inertiajs/react';
import { Loader2, ShieldAlert } from 'lucide-react';
import { PasswordField } from '@/core/components/form/password-field';
import { Button } from '@/core/components/ui/button';
import { AuthLayout } from '@/core/layouts/auth-layout';

type Props = {
    forced: boolean;
};

const ChangePassword = ({ forced }: Props) => {
    const { data, setData, put, processing, errors, reset } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        put('/password/change', {
            onError: () => reset('current_password'),
        });
    };

    return (
        <AuthLayout head="Change Password">
            <div className="mb-10">
                <h2 className="mb-2 text-3xl font-bold tracking-tight text-brand-primary">
                    Change Password
                </h2>
                <p className="text-sm text-brand-primary/50">
                    {forced
                        ? 'Someone else set the password you signed in with. Pick your own to continue.'
                        : 'Pick a new password for your account.'}
                </p>
            </div>

            {forced && (
                <div className="mb-6 flex gap-3 rounded-lg border border-brand-accent/30 bg-brand-accent/10 p-4">
                    <ShieldAlert className="mt-0.5 h-5 w-5 shrink-0 text-brand-accent" />
                    <p className="text-sm text-brand-primary/70">
                        Until this is done, the rest of the application stays
                        locked.
                    </p>
                </div>
            )}

            <form onSubmit={submit} className="space-y-5">
                <PasswordField
                    name="current_password"
                    label="Current password"
                    value={data.current_password}
                    onChange={(value) => setData('current_password', value)}
                    error={errors.current_password}
                    placeholder="The password you signed in with"
                    required
                />
                <PasswordField
                    name="password"
                    label="New password"
                    value={data.password}
                    onChange={(value) => setData('password', value)}
                    error={errors.password}
                    placeholder="Input your new password"
                    required
                />
                <PasswordField
                    name="password_confirmation"
                    label="Confirm new password"
                    value={data.password_confirmation}
                    onChange={(value) =>
                        setData('password_confirmation', value)
                    }
                    error={errors.password_confirmation}
                    placeholder="Repeat your new password"
                    required
                />

                <Button
                    type="submit"
                    disabled={processing}
                    className="w-full cursor-pointer border-0 bg-brand-accent font-semibold text-white hover:bg-brand-accent/90"
                >
                    {processing && <Loader2 className="h-4 w-4 animate-spin" />}
                    {processing ? '' : 'Change Password'}
                </Button>

                {/*
                 * The way out for someone who cannot finish — otherwise the
                 * only escape from a half-set-up account is clearing cookies.
                 */}
                {forced && (
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={() => router.post('/logout')}
                        className="w-full cursor-pointer text-brand-primary/50 hover:text-brand-primary"
                    >
                        Sign out instead
                    </Button>
                )}
            </form>
        </AuthLayout>
    );
};

export default ChangePassword;
