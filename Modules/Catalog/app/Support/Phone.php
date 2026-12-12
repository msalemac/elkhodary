<?php

namespace Modules\Catalog\Support;

/** أرقام الموبايل: أرقام عربي ← إنجليزي · 0020/+20 ← 0 · واتساب */
final class Phone
{
    public static function digits(string $s): string
    {
        return strtr($s, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']);
    }

    public static function normalize(string $phone): string
    {
        $p = preg_replace('/\D/', '', self::digits($phone));
        if (str_starts_with($p, '0020')) {
            $p = '0' . substr($p, 4);
        } elseif (str_starts_with($p, '20') && strlen($p) === 12) {
            $p = '0' . substr($p, 2);
        } elseif (strlen($p) === 10 && str_starts_with($p, '1')) {
            $p = '0' . $p;
        }

        return $p;
    }

    public static function valid(string $phone): bool
    {
        $p = self::normalize($phone);

        return (bool) preg_match('/^(01[0125]\d{8}|0\d{8,9}|\d{8,15})$/', $p);
    }

    public static function whatsapp(string $phone, ?string $text = null): string
    {
        $p = self::normalize($phone);
        $intl = str_starts_with($p, '0') ? '20' . substr($p, 1) : $p;

        return 'https://wa.me/' . $intl . ($text ? '?text=' . rawurlencode($text) : '');
    }
}
