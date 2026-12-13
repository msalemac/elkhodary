<?php

namespace Modules\Reports\Support;

/** تنسيق الأرقام في التقارير */
final class Fmt
{
    public static function v(mixed $v, ?string $fmt = 'int'): string
    {
        if ($v === null || $v === '') {
            return '—';
        }
        if (! is_numeric($v)) {
            return (string) $v;
        }

        return match ($fmt) {
            'money' => number_format((float) $v, 2) . ' ج',
            'pct' => rtrim(rtrim(number_format((float) $v, 1), '0'), '.') . '%',
            'dec' => rtrim(rtrim(number_format((float) $v, 2), '0'), '.'),
            'text' => (string) $v,
            default => number_format((float) $v),
        };
    }
}
