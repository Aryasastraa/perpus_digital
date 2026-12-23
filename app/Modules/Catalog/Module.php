<?php

declare(strict_types=1);

namespace App\Modules\Catalog;

use App\Core\Module\Module as BaseModule;

/**
 * The library's holdings: titles, their physical copies, and the lists a title
 * is described with (authors, publishers, subjects and so on).
 */
final class Module extends BaseModule
{
    public function key(): string
    {
        return 'catalog';
    }

    public function name(): string
    {
        return 'Katalog';
    }

    public function description(): string
    {
        return 'Judul koleksi, eksemplar, dan data master.';
    }

    public function group(): string
    {
        return 'Perpustakaan';
    }

    public function order(): int
    {
        return 1;
    }

    public function navigation(): string
    {
        return '/catalog';
    }

    public function icon(): string
    {
        return 'Library';
    }

    public function abilities(): array
    {
        return [
            'view' => 'Melihat katalog',
            'create' => 'Menambah judul',
            'update' => 'Mengubah judul dan eksemplar',
            'delete' => 'Menghapus judul',
            'master' => 'Mengelola data master (penulis, subjek, lokasi, dan lainnya)',
        ];
    }
}
