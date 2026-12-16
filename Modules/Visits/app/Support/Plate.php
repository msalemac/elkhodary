<?php

namespace Modules\Visits\Support;

use Modules\Catalog\Support\Phone;

/** 🔢 اللوحة المصري: حروف عربي + أرقام — "ع ص ب 1234" = "عصب١٢٣٤" = "1234 ب ص ع" في البحث */
final class Plate
{
    /** حروف من غير مسافات ولا همزات مختلفة */
    public static function letters(?string $s): string
    {
        $s = preg_replace(['/[^\p{Arabic}]/u', '/[\p{N}\p{Mn}]/u'], '', (string) $s);   // الأرقام العربي والتشكيل برّه

        return strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه']);
    }

    public static function numbers(?string $s): string
    {
        return preg_replace('/\D/', '', Phone::digits((string) $s));
    }

    /** للبحث: الحروف + الأرقام */
    public static function norm(?string $letters, ?string $numbers): ?string
    {
        $n = self::letters($letters) . self::numbers($numbers);

        return $n === '' ? null : $n;
    }

    /** من نص البحث (أي ترتيب) */
    public static function fromSearch(string $q): string
    {
        return self::letters($q) . self::numbers($q);
    }

    /** "ع ص ب · 1234" */
    public static function label(?string $letters, ?string $numbers): ?string
    {
        $l = implode(' ', mb_str_split(self::letters($letters)));
        $n = self::numbers($numbers);

        return trim($l . ($l && $n ? ' · ' : '') . $n) ?: null;
    }
}
