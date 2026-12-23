<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ReportExport implements WithMultipleSheets
{
    public function __construct(private array $report) {}

    /** ورقة لكل جدول في التقرير */
    public function sheets(): array
    {
        return array_map(fn ($t) => new ReportSheet($t), $this->report['tables']);
    }
}
