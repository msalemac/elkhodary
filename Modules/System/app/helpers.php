<?php

use Modules\System\Support\Texts;

if (! function_exists('t')) {
    /**
     * نص قابل للتعديل من اللوحة (الإعدادات ← النصوص).
     *
     *   t(«header.search», «ابحث عن قطعة…»)
     *   t(«mail.hello», «أهلًا :name», ['name' => $user->name])
     *   (« » هنا بدل علامات التنصيص عشان texts:sync ما يسجّلش المثال)
     *
     * المفتاح: "مجموعة.اسم" بالإنجليزي · الافتراضي: النص العربي (بيتسجّل بـ php artisan texts:sync)
     */
    function t(string $key, ?string $default = null, array $replace = []): string
    {
        $value = Texts::get($key) ?? $default ?? $key;

        foreach ($replace as $name => $val) {
            $value = str_replace(':' . $name, (string) $val, $value);
        }

        return $value;
    }
}
