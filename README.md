# App Template

Template standar untuk membangun sistem baru: **Laravel + Inertia + React**
dengan arsitektur **modular** (kode diorganisir per domain, bukan per role) dan
akses berbasis **permission** (bukan nama role).

Sudah termasuk fitur dasar yang hampir selalu dibutuhkan:

| Fitur | Isi |
| --- | --- |
| Login | Form login, wajib ganti password untuk akun baru, logout |
| Dashboard | Panel (widget) yang tampil sesuai permission, filter periode |
| Sidebar | Dibangun otomatis dari deklarasi tiap module |
| User management | CRUD user, assign role, password sementara, soft delete |
| Role management | Role builder dengan matrix permission per module |
| Settings | Pengaturan sistem (level & retensi log) yang bisa diubah tanpa deploy |
| Guide | Halaman panduan + tur interaktif (driver.js) per halaman |
| System log | Log operasional read-only, filter, detail, export |
| Export | Query builder (dataset → kondisi → kolom) ke `.xlsx`, dengan preview |

## Tech stack

| Layer | Teknologi |
| --- | --- |
| Backend | PHP 8.3+, Laravel 13, Inertia.js 3, Laravel Wayfinder |
| Auth & akses | spatie/laravel-permission, spatie/laravel-activitylog |
| Spreadsheet | PhpSpreadsheet |
| Frontend | React 19 + TypeScript, Vite, Tailwind CSS 4, Radix UI, TanStack Table, driver.js |
| Kualitas | Pest 4, Larastan (PHPStan level 7), Pint, ESLint, Prettier |
| Database | SQLite (default dev/CI), MySQL 8 (produksi) |

## Memulai

Prasyarat: PHP 8.3+ (ekstensi `gd`, `zip`, `pdo_sqlite`/`pdo_mysql`), Composer 2,
Node.js 22 + npm.

```bash
composer setup            # install, .env, APP_KEY, migrasi, npm install + build
php artisan db:seed       # role super-admin + akun admin pertama
composer dev              # server Laravel + queue + Vite
```

Akun admin pertama diambil dari `.env` (`SEED_ADMIN_NAME`, `SEED_ADMIN_EMAIL`,
`SEED_ADMIN_PASSWORD`). Bila password dikosongkan, seeder membuat password acak
dan **menampilkannya sekali** di terminal. Akun itu wajib menggantinya saat login
pertama.

Setelah menyalin template jadi proyek baru: ganti `name` di `composer.json` dan
`package.json`, `APP_NAME` di `.env`, warna brand di `resources/css/app.css`
(token `--color-brand-*` dan variabel oklch di bawahnya), dan logo di
`resources/js/core/components/app-mark.tsx` + `public/favicon.svg`.

## Struktur

```
app/
  Core/                  # kerangka: tidak berisi logika bisnis
    Module/              #   Module base, registry, auto-discovery
    Permission/          #   sinkronisasi permission, Role
    Dashboard/           #   DashboardWidget, WidgetRegistry, filter
    Activity/            #   pencatatan perubahan data (activity log)
    Database/            #   trait: sorting, deleted_marker
    Http/                #   middleware (Inertia, akses modul, ganti password)
    Console/             #   make:module, module:list, module:sync-permissions
  Modules/               # satu folder per domain
    <Nama>/
      Module.php         #   key, nama, grup, urutan, ikon, navigasi, abilities
      Routes/web.php     #   dimuat otomatis (web + auth)
      Routes/guest.php   #   opsional, tanpa auth
      Http/              #   Controllers, Requests, Resources
      Services/          #   logika bisnis
      Dashboard/*Widget.php      # widget dashboard milik module ini
      Database/Migrations/       # dimuat otomatis
    Auth  Dashboard  User  Role  Settings  Guide  Log  Export
resources/js/
  core/                  # komponen, layout, hook, guide yang dipakai semua module
  modules/<nama>/pages/  # halaman Inertia: `Inertia::render('<nama>/index')`
  modules/<nama>/{components,hooks,types}/
tests/Feature/{Core,Modules}/
```

### Prinsip

- **Akses lewat permission, tidak pernah lewat nama role.** Route memakai
  `can:<modul>.<ability>`, kode memakai `can()`. `NoRoleChecksTest` menggagalkan
  build bila ada `hasRole()` / middleware `role:`. Hasilnya: role baru yang dibuat
  admin lewat UI langsung bekerja tanpa deploy.
- **Permission baru butuh deploy**, karena dideklarasikan di kode. Jalankan
  `php artisan module:sync-permissions` (dijalankan juga oleh seeder).
- **Satu sumber kebenaran.** Sidebar, permission, widget, dan dataset export
  ditemukan otomatis dari folder module — tidak ada daftar terpusat yang bisa
  terlupa diisi.
- Role `super-admin` memegang semua permission, tidak bisa diubah/dihapus.

## Menambah fitur

### Module baru

```bash
php artisan make:module Product      # kerangka backend + folder frontend
php artisan module:list              # cek hasilnya
php artisan module:sync-permissions  # daftarkan permission-nya
```

Lalu isi `Module.php` (`abilities()`, `navigation()`, `icon()`), buat route
dengan `can:product.view`, dan halamannya di
`resources/js/modules/product/pages/index.tsx`. Ikon baru didaftarkan di `ICONS`
pada `resources/js/core/hooks/use-navigation.ts` (nama ikon yang tidak dikenal
tetap tampil dengan ikon netral). Tambahkan juga panduannya di
`core/guide/tours/pages.ts`, `tasks.ts`, dan `core/guide/constants.ts`.

### Widget dashboard

Buat `app/Modules/<Nama>/Dashboard/<X>Widget.php` yang meng-extend
`DashboardWidget` — otomatis ditemukan. Tentukan `permission()`, `component()`
(`stat`, `kpi-grid`, `bar-chart`, `donut`, `funnel`, `table`, `list`,
`ranked-bars`, `breakdown`, `stacked-bar`), dan `build()` yang mengembalikan
payload komponen itu (bentuknya ada di `resources/js/modules/dashboard/types`).
Contoh: `app/Modules/User/Dashboard/*`. Widget yang tidak boleh dilihat user
**tidak dikirim sama sekali** (bukan dikirim sebagai nol).

### Dataset export

Salin `app/Modules/Export/Dataset/Sources/Users.php`: isi `key`, `label`, `group`,
`permissions`, `query` (batasi ke baris yang boleh dilihat), `fields` (tipe field
menentukan operator filter), dan `with` (eager load). Dataset ditemukan otomatis
dan hanya muncul untuk user yang memegang permission-nya.

### Pengaturan sistem

Tambahkan case di `SettingKey`, validasi & simpan di `GeneralSettingsController`,
dan field di `resources/js/modules/settings/pages/general/index.tsx`. Baca nilainya
lewat `SystemSettings` (bernilai default dari config bila belum disimpan).

## Perintah

```bash
composer test           # Pint + PHPStan + Pest
composer ci:check       # ESLint + Prettier + tsc + semua di atas
php artisan test        # Pest saja
npm run build           # build produksi
npm run lint            # ESLint --fix
npm run format          # Prettier --write
```

CI (`.github/workflows/ci.yml`) menjalankan `composer ci:check` di SQLite dan
menguji migrate / rollback / migrate ulang di MySQL 8.

## Catatan

- Unique `email` pada user memakai kolom `deleted_marker` (trait
  `KeepsDeletedMarker`) supaya email milik akun yang sudah di-soft-delete bisa
  dipakai lagi.
- `Date::use(CarbonImmutable)` aktif global: `addDay()` dkk **mengembalikan**
  instance baru — selalu tampung hasilnya.
- Halaman Inertia diresolusi `modul/halaman` → `resources/js/modules/<modul>/pages/<halaman>.tsx`
  (lihat `App\Core\Inertia\ModulePageFinder`).
