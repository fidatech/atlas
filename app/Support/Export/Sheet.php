<?php

namespace App\Support\Export;

use App\Http\Middleware\SetLocale;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A real Excel file (.xlsx), streamed: title lines, a bold header row, rows with true numbers, a bold total row. */
class Sheet
{
    /**
     * @param  list<string>  $meta  lines above the table
     * @param  list<string>  $head
     * @param  iterable<list<mixed>>  $rows  numbers as int/float so Excel can sum them
     * @param  list<mixed>|null  $foot
     * @param  list<int>  $widths  column widths in characters
     */
    public static function download(string $name, array $meta, array $head, iterable $rows, ?array $foot = null, array $widths = []): StreamedResponse
    {
        $file = preg_replace('/[^\pL\pN\-_ .]+/u', '', $name).'.xlsx';
        $rtl = SetLocale::isRtl();

        return response()->streamDownload(function () use ($meta, $head, $rows, $foot, $widths, $rtl) {
            $options = new Options;
            foreach ($widths as $i => $w) {
                $options->setColumnWidth($w, $i + 1);
            }
            $writer = new Writer($options);
            $writer->openToFile('php://output');
            $writer->getCurrentSheet()->setName('Sheet1');
            $writer->getCurrentSheet()->setSheetView((new SheetView)->withRightToLeft($rtl)->withFreezeRow(count($meta) + 3));
            $row = fn (array $values, ?Style $style = null) => new Row(array_values(array_map(fn ($v) => Cell::fromValue($v ?? '', $style), $values)));
            $bold = new Style(fontBold: true);
            foreach ($meta as $i => $line) {
                $writer->addRow($row([$line], $i === 0 ? new Style(fontBold: true, fontSize: 14) : null));
            }
            $writer->addRow($row(['']));
            $writer->addRow($row($head, new Style(fontBold: true, backgroundColor: 'E2EEF1')));
            foreach ($rows as $r) {
                $writer->addRow($row($r));
            }
            if ($foot) {
                $writer->addRow($row($foot, $bold));
            }
            $writer->close();
        }, $file, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** A decimal string as a number for Excel, empty when zero and $blankZero. */
    public static function num(mixed $v, bool $blankZero = false): float|string
    {
        $f = (float) $v;

        return $blankZero && $f == 0.0 ? '' : $f;
    }
}
