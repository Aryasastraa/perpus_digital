<?php

declare(strict_types=1);

namespace App\Modules\Export\Services;

use App\Modules\Export\Dataset\Field;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Rows plus columns to an `.xlsx`.
 *
 * ⚠️ Written once, for every dataset. Header styling, the wrap-text rule and the
 * auto-size loop live here so every sheet looks alike.
 */
final class SpreadsheetWriter
{
    private const HEADER_FILL = 'FFE2E8F0';

    /** Width given to columns that hold several lines; auto-size would follow the longest. */
    private const MULTILINE_WIDTH = 40;

    /**
     * @param  list<Field>  $columns
     * @param  Collection<int, Model>|iterable<Model>  $rows
     */
    public function write(array $columns, iterable $rows, string $sheetTitle = 'Export'): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($this->safeTitle($sheetTitle));

        foreach ($columns as $index => $field) {
            $cell = Coordinate::stringFromColumnIndex($index + 1).'1';
            $sheet->setCellValue($cell, $field->label);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $sheet->getStyle($cell)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB(self::HEADER_FILL);
        }

        $rowNumber = 1;

        foreach ($rows as $record) {
            $rowNumber++;

            foreach ($columns as $index => $field) {
                $cell = Coordinate::stringFromColumnIndex($index + 1).$rowNumber;

                // ⚠️ Written as text, always. Identifiers with leading
                // zeroes and long ID numbers are both mangled by Excel's own
                // guess at what a value means.
                $sheet->setCellValueExplicit($cell, $this->stringify($field->value($record)), DataType::TYPE_STRING);

                if ($field->multiline) {
                    $sheet->getStyle($cell)->getAlignment()
                        ->setWrapText(true)
                        ->setVertical(Alignment::VERTICAL_TOP);
                }
            }
        }

        foreach ($columns as $index => $field) {
            $letter = Coordinate::stringFromColumnIndex($index + 1);

            if ($field->multiline) {
                $sheet->getColumnDimension($letter)->setWidth(self::MULTILINE_WIDTH);
            } else {
                $sheet->getColumnDimension($letter)->setAutoSize(true);
            }
        }

        $sheet->freezePane('A2');

        return $spreadsheet;
    }

    public function save(Spreadsheet $spreadsheet, string $path): void
    {
        (new Xlsx($spreadsheet))->save($path);
    }

    private function stringify(mixed $value): string
    {
        return match (true) {
            $value === null, $value === false => '',
            $value === true => 'Yes',
            $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
            is_array($value) => implode("\n", array_map(fn ($v): string => (string) $v, $value)),
            default => (string) $value,
        };
    }

    /** Excel refuses these characters in a sheet name, and caps it at 31. */
    private function safeTitle(string $title): string
    {
        return mb_substr(str_replace(['\\', '/', '?', '*', '[', ']', ':'], '', $title), 0, 31);
    }
}
