<?php
namespace App\Services;

use App\Exports\ReportExport;
use Maatwebsite\Excel\Facades\Excel;
use Mpdf\Mpdf;
use Symfony\Component\HttpFoundation\Response;

class ReportExporter
{
    public function download(array $report, string $format, string $filename): Response
    {
        return $format === 'pdf'
            ? response($this->pdf($report), 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "attachment; filename=\"{$filename}.pdf\"",
            ])
            : Excel::download(new ReportExport($report), "{$filename}.xlsx");
    }

    /** mPDF (وليس dompdf) لأنه يدعم تشكيل الحروف العربية واتجاه النص من اليمين لليسار */
    public function pdf(array $report): string
    {
        $tmp = storage_path('framework/cache/mpdf');
        if (!is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }

        $mpdf = new Mpdf(['mode' => 'utf-8', 'format' => 'A4-L', 'tempDir' => $tmp, 'default_font' => 'dejavusans', 'default_font_size' => 9, 'margin_top' => 12, 'margin_bottom' => 14]);
        $mpdf->SetDirectionality('rtl');
        $mpdf->SetTitle($report['title']);
        $mpdf->SetHTMLFooter('<div style="text-align:center;font-size:8pt;color:#888">{PAGENO} / {nbpg}</div>');

        // يُكتب كل جدول على حدة حتى لا تتجاوز التقارير الكبيرة حد pcre.backtrack_limit
        $mpdf->WriteHTML(view('reports.pdf-header', compact('report'))->render());
        foreach ($report['tables'] as $table) {
            foreach (array_chunk($table['rows'], 400) ?: [[]] as $i => $rows) {
                $mpdf->WriteHTML(view('reports.pdf-table', ['heading' => $i ? null : $table['heading'], 'columns' => $table['columns'], 'rows' => $rows])->render());
            }
        }

        return $mpdf->Output('', 'S');
    }
}
