<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Ekspor tabel generik ke Excel (.xlsx), PDF, atau CSV. */
class Export
{
    public static function format(): ?string
    {
        $f = request('export');
        return in_array($f, ['xlsx', 'pdf', 'csv'], true) ? $f : null;
    }

    /**
     * @param array $opt ['money' => [indeks kolom uang], 'subtitle' => string, 'landscape' => bool, 'footer' => array baris total]
     */
    public static function table(string $format, string $filename, string $title, array $header, array $rows, array $opt = [])
    {
        $filename = preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename);
        $money = $opt['money'] ?? [];
        if (!empty($opt['footer'])) $rows[] = $opt['footer'];

        if ($format === 'csv') {
            return new StreamedResponse(function () use ($header, $rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, array_map('csv_cell', $header), ';');
                foreach ($rows as $r) fputcsv($out, array_map('csv_cell', $r), ';');
                fclose($out);
            }, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="' . $filename . '.csv"']);
        }

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('exports.table', [
                'title' => $title, 'subtitle' => $opt['subtitle'] ?? null, 'header' => $header, 'rows' => $rows,
                'money' => $money, 'hasFooter' => !empty($opt['footer']),
            ])->setPaper('a4', ($opt['landscape'] ?? count($header) > 6) ? 'landscape' : 'portrait');
            return $pdf->download($filename . '.pdf');
        }

        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setTitle(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $title), 0, 31));
        $sh->setCellValue('A1', setting('campus_name') . ' — ' . $title);
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sh->setCellValue('A2', $opt['subtitle'] ?? ('Dicetak ' . now()->format('d/m/Y H:i')));
        $sh->fromArray($header, null, 'A4');
        $last = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($header));
        $sh->getStyle("A4:{$last}4")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sh->getStyle("A4:{$last}4")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('059669');
        $r = 5;
        foreach ($rows as $row) {
            $c = 1;
            foreach ($row as $i => $v) {
                $coord = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c) . $r;
                if (in_array($i, $money, true) && is_numeric($v)) {
                    $sh->setCellValue($coord, (int) $v);
                    $sh->getStyle($coord)->getNumberFormat()->setFormatCode('#,##0');
                } else {
                    $sh->setCellValueExplicit($coord, csv_cell($v), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
                $c++;
            }
            $r++;
        }
        if (!empty($opt['footer'])) $sh->getStyle("A" . ($r - 1) . ":{$last}" . ($r - 1))->getFont()->setBold(true);
        foreach (range(1, count($header)) as $i) $sh->getColumnDimensionByColumn($i)->setAutoSize(true);
        $sh->freezePane('A5');

        return new StreamedResponse(function () use ($ss) {
            (new Xlsx($ss))->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '.xlsx"',
        ]);
    }
}
