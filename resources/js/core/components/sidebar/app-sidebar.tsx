import { Link, usePage } from '@inertiajs/react';
import { AppMark } from '@/core/components/app-mark';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/core/components/ui/sidebar';
import { DASHBOARD, useNavigation } from '@/core/hooks/use-navigation';
import type { SharedProps } from '@/types';
import { SidebarMain } from './sidebar-main';
import { SidebarUser } from './sidebar-user';

export const AppSidebar = () => {
    const { auth, name } = usePage<SharedProps>().props;
    const groups = useNavigation();

    return (
        <Sidebar collapsible="icon">
            <SidebarHeader className="h-16 justify-center">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton asChild size="lg">
                            <Link href={DASHBOARD.url}>
                                <AppMark />
                                <div className="grid flex-1 text-left leading-tight">
                                    <span className="truncate text-sm font-semibold text-brand-primary">
                                        {name}
                                    </span>
                                </div>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent data-tour="sidebar-menu">
                {groups.map((group) => (
                    <SidebarMain
                        key={group.group}
                        label={group.group}
                        items={group.items}
                    />
                ))}
            </SidebarContent>

            <SidebarFooter data-tour="sidebar-user">
                {auth.user && <SidebarUser user={auth.user} />}
            </SidebarFooter>
        </Sidebar>
    );
};
