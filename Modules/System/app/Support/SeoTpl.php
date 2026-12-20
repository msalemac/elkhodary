<?php

namespace Modules\System\Support;

use Modules\System\Settings\SeoSettings;

/** SEO-1: قالب العنوان/الوصف لنوع صفحة (من السيو ← القوالب) — فاضي لو مفيش قالب أو حصل خطأ */
final class SeoTpl
{
    public static function get(string $type, string $field, array $vars): string
    {
        return (string) rescue(fn () => app(SeoSettings::class)->fromTemplate($type, $field, $vars), '', false);
    }
}
