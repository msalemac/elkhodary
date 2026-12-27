<?php

namespace Modules\System\Support;

/**
 * FIX-92: الرابط الأصلي للصفحة (canonical / og:url) — دايمًا من APP_URL (https://elkhodary.net)
 * مهما الزائر فتح منين: http · www · /index.php · /RIMS بالكابيتال ← كلهم بيقولوا لجوجل نفس العنوان.
 */
class Canonical
{
    public static function url(): string
    {
        $base = rtrim((string) config('app.url'), '/');
        $path = (string) request()->getPathInfo();
        $path = preg_replace('#^/index\.php(?=/|$)#i', '', $path) ?: '/';
        if (! str_contains($path, '%') && preg_match('/[A-Z]/', $path)) {
            $path = strtolower($path);   // لينكات الموقع كلها small — /RIMS = /rims
        }
        $path = $path === '/' ? '' : '/' . trim($path, '/');

        return $base . $path;
    }
}
