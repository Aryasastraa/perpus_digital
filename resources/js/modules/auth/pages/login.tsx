import { useForm } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import { AppMark } from '@/core/components/app-mark';
import { InputField } from '@/core/components/form/input-field';
import { PasswordField } from '@/core/components/form/password-field';
import { Button } from '@/core/components/ui/button';
import { AuthLayout } from '@/core/layouts/auth-layout';

const Login = () => {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        post('/login', { onFinish: () => reset('password') });
    };

    return (
        <AuthLayout head="Login">
            <div className="mb-10">
                <div className="mb-6 flex justify-center md:hidden">
                    <AppMark className="size-14" />
                </div>
                <h2 className="mb-2 text-3xl font-bold tracking-tight text-brand-primary">
                    Sign In
                </h2>
                <p className="text-sm text-brand-muted">
                    Enter your credentials to access your account
                </p>
            </div>

            <form onSubmit={submit} className="space-y-5">
                <InputField
                    name="email"
                    label="Email"
                    type="email"
                    value={data.email}
                    onChange={(value) => setData('email', value)}
                    error={errors.email}
                    placeholder="Input your email"
                    required
                />
                <PasswordField
                    name="password"
                    label="Password"
                    value={data.password}
                    onChange={(value) => setData('password', value)}
                    error={errors.password}
                    placeholder="Input your password"
                    required
                />

                <Button
                    type="submit"
                    disabled={processing}
                    className="w-full cursor-pointer border-0 bg-brand-accent font-semibold text-brand-primary hover:bg-brand-accent-hover"
                >
                    {processing && <Loader2 className="h-4 w-4 animate-spin" />}
                    {processing ? '' : 'Login'}
                </Button>
            </form>
        </AuthLayout>
    );
};

export default Login;
