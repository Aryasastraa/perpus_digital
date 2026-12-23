import type { NavGroup } from '@/core/hooks/use-navigation';
import { GROUP_TITLES } from '../constants';
import type { GuideStep } from '../types';
import { GUIDE_BUTTON_STEP } from './common';
import { PAGE_GUIDES } from './pages';

const summaryOf = (key: string) =>
    PAGE_GUIDES.find((guide) => guide.key === key)?.summary;

/**
 * The first-login tour, built from the sidebar the user actually has — so it
 * never introduces a menu their role cannot open.
 */
export function welcomeSteps(groups: NavGroup[], name?: string): GuideStep[] {
    return [
        {
            title: name ? `Selamat datang, ${name}!` : 'Selamat datang!',
            description:
                'Tur singkat ini memperkenalkan menu-menu yang bisa Anda akses.',
        },
        {
            element: '[data-tour="sidebar-menu"]',
            title: 'Menu utama',
            description:
                'Semua fitur ada di sidebar ini, dikelompokkan sesuai tahap kerjanya. Menu yang tampil mengikuti role Anda.',
        },
        ...groups.map((group) => ({
            element: `[data-tour="nav-group-${group.group}"]`,
            title: GROUP_TITLES[group.group] ?? group.group,
            description: `<ul>${group.items
                .map(
                    (item) =>
                        `<li><b>${item.title}</b>${summaryOf(item.key) ? ` — ${summaryOf(item.key)}` : ''}</li>`,
                )
                .join('')}</ul>`,
        })),
        {
            element: '[data-tour="sidebar-user"]',
            title: 'Akun Anda',
            description: 'Klik nama Anda di sini untuk keluar (Sign out).',
        },
        GUIDE_BUTTON_STEP,
    ];
}
