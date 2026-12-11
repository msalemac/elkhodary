<?php

namespace Modules\Catalog\Support;

use Modules\Catalog\Models\Attribute;

/**
 * الكتابة الذكية: سطر واحد ← كل الخانات.
 *  - كاوتش: "205/55R16 91V" · "205 55 16" · "P215/65 R15 95H"
 *  - جنط:   "17x7.5 5x114.3 ET45 CB73.1" · "R17 5*114.3 et 45"
 * القيم بتتحط في الخانات (والموظف بيراجعها) — مش بتتحفظ من غير ما يشوفها.
 */
final class SmartInput
{
    /** @return array<string, mixed> attrs بالمفتاح */
    public static function tire(string $text): array
    {
        $t = strtoupper(str_replace(['×', '*', '\\'], ['X', 'X', '/'], trim($text)));
        $out = [];
        if (preg_match('~(\d{3})\s*[/ ]\s*(\d{2})\s*[A-Z]*\s*R?\s*(\d{2})(?:\s*(\d{2,3})\s*([A-Z]))?~', $t, $m)) {
            $out['tire_width'] = (int) $m[1];
            $out['tire_ratio'] = (int) $m[2];
            $out['tire_diameter'] = (int) $m[3];
            if (! empty($m[4])) {
                $out['load_index'] = $m[4];
            }
            if (! empty($m[5])) {
                $out['speed_index'] = self::optionId('speed_index', $m[5]);
            }
        }

        return array_filter($out, fn ($v) => $v !== null);
    }

    public static function rim(string $text): array
    {
        $t = strtoupper(str_replace(['×', '*'], ['X', 'X'], trim($text)));
        $out = [];
        // القطر × العرض: 17x7.5 أو 7.5Jx17 أو R17
        if (preg_match('~\b(1[2-9]|2[0-4])\s*X\s*(\d{1,2}(?:\.\d)?)\s*J?\b~', $t, $m)) {
            $out['rim_diameter'] = (int) $m[1];
            $out['rim_width'] = (float) $m[2];
        } elseif (preg_match('~\b(\d{1,2}(?:\.\d)?)\s*J\s*X?\s*(1[2-9]|2[0-4])\b~', $t, $m)) {
            $out['rim_width'] = (float) $m[1];
            $out['rim_diameter'] = (int) $m[2];
        } elseif (preg_match('~\bR\s*(1[2-9]|2[0-4])\b~', $t, $m)) {
            $out['rim_diameter'] = (int) $m[1];
        }
        if (preg_match('~\b([3-8])\s*X\s*(\d{2,3}(?:\.\d{1,2})?)\b~', $t, $m) && (float) $m[2] >= 90) {
            $out['pcd'] = self::optionId('pcd', $m[1] . 'x' . self::trimNumber($m[2]));
        }
        if (preg_match('~\bET\s*(-?\d{1,3})~', $t, $m)) {
            $out['offset'] = (int) $m[1];
        }
        if (preg_match('~\b(?:CB|ID)\s*(\d{2,3}(?:\.\d)?)~', $t, $m)) {
            $out['center_bore'] = (float) $m[1];
        }

        return array_filter($out, fn ($v) => $v !== null);
    }

    /** "5*114.30" ← "5x114.3" */
    public static function normalizePcd(?string $value): ?string
    {
        if (! $value || ! preg_match('~([3-8])\s*[x×*X ]\s*(\d{2,3}(?:\.\d+)?)~', $value, $m)) {
            return null;
        }

        return $m[1] . 'x' . self::trimNumber($m[2]);
    }

    private static function trimNumber(string $n): string
    {
        return str_contains($n, '.') ? rtrim(rtrim($n, '0'), '.') : $n;
    }

    /** id الاختيار في خاصية من نوع "قائمة" (أو null لو القيمة مش موجودة) */
    public static function optionId(string $attributeKey, string $value): ?int
    {
        $attr = Attribute::with('options')->where('key', $attributeKey)->first();
        $opt = $attr?->options->first(fn ($o) => strcasecmp($o->value, $value) === 0);

        return $opt?->id;
    }
}
