<?php

declare(strict_types=1);

namespace App\Modules\Catalog;

use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\CollectionType;
use App\Modules\Catalog\Models\Location;
use App\Modules\Catalog\Models\MasterRecord;
use App\Modules\Catalog\Models\MaterialType;
use App\Modules\Catalog\Models\Publisher;
use App\Modules\Catalog\Models\Subject;

/**
 * The master lists, keyed by the segment each has in the URL.
 *
 * They are identical in shape (a unique name), so one screen and one controller
 * serve all of them. A list that grows a second column should move out.
 */
enum MasterType: string
{
    case Authors = 'authors';
    case Publishers = 'publishers';
    case Subjects = 'subjects';
    case CollectionTypes = 'collection-types';
    case Locations = 'locations';
    case MaterialTypes = 'material-types';

    public function label(): string
    {
        return match ($this) {
            self::Authors => 'Penulis',
            self::Publishers => 'Penerbit',
            self::Subjects => 'Subjek',
            self::CollectionTypes => 'Tipe Koleksi',
            self::Locations => 'Lokasi',
            self::MaterialTypes => 'Jenis Bahan',
        };
    }

    /**
     * @return class-string<MasterRecord>
     */
    public function model(): string
    {
        return match ($this) {
            self::Authors => Author::class,
            self::Publishers => Publisher::class,
            self::Subjects => Subject::class,
            self::CollectionTypes => CollectionType::class,
            self::Locations => Location::class,
            self::MaterialTypes => MaterialType::class,
        };
    }

    /** The table the list lives in, for the uniqueness rule. */
    public function table(): string
    {
        $model = $this->model();

        return (new $model)->getTable();
    }
}
