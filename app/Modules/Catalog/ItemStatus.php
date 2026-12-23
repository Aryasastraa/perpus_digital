<?php

declare(strict_types=1);

namespace App\Modules\Catalog;

/**
 * The condition of a copy.
 *
 * ⚠️ "On loan" is deliberately not here. That is a fact about a loan record, and
 * storing it twice is how a returned book stays unavailable forever.
 */
enum ItemStatus: string
{
    case Available = 'available';
    case ReferenceOnly = 'reference_only';
    case Repair = 'repair';
    case Damaged = 'damaged';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::ReferenceOnly => 'Baca di tempat',
            self::Repair => 'Diperbaiki',
            self::Damaged => 'Rusak',
            self::Lost => 'Hilang',
        };
    }

    public function loanable(): bool
    {
        return $this === self::Available;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status): array => ['value' => $status->value, 'label' => $status->label()],
            self::cases(),
        );
    }
}
