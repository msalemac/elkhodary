<?php

namespace Modules\Reports\Support;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;

/**
 * ⬇️ Excel (R-1) بـ OpenSpout (جاي مع Filament — من غير composer جديد)
 * شيت "الملخص" (الأرقام + الفلاتر) + شيت لكل جدول · من اليمين للشمال
 */
final class Excel
{
    /** @return string مسار الملف المؤقت */
    public static function write(string $title, Period $p, array $data, array $filterLines = []): string
    {
        $path = storage_path('app/private/reports-tmp');
        if (! is_dir($path)) {
            @mkdir($path, 0750, true);
        }
        // ملفات قديمة (أكتر من ساعة)
        foreach (glob($path . '/*.xlsx') ?: [] as $old) {
            if (filemtime($old) < time() - 3600) {
                @unlink($old);
            }
        }
        $file = $path . '/' . bin2hex(random_bytes(8)) . '.xlsx';

        $writer = new Writer();
        $writer->openToFile($file);
        $bold = (new Style())->setFontBold();
        $rtl = fn () => class_exists(SheetView::class) ? rescue(fn () => $writer->getCurrentSheet()->setSheetView((new SheetView())->setRightToLeft(true)), null, false) : null;

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('الملخص');
        $rtl();
        $writer->addRow(Row::fromValues([$title], $bold));
        $writer->addRow(Row::fromValues(['الفترة', $p->label()]));
        $writer->addRow(Row::fromValues(['اللي قبلها', $p->previous()->label()]));
        foreach ($filterLines as $k => $v) {
            $writer->addRow(Row::fromValues([(string) $k, (string) $v]));
        }
        $writer->addRow(Row::fromValues(['']));
        $writer->addRow(Row::fromValues(['الرقم', 'الفترة دي', 'اللي قبلها', 'التغيير %'], $bold));
        foreach ((array) ($data['kpis'] ?? []) as $k) {
            $writer->addRow(Row::fromValues([
                (string) $k['label'], self::cell($k['value'] ?? null), self::cell($k['prev'] ?? null),
                self::cell(isset($k['prev']) && is_numeric($k['value'] ?? null) ? Report::change($k['value'], $k['prev']) : null),
            ]));
        }
        if (! empty($data['chart']['labels'])) {
            $writer->addRow(Row::fromValues(['']));
            $series = $data['chart']['series'] ?? [];
            $writer->addRow(Row::fromValues(array_merge([$data['chart']['title'] ?? 'الرسم'], array_map(fn ($s) => (string) $s['name'], $series)), $bold));
            foreach ($data['chart']['labels'] as $i => $label) {
                $writer->addRow(Row::fromValues(array_merge([(string) $label], array_map(fn ($s) => self::cell($s['values'][$i] ?? null), $series))));
            }
        }

        $used = ['الملخص' => true];
        foreach ((array) ($data['tables'] ?? []) as $i => $t) {
            $writer->addNewSheetAndMakeItCurrent();
            $name = mb_substr(preg_replace('~[\\\\/?*\[\]:]~u', ' ', (string) ($t['title'] ?? 'جدول')), 0, 28) ?: 'جدول';
            while (isset($used[$name])) {
                $name = mb_substr($name, 0, 25) . ' ' . ($i + 1);
            }
            $used[$name] = true;
            $writer->getCurrentSheet()->setName($name);
            $rtl();
            $cols = (array) ($t['columns'] ?? []);
            $writer->addRow(Row::fromValues(array_map('strval', array_values($cols)), $bold));
            foreach ((array) ($t['rows'] ?? []) as $r) {
                $writer->addRow(Row::fromValues(array_map(fn ($c) => self::cell($r[$c] ?? null), array_keys($cols))));
            }
        }
        $writer->close();
        self::fixSheetViews($file);

        return $file;
    }

    /** OpenSpout بيكتب showZeroes بدل showZeros في sheetView — بنصلّحها عشان Excel ما يقولش "الملف محتاج إصلاح" */
    private static function fixSheetViews(string $file): void
    {
        if (! class_exists(\ZipArchive::class)) {
            return;
        }
        $zip = new \ZipArchive();
        if ($zip->open($file) !== true) {
            return;
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (str_starts_with($name, 'xl/worksheets/') && str_ends_with($name, '.xml')) {
                $xml = (string) $zip->getFromIndex($i);
                if (str_contains($xml, 'showZeroes=')) {
                    $zip->addFromString($name, str_replace('showZeroes=', 'showZeros=', $xml));
                }
            }
        }
        $zip->close();
    }

    private static function cell(mixed $v): string|int|float|null
    {
        if ($v === null || is_int($v) || is_float($v)) {
            return $v;
        }
        if (is_numeric($v)) {
            return $v + 0;
        }

        return mb_substr(strip_tags((string) $v), 0, 32000);
    }
}
