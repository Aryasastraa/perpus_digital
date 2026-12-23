import type { GuideTask } from '@/core/guide/types';

/** Signing in and out — the part every reader needs before any feature. */
export const ACCOUNT_TOPICS: GuideTask[] = [
    {
        title: 'Login',
        steps: [
            'Buka halaman login aplikasi di browser.',
            'Masukkan Email dan Password dari Super Admin, lalu klik Login.',
            'Anda masuk ke Dashboard. Saat pertama kali masuk, tur pengenalan akan muncul otomatis.',
        ],
    },
    {
        title: 'Ganti Password (akun baru)',
        steps: [
            'Current password: isi dengan password dari Super Admin.',
            'New password: minimal 12 karakter, berisi huruf besar, huruf kecil, angka, dan simbol.',
            'Confirm new password: ketik ulang password baru.',
            'Klik Change Password.',
        ],
        note: 'Akun baru wajib mengganti password sebelum bisa memakai aplikasi.',
    },
    {
        title: 'Logout',
        steps: [
            'Klik nama Anda di pojok kiri bawah sidebar.',
            'Klik Sign out.',
        ],
    },
];
