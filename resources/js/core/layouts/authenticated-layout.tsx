import { Head, usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import { Breadcrumbs } from '@/core/components/breadcrumbs';
import type { Crumb } from '@/core/components/breadcrumbs';
import { AppSidebar } from '@/core/components/sidebar/app-sidebar';
import { Separator } from '@/core/components/ui/separator';
import {
    SidebarInset,
    SidebarProvider,
    SidebarTrigger,
} from '@/core/components/ui/sidebar';
import { Toaster } from '@/core/components/ui/sonner';
import { TooltipProvider } from '@/core/components/ui/tooltip';
import { GuideButton } from '@/core/guide/guide-button';
import type { SharedProps } from '@/types';

type Props = {
    children: ReactNode;
    head: string;
    breadcrumbs?: Crumb[];
    headerAction?: ReactNode;
};

export const AuthenticatedLayout = ({
    children,
    head,
    breadcrumbs = [],
    headerAction,
}: Props) => {
    const { flash } = usePage<SharedProps>().props;

    // ⚠️ Keyed on `flash.id`, not on the message. Two identical messages in a
    // row — saving the same form twice — leave `status`
    // unchanged, so an effect watching the text alone fires once and then stays
    // silent for every repeat.
    useEffect(() => {
        if (flash?.status) {
            toast.success(flash.status);
        }
    }, [flash?.id, flash?.status]);

    return (
        <TooltipProvider delayDuration={200}>
            <SidebarProvider>
                <Head title={head} />
                <AppSidebar />

                <SidebarInset className="min-w-0">
                    <header className="flex h-16 shrink-0 items-center justify-between gap-4 border-b px-4">
                        <div className="flex min-w-0 items-center gap-2">
                            <SidebarTrigger />
                            <Separator
                                orientation="vertical"
                                className="mr-2 data-[orientation=vertical]:h-4"
                            />
                            <Breadcrumbs items={breadcrumbs} />
                        </div>
                        <div className="flex items-center gap-2">
                            {headerAction && (
                                <div data-tour="header-action">
                                    {headerAction}
                                </div>
                            )}
                            <GuideButton />
                        </div>
                    </header>

                    <main className="min-w-0 flex-1 overflow-auto p-4">
                        {children}
                    </main>
                </SidebarInset>

                <Toaster position="top-right" richColors />
            </SidebarProvider>
        </TooltipProvider>
    );
};
