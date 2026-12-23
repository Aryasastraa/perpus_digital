import type { PageGuide } from '../types';

/**
 * One entry per sidebar module, keyed by the module's `key`. The first guide
 * whose `match` fits the URL wins; without `match`, a guide owns its `url` and
 * everything under it. Elements are `[data-tour="…"]` hooks placed on the page.
 *
 * To document a new module: add an entry here, its tasks in `tasks.ts`, and its
 * key to `GUIDE_SECTIONS` in `../constants.ts`.
 */
export const PAGE_GUIDES: PageGuide[] = [
    {
        key: 'dashboard',
        title: 'Dashboard',
        url: '/dashboard',
        summary: 'Ringkasan angka penting sistem, sesuai akses Anda.',
        steps: [
            {
                element: '[data-tour="dashboard-header"]',
                title: 'Dashboard',
                description:
                    'Halaman pertama setelah login. Isinya panel-panel ringkasan yang ditampilkan sesuai hak akses Anda.',
            },
            {
                element: '[data-tour="dashboard-filters"]',
                title: 'Filter dashboard',
                description:
                    'Period mempersempit semua panel sekaligus dan langsung berlaku. Reset muncul bila ada filter yang aktif.',
            },
            {
                element: '[data-tour="dashboard-section-General"]',
                title: 'Umum',
                description: 'Panel ringkasan umum.',
            },
            {
                element: '[data-tour="dashboard-section-System"]',
                title: 'Sistem',
                description: 'Panel ringkasan administrasi sistem.',
            },
            {
                element: '[data-tour="dashboard-section"]',
                title: 'Panel sesuai hak akses',
                description:
                    'Angka di ujung kanan judul kelompok adalah jumlah panelnya. Panel yang tampil mengikuti role Anda — bila ada yang Anda butuhkan tetapi tidak muncul, minta admin menambahkan aksesnya di menu Role.',
            },
            {
                element: '[data-tour="dashboard-empty"]',
                title: 'Belum ada panel',
                description:
                    'Role Anda belum memberi akses ke panel mana pun. Minta admin menambahkan aksesnya di menu Role.',
            },
        ],
    },
    {
        key: 'export',
        title: 'Export',
        url: '/export',
        summary: 'Tarik data apa pun ke spreadsheet.',
        steps: [
            {
                element: '[data-tour="export-dataset"]',
                title: 'Pilih dataset',
                description:
                    'Export disusun seperti satu kalimat: ambil data DARI dataset yang dipilih di sini. Dataset yang tersedia mengikuti akses Anda pada modul pemilik datanya.',
            },
            {
                element: '[data-tour="export-conditions"]',
                title: 'Saring datanya',
                description:
                    'Klik "+ Add condition" untuk menambah syarat. Setiap syarat mempersempit hasil (AND). Tanpa syarat, semua baris yang bisa Anda lihat ikut diekspor.',
            },
            {
                element: '[data-tour="export-picker"]',
                title: 'Pilih kolomnya',
                description:
                    'Centang kolom yang ingin diambil. Ada "Select all" dan "Clear" untuk memilih atau mengosongkan sekaligus.',
            },
            {
                element: '[data-tour="export-empty"]',
                title: 'Belum ada yang bisa diekspor',
                description:
                    'Dataset mengikuti hak akses Anda pada modul pemilik datanya. Minta admin menambahkan aksesnya di menu Role.',
            },
        ],
        action: 'Klik "Run preview" untuk melihat contoh hasil dan jumlah barisnya sebelum mengunduh. Lalu klik "Download .xlsx".',
    },
    {
        key: 'user',
        title: 'User',
        url: '/users',
        summary: 'Akun yang bisa login ke sistem, dan role masing-masing.',
        steps: [
            {
                element: '[data-tour="col-name"]',
                title: 'Full Name',
                description:
                    'Akun yang bisa login ke sistem. Klik nama untuk melihat detail akunnya.',
            },
            {
                element: '[data-tour="col-email"]',
                title: 'Email',
                description: 'Email yang dipakai untuk login.',
            },
            {
                element: '[data-tour="col-roles"]',
                title: 'Role',
                description:
                    'Role menentukan menu dan aksi yang bisa dipakai akun ini. Role diatur di menu Role.',
            },
            {
                element: '[data-tour="col-last_login_at"]',
                title: 'Last Signed In',
                description:
                    'Terakhir kali akun ini login. "Never" berarti belum pernah.',
            },
            {
                element: '[data-tour="col-actions"]',
                title: 'Aksi',
                description:
                    '<ul><li><b>Pensil (Edit)</b> — ubah nama, email, password, atau role.</li><li><b>Tempat sampah (Delete)</b> — nonaktifkan akun setelah konfirmasi. Semua data yang pernah dibuatnya tetap ada.</li></ul>',
            },
        ],
        action: 'Klik "Add User" untuk membuat akun baru.',
        screens: [
            {
                match: /^\/users\/(create|\d+\/edit)$/,
                steps: [
                    {
                        element: '[data-tour="field-name"]',
                        title: 'Full Name',
                        description: 'Nama pemilik akun.',
                    },
                    {
                        element: '[data-tour="field-email"]',
                        title: 'Email',
                        description: 'Dipakai untuk login.',
                    },
                    {
                        element: '[data-tour="field-password"]',
                        title: 'Password',
                        description:
                            'Saat membuat akun, kosongkan agar sistem membuatkan password — ditampilkan sekali setelah disimpan. Akun wajib menggantinya saat login pertama. Saat mengubah, kosongkan untuk mempertahankan password lama.',
                    },
                    {
                        element: '[data-tour="card-Roles"]',
                        title: 'Roles',
                        description:
                            'Pilih role akun ini. Anda hanya bisa memberikan role yang hak aksesnya juga Anda miliki.',
                    },
                    {
                        element: 'form button[type="submit"]',
                        title: 'Simpan',
                        description: 'Klik untuk menyimpan akun.',
                    },
                ],
            },
            {
                match: /^\/users\/\d+$/,
                steps: [
                    {
                        element: '[data-tour="user-profile"]',
                        title: 'Detail akun',
                        description:
                            'Email, role, kapan terakhir login, dan apakah akun masih harus mengganti password.',
                    },
                    {
                        element: '[data-tour="header-action"]',
                        title: 'Edit',
                        description: 'Klik untuk mengubah akun ini.',
                    },
                ],
            },
        ],
    },
    {
        key: 'role',
        title: 'Role',
        url: '/roles',
        summary: 'Kumpulan hak akses yang diberikan ke akun.',
        steps: [
            {
                element: '[data-tour="col-name"]',
                title: 'Name',
                description:
                    'Role adalah kumpulan hak akses. Role bertanda <b>system</b> didefinisikan oleh sistem dan tidak bisa diubah atau dihapus.',
            },
            {
                element: '[data-tour="col-description"]',
                title: 'Description',
                description: 'Penjelasan singkat untuk siapa role ini.',
            },
            {
                element: '[data-tour="col-permissions"]',
                title: 'Permissions',
                description: 'Jumlah hak akses dalam role ini.',
            },
            {
                element: '[data-tour="col-users"]',
                title: 'Users',
                description: 'Jumlah akun yang memegang role ini.',
            },
            {
                element: '[data-tour="col-actions"]',
                title: 'Aksi',
                description:
                    '<ul><li><b>Pensil (Edit)</b> — ubah nama, deskripsi, dan hak aksesnya.</li><li><b>Tempat sampah (Delete)</b> — hapus role setelah konfirmasi. Pemegangnya langsung kehilangan akses dari role ini.</li></ul>',
            },
        ],
        action: 'Klik "New role" untuk membuat role baru.',
        screens: [
            {
                match: /^\/roles\/(create|\d+\/edit)$/,
                steps: [
                    {
                        element: '[data-tour="field-name"]',
                        title: 'Name',
                        description:
                            'Nama role, huruf kecil dan dipisah tanda hubung, misalnya "content-editor".',
                    },
                    {
                        element: '[data-tour="field-description"]',
                        title: 'Description',
                        description: 'Penjelasan singkat untuk siapa role ini.',
                    },
                    {
                        element: '[data-tour="card-Permissions"]',
                        title: 'Permissions',
                        description:
                            'Hak akses dikelompokkan per modul. Centang yang boleh dilakukan pemegang role ini, atau klik "Select all" / "Clear all" untuk satu modul sekaligus.',
                    },
                    {
                        element: 'form button[type="submit"]',
                        title: 'Simpan',
                        description: 'Klik untuk menyimpan role.',
                    },
                ],
            },
        ],
    },
    {
        key: 'settings',
        title: 'Settings',
        url: '/settings',
        summary: 'Pengaturan umum sistem.',
        match: /^\/settings(\/|$)/,
        steps: [
            {
                element: '[data-tour="settings-general"]',
                title: 'General',
                description:
                    'Level terendah yang disimpan System Log dan berapa hari catatan disimpan. Perubahan berlaku untuk seluruh sistem.',
            },
        ],
    },
    {
        key: 'log',
        title: 'System Log',
        url: '/system-logs',
        summary: 'Catatan sistem: error, login, dan perubahan data.',
        steps: [
            {
                element: '[data-tour="col-created_at"]',
                title: 'When',
                description:
                    'Jejak apa yang terjadi di sistem: siapa login, siapa mengubah data apa, dan error yang terjadi — berguna untuk menelusuri masalah.',
            },
            {
                element: '[data-tour="col-level"]',
                title: 'Level',
                description:
                    'Tingkat kepentingan catatan, dari informasi biasa hingga error. Tingkat terendah yang disimpan diatur di Settings → General.',
            },
            {
                element: '[data-tour="col-message"]',
                title: 'Message',
                description: 'Apa yang terjadi.',
            },
            {
                element: '[data-tour="col-module"]',
                title: 'Module',
                description: 'Bagian sistem tempat kejadian.',
            },
            {
                element: '[data-tour="col-user"]',
                title: 'User',
                description: 'Akun yang melakukannya.',
            },
            {
                element: '[data-tour="col-actions"]',
                title: 'Detail',
                description: 'Klik "Details" untuk membuka catatan lengkapnya.',
            },
            {
                element: '[data-tour="table-filters"]',
                title: 'Filter',
                description:
                    'Saring berdasarkan level, jenis kejadian, atau modul.',
            },
        ],
    },
    {
        key: 'guide',
        title: 'Guide',
        url: '/guide',
        summary:
            'Panduan penggunaan: cara login, penjelasan tiap fitur, dan tur interaktif.',
        steps: [
            {
                element: '[data-tour="guide-nav"]',
                title: 'Daftar topik',
                description:
                    'Semua panduan dikelompokkan seperti menu di sidebar, hanya untuk fitur yang bisa Anda akses. Klik sebuah topik untuk membukanya.',
            },
            {
                element: '[data-tour="guide-content"]',
                title: 'Isi panduan',
                description:
                    'Penjelasan fitur dan langkah-langkah mengerjakan tugas di dalamnya, sesuai hak akses Anda.',
            },
            {
                element: '[data-tour="guide-start-tour"]',
                title: 'Mulai tur',
                description:
                    'Buka halaman fitur ini dan langsung dipandu menjelajahinya.',
            },
        ],
    },
];

export function guideFor(path: string): PageGuide | undefined {
    return PAGE_GUIDES.find((guide) =>
        guide.match
            ? guide.match.test(path)
            : path === guide.url || path.startsWith(`${guide.url}/`),
    );
}
