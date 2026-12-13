<?php

namespace Modules\System\Support;

/**
 * 🔐 قفل dev (Basic Auth) — ملف الباسورد اللي متكتب في AuthUserFile جوه .htaccess (03 §15.2)
 * بنكتب بنفس صيغة htpasswd -B (bcrypt $2y$) — Apache 2.4 بيقبلها · الباسورد عمره ما بيتخزّن ولا بيتعرض
 */
final class BasicAuthFile
{
    /** مسار ملف الباسورد من .htaccess (أو null لو القفل مش متفعّل) */
    public static function path(): ?string
    {
        foreach ([base_path('.htaccess'), public_path('.htaccess'), dirname(base_path()) . '/.htaccess'] as $ht) {
            $txt = is_readable($ht) ? (string) @file_get_contents($ht) : '';
            if (preg_match('/^\s*AuthUserFile\s+"?([^"\r\n]+)"?/mi', $txt, $m)) {
                $p = trim($m[1]);

                return is_file($p) ? $p : null;
            }
        }

        return null;
    }

    /** @return list<string> أسماء الدخول الموجودة (من غير الباسوردات) */
    public static function users(): array
    {
        $p = self::path();
        if (! $p || ! is_readable($p)) {
            return [];
        }

        return array_values(array_filter(array_map(fn ($l) => explode(':', trim($l), 2)[0] ?? '', file($p) ?: [])));
    }

    public static function writable(): bool
    {
        $p = self::path();

        return $p && is_writable($p) && is_writable(dirname($p));
    }

    /**
     * يغيّر اسم و/أو باسورد مستخدم (أو يضيفه) — من غير ما يلمس الباقيين
     * @throws \RuntimeException
     */
    public static function set(string $oldUser, string $newUser, string $password): void
    {
        $p = self::path();
        if (! $p || ! self::writable()) {
            throw new \RuntimeException('ملف الباسورد مش موجود أو مش قابل للكتابة.');
        }
        if (! preg_match('/^[A-Za-z0-9_.\-]{3,40}$/', $newUser)) {
            throw new \RuntimeException('اسم الدخول إنجليزي وأرقام بس (3–40) — العربي في Basic Auth مش مضمون.');
        }
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
        $lines = array_values(array_filter(array_map('trim', file($p) ?: []), fn ($l) => $l !== ''));
        $out = [];
        $done = false;
        foreach ($lines as $l) {
            $u = explode(':', $l, 2)[0];
            if ($u === $newUser && $u !== $oldUser) {
                throw new \RuntimeException('الاسم ده موجود بالفعل.');
            }
            if ($u === $oldUser) {
                $out[] = $newUser . ':' . $hash;
                $done = true;
            } else {
                $out[] = $l;
            }
        }
        if (! $done) {
            $out[] = $newUser . ':' . $hash;
        }
        $tmp = $p . '.tmp' . bin2hex(random_bytes(3));
        if (@file_put_contents($tmp, implode("\n", $out) . "\n", LOCK_EX) === false) {
            throw new \RuntimeException('ما قدرتش أكتب الملف.');
        }
        @chmod($tmp, 0640);
        if (! @rename($tmp, $p)) {
            @unlink($tmp);
            throw new \RuntimeException('ما قدرتش أبدّل الملف.');
        }
    }
}
