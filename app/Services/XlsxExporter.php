<?php
namespace App\Services;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** تصدير ملف Excel حقيقي (.xlsx) بأوراق عربية من اليمين لليسار */
class XlsxExporter
{
    /**
     * @param array<string, array{headers: string[], rows: array<int, array>, widths?: float[]}> $sheets اسم الورقة ⇒ محتواها
     */
    public static function download(string $filename, array $sheets): StreamedResponse
    {
        return response()->streamDownload(function () use ($sheets) {
            $writer = new Writer();
            $writer->openToFile('php://output');

            $head = new Style(fontBold: true, fontColor: 'FFFFFF', backgroundColor: '1E293B', cellAlignment: CellAlignment::RIGHT);
            $body = new Style(cellAlignment: CellAlignment::RIGHT);

            $first = true;
            foreach ($sheets as $name => $sheet) {
                $current = $first ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
                $first = false;

                $current->setName(self::sheetName($name));
                $current->setSheetView((new SheetView())->withRightToLeft(true)->withFreezeRow(2));
                foreach ($sheet['widths'] ?? [] as $i => $w) {
                    $current->setColumnWidth($w, $i + 1);
                }

                $writer->addRow(Row::fromValuesWithStyle($sheet['headers'], $head, detectFormulas: false));
                foreach ($sheet['rows'] as $row) {
                    // detectFormulas=false: اسم يبدأ بـ "=" لا يُنفَّذ كمعادلة
                    $writer->addRow(Row::fromValuesWithStyle(array_map(fn ($v) => $v ?? '', $row), $body, detectFormulas: false));
                }
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** اسم ورقة Excel: حتى 31 حرفاً وبلا الرموز الممنوعة */
    private static function sheetName(string $name): string
    {
        return mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', $name), 0, 31);
    }
}
