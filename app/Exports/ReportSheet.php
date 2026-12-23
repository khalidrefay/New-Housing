<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportSheet extends DefaultValueBinder implements FromArray, WithHeadings, WithTitle, WithStyles, WithEvents, ShouldAutoSize, WithCustomValueBinder, WithStrictNullComparison
{
    public function __construct(private array $table) {}

    public function array(): array    { return $this->table['rows']; }
    public function headings(): array { return $this->table['columns']; }

    /** اسم الورقة: 31 حرفاً كحد أقصى وبدون رموز ممنوعة في Excel */
    public function title(): string
    {
        return mb_substr(str_replace(['*', ':', '/', '\\', '?', '[', ']'], ' ', $this->table['heading']), 0, 31);
    }

    /** النصوص تُكتب كنص دائماً: يمنع تنفيذ نص أدخله طالب كمعادلة، ويحفظ الأصفار في أرقام الهواتف */
    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }
        return parent::bindValue($cell, $value);
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => fn (AfterSheet $e) => $e->sheet->getDelegate()->setRightToLeft(true)];
    }
}
