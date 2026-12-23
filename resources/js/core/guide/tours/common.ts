import type { GuideStep, PageGuide } from '../types';

export const GUIDE_BUTTON_STEP: GuideStep = {
    element: '[data-tour="guide-button"]',
    title: 'Panduan selalu di sini',
    description:
        'Klik ikon ini kapan saja untuk dipandu menjelajahi halaman yang sedang dibuka. Penjelasan semua fitur ada di menu Guide.',
};

/**
 * Steps every listing shares; each is dropped when its element is absent, so a
 * page without a table — the dashboard — tours only its own elements, or when
 * the page's own steps already explain that element.
 */
export function pageSteps(guide: PageGuide): GuideStep[] {
    const own = new Set(guide.steps.map((step) => step.element));

    const common: GuideStep[] = [
        {
            element: '[data-tour="header-action"]',
            title: 'Tombol utama',
            description: guide.action ?? 'Aksi utama halaman ini ada di sini.',
        },
        {
            element: '[data-tour="table-filters"]',
            title: 'Filter',
            description:
                'Persempit daftar dengan filter-filter ini. "Show" mengatur berapa baris yang tampil per halaman.',
        },
        {
            element: '[data-tour="table-search"]',
            title: 'Pencarian',
            description:
                'Ketik kata kunci untuk mencari. Daftar diperbarui otomatis tanpa perlu menekan Enter.',
        },
        {
            element: '[data-tour="table"]',
            title: 'Daftar data',
            description:
                'Klik judul kolom yang bertanda panah untuk mengurutkan. Tombol di kolom Actions untuk melihat detail, mengubah, atau menghapus.',
        },
        {
            element: '[data-tour="table-pagination"]',
            title: 'Pindah halaman',
            description:
                'Jumlah total data ada di kiri, dan tombol untuk berpindah halaman ada di kanan.',
        },
    ];

    return [...guide.steps, ...common.filter((step) => !own.has(step.element))];
}
