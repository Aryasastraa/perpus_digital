/** Sidebar group names as the guide says them. */
export const GROUP_TITLES: Record<string, string> = {
    General: 'Umum',
    System: 'Sistem',
};

/**
 * The guide page's table of contents: sidebar groups and the module keys under
 * each. A key is listed only when its guide exists in `tours/pages.ts` and the
 * reader can open that module.
 */
export const GUIDE_SECTIONS: { group: string; keys: string[] }[] = [
    { group: 'General', keys: ['dashboard', 'export'] },
    { group: 'System', keys: ['user', 'role', 'settings', 'log'] },
];
