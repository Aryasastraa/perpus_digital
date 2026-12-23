import type { GuideTask } from '../types';

/**
 * Step-by-step instructions per feature, keyed by the guide's `key`.
 *
 * Each task names the permission behind the button it describes, and the guide
 * page shows only the tasks the reader holds — someone with `user.view` alone is
 * never told how to delete an account they have no button for.
 */
export const TASKS: Record<string, GuideTask[]> = {
    dashboard: [
        {
            title: 'Membaca dan memfilter dashboard',
            steps: [
                'Klik "Dashboard" di sidebar.',
                'Gunakan filter Period di atas untuk mempersempit semua panel sekaligus.',
                'Klik "Reset" untuk mengembalikan filter.',
            ],
        },
    ],
    export: [
        {
            title: 'Export data ke spreadsheet',
            permission: 'export.run',
            steps: [
                'Klik "Export" di sidebar.',
                'Pilih dataset di "Choose a dataset".',
                'Tambahkan syarat bila perlu lewat "+ Add condition".',
                'Centang kolom yang ingin diekspor di "Columns to export".',
                'Klik "Run preview" untuk memeriksa hasilnya, lalu "Download .xlsx".',
            ],
        },
    ],
    user: [
        {
            title: 'Membuat akun',
            permission: 'user.create',
            steps: [
                'Klik "User" di sidebar, lalu "Add User".',
                'Isi Full Name dan Email.',
                'Isi Password, atau kosongkan agar sistem membuatkannya.',
                'Pilih Roles, lalu simpan.',
                'Bila password dibuat sistem, salin dari dialog "Account created". Password hanya tampil sekali.',
                'Berikan email dan password ke pengguna. Mereka wajib menggantinya saat pertama login.',
            ],
        },
        {
            title: 'Mengubah akun atau mereset password',
            permission: 'user.update',
            steps: [
                'Klik ikon pensil di baris user.',
                'Ubah data. Untuk mereset password, isi password baru.',
                'Simpan.',
            ],
        },
        {
            title: 'Mengatur role user',
            permission: 'user.assign-role',
            steps: [
                'Buka form edit user.',
                'Centang role di bagian "Roles". Anda hanya bisa memberi role yang izinnya juga Anda miliki.',
                'Simpan.',
            ],
        },
        {
            title: 'Menonaktifkan akun',
            permission: 'user.delete',
            steps: ['Klik ikon tempat sampah di baris user, lalu konfirmasi.'],
        },
    ],
    role: [
        {
            title: 'Membuat role',
            permission: 'role.create',
            steps: [
                'Klik "Role" di sidebar, lalu "New role".',
                'Isi Name dan Description.',
                'Di "Permissions", centang yang boleh dilakukan pemegang role ini. Izin dikelompokkan sesuai menu sidebar.',
                'Simpan.',
            ],
        },
        {
            title: 'Mengubah role',
            permission: 'role.update',
            steps: [
                'Klik ikon pensil di baris role, ubah centangan izinnya, lalu simpan. Role bawaan sistem tidak bisa diubah.',
                'Perubahan berlaku untuk semua user yang memegang role ini.',
            ],
        },
        {
            title: 'Menghapus role',
            permission: 'role.delete',
            steps: ['Klik ikon tempat sampah di baris role, lalu konfirmasi.'],
        },
    ],
    settings: [
        {
            title: 'Mengatur System Log',
            permission: 'settings.update',
            steps: [
                'Klik "Settings" di sidebar, lalu kartu "General".',
                'Pilih level log terendah yang disimpan, dan berapa hari catatan disimpan.',
                'Simpan.',
            ],
        },
    ],
    log: [
        {
            title: 'Menelusuri log',
            permission: 'log.view',
            steps: [
                'Klik "System Log" di sidebar.',
                'Filter dengan Level, Event, atau Module, atau ketik di kolom pencarian.',
                'Klik "Details" untuk melihat siapa, kapan, dan data apa yang berubah.',
            ],
        },
    ],
};
