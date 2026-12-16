<?php

namespace Modules\Visits\Support;

use Modules\Visits\Settings\VisitsSettings;

/** 🎯 قراءات Hunter بالتفصيل (V-1): أمامي/خلفي × يمين/يسار — قبل وبعد */
final class Readings
{
    /** المجموعة ← [مفتاح ← اسم] */
    public static function groups(): array
    {
        return [
            'الأمامي' => [
                'f_camber' => ['كامبر', 'lr'], 'f_caster' => ['كاستر', 'lr'], 'f_toe' => ['تو (Toe)', 'lr'], 'f_toe_t' => ['التو الكلي', 'one'],
            ],
            'الخلفي' => [
                'r_camber' => ['كامبر', 'lr'], 'r_toe' => ['تو (Toe)', 'lr'], 'r_toe_t' => ['التو الكلي', 'one'], 'thrust' => ['زاوية الدفع (Thrust)', 'one'],
            ],
        ];
    }

    /** @return list<array{key:string, label:string}> كل الخانات بترتيبها (f_camber_l …) */
    public static function fields(): array
    {
        $out = [];
        foreach (self::groups() as $g => $rows) {
            foreach ($rows as $k => [$label, $kind]) {
                if ($kind === 'lr') {
                    $out[] = ['key' => $k . '_l', 'label' => "{$g} — {$label} شمال"];
                    $out[] = ['key' => $k . '_r', 'label' => "{$g} — {$label} يمين"];
                } else {
                    $out[] = ['key' => $k, 'label' => "{$g} — {$label}"];
                }
            }
        }

        return $out;
    }

    public static function unit(string $key): string
    {
        $toe = str_contains($key, 'toe') || $key === 'thrust';

        return $toe && (VisitsSettings::get()?->toe_unit === 'mm') && $key !== 'thrust' ? 'mm' : '°';
    }

    /** في قراءات؟ */
    public static function any(?array $r): bool
    {
        foreach (['before', 'after'] as $side) {
            foreach ((array) ($r[$side] ?? []) as $v) {
                if ($v !== null && $v !== '') {
                    return true;
                }
            }
        }

        return false;
    }

    /** للتقرير: صفوف فيها قيمة بس */
    public static function rows(?array $r): array
    {
        $out = [];
        foreach (self::fields() as $f) {
            $b = $r['before'][$f['key']] ?? null;
            $a = $r['after'][$f['key']] ?? null;
            if (($b === null || $b === '') && ($a === null || $a === '')) {
                continue;
            }
            $out[] = ['label' => $f['label'], 'before' => $b, 'after' => $a, 'unit' => self::unit($f['key'])];
        }

        return $out;
    }
}
