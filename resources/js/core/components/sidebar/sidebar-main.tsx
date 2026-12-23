import { Link, usePage } from '@inertiajs/react';
import {
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/core/components/ui/sidebar';
import type { NavItem } from '@/core/hooks/use-navigation';

type Props = {
    label: string;
    items: NavItem[];
};

/**
 * Whether `url` is the page being shown, or an ancestor of it.
 *
 * ⚠️ The query string is cut off first. `usePage().url` carries it, so
 * filtering a listing turned `/users` into `/users?status=active` and the
 * item stopped matching itself — the highlight vanished the moment anyone used
 * a filter, on every screen that has one.
 */
const isActive = (url: string, current: string): boolean => {
    const strip = (value: string) =>
        value
            .split('?')[0]
            .split('#')[0]
            .replace(/^\/|\/$/g, '');
    const item = strip(url);
    const here = strip(current);

    return here === item || here.startsWith(`${item}/`);
};

export const SidebarMain = ({ label, items }: Props) => {
    const { url } = usePage();

    return (
        <SidebarGroup data-tour={`nav-group-${label}`}>
            <SidebarGroupLabel className="font-medium">
                {label}
            </SidebarGroupLabel>
            <SidebarGroupContent>
                <SidebarMenu className="space-y-1">
                    {items.map((item) => {
                        const active = isActive(item.url, url);

                        return (
                            <SidebarMenuItem key={item.key}>
                                <SidebarMenuButton
                                    asChild
                                    isActive={active}
                                    tooltip={item.title}
                                    /*
                                     * ⚠️ The active colour is set here rather
                                     * than on `--sidebar-accent`, which the
                                     * base component uses for *hover* as well —
                                     * recolouring the token would have every
                                     * item turn navy under the cursor, and the
                                     * page you are on would stop standing out
                                     * from the one you are pointing at.
                                     */
                                    className="data-[active=true]:bg-brand-secondary data-[active=true]:text-white data-[active=true]:hover:bg-brand-secondary data-[active=true]:hover:text-white"
                                    // Clicking the page you are already on
                                    // costs a round trip and gains nothing.
                                    onClick={(e) => {
                                        if (active) {
                                            e.preventDefault();
                                        }
                                    }}
                                >
                                    <Link
                                        href={item.url}
                                        className="flex items-center gap-3"
                                    >
                                        <item.icon className="h-4 w-4" />
                                        <span className="font-medium">
                                            {item.title}
                                        </span>
                                    </Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        );
                    })}
                </SidebarMenu>
            </SidebarGroupContent>
        </SidebarGroup>
    );
};
