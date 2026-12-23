import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { AppMark } from '@/core/components/app-mark';
import type { SharedProps } from '@/types';

type Props = {
    children: ReactNode;
    head: string;
};

export const AuthLayout = ({ children, head }: Props) => {
    const { name } = usePage<SharedProps>().props;

    return (
        <div className="flex min-h-screen items-center justify-center bg-brand-light p-4">
            <Head title={head} />
            <div className="grid w-full max-w-5xl overflow-hidden rounded-xl border border-brand-primary/10 bg-white shadow-lg md:grid-cols-2">
                {/* Left panel — branding. Put a tagline or illustration here. */}
                <div className="relative hidden bg-brand-primary p-8 md:flex md:flex-col md:items-center md:justify-center lg:p-12">
                    <div className="absolute top-0 left-0 h-1 w-full bg-brand-accent" />
                    <AppMark className="mb-6 size-20 bg-brand-primary-light" />
                    <h1 className="text-center text-2xl font-bold tracking-tight text-white">
                        {name}
                    </h1>
                </div>

                {/* Right panel — form content */}
                <div className="flex items-center justify-center bg-white p-6 md:p-8 lg:p-12">
                    <div className="w-full max-w-md">{children}</div>
                </div>
            </div>
        </div>
    );
};
