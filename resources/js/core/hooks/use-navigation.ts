import {
    BookOpen,
    Boxes,
    ChartNoAxesColumn,
    Clock,
    FileSpreadsheet,
    LayoutDashboard,
    KeyRound,
    Library,
    ScrollText,
    Settings,
    ShieldCheck,
    TriangleAlert,
    UserCheck,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useMemo } from 'react';
import { useAccess } from './use-access';

export type NavItem = {
    key: string;
    title: string;
    url: string;
    icon: LucideIcon;
    group: string;
};

export type NavGroup = {
    group: string;
    items: NavItem[];
};

/**
 * Only the icons live here. The entries themselves — key, title, url, group,
 * order — come from the server, because each module declares its own
 * (`Module::navigation()`).
 *
 * A name that is not in this map still renders, with a neutral icon, so a
 * missing icon can never hide a whole module. To use a new icon, import it from
 * lucide-react and add it below; the server refers to it by name
 * (`Module::icon()`, a widget's `icon()`, a KPI tile's `icon`).
 *
 * Exported so dashboard widgets resolve their icons from this map rather than
 * keeping a second one that would drift.
 */
export const ICONS: Record<string, LucideIcon> = {
    Boxes,
    ChartNoAxesColumn,
    Clock,
    FileSpreadsheet,
    KeyRound,
    LayoutDashboard,
    Library,
    ScrollText,
    Settings,
    ShieldCheck,
    TriangleAlert,
    UserCheck,
    Users,
};

export const DASHBOARD: NavItem = {
    key: 'dashboard',
    title: 'Dashboard',
    url: '/dashboard',
    icon: LayoutDashboard,
    group: 'General',
};

/**
 * Appended by this hook for the same reason as Dashboard: the guide is open to
 * everyone signed in, so it has no permission for the server to list it by.
 */
export const GUIDE: NavItem = {
    key: 'guide',
    title: 'Guide',
    url: '/guide',
    icon: BookOpen,
    group: 'System',
};

/**
 * Display order of sidebar groups. A group not listed here is appended after
 * these rather than dropped, so a module can introduce a new group
 * (`Module::$group`) without touching this file.
 */
const GROUP_ORDER = ['General', 'Perpustakaan', 'System'];

export function useNavigation(): NavGroup[] {
    const { navigation } = useAccess();

    return useMemo(() => {
        const items: NavItem[] = [
            // Dashboard is the one entry the server does not send — its route
            // is permission-free, so it belongs to no module — but it still
            // belongs in a group, and grouping is this hook's job.
            DASHBOARD,
            ...navigation.map((entry) => ({
                key: entry.key,
                title: entry.title,
                url: entry.url,
                icon: ICONS[entry.icon] ?? Boxes,
                group: entry.group,
            })),
            GUIDE,
        ];

        const groups = [
            ...GROUP_ORDER,
            ...items
                .map((item) => item.group)
                .filter((group) => !GROUP_ORDER.includes(group)),
        ];

        return [...new Set(groups)]
            .map((group) => ({
                group,
                items: items.filter((item) => item.group === group),
            }))
            .filter((section) => section.items.length > 0);
    }, [navigation]);
}
