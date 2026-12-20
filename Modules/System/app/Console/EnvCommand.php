<?php

namespace Modules\System\Console;

use Dotenv\Dotenv;
use Illuminate\Console\Command;

/**
 * T-2: ملف .env على السيرفر الجديد — بيانات القاعدة بتتكتب هنا في الترمينال بس (مش في اللوحة ولا في أي zip).
 *   php artisan site:env
 * بيجرّب الاتصال بالقاعدة الأول، وبعدين يكتب .env بصلاحية 600 (والقديم بيتحفظ .env.bak-…).
 * القيم التانية في .env (الإيميل، الكاش…) ما بتتلمسش.
 */
class EnvCommand extends Command
{
    protected $signature = 'site:env';

    protected $description = 'كتابة .env (الدومين + القاعدة) من الترمينال — الباسورد مستخبي';

    public function handle(): int
    {
        $path = base_path('.env');
        $current = is_file($path) ? Dotenv::parse((string) file_get_contents($path)) : [];
        $d = fn (string $k, string $def = '') => (string) ($current[$k] ?? $def);

        $this->info('بيانات الموقع الجديد (Enter = القيمة اللي بين الأقواس)');
        $url = rtrim((string) $this->ask('عنوان الموقع (https://…)', $d('APP_URL', 'https://elkhodary.net')), '/');
        if (! preg_match('~^https?://[^\s/]+$~', $url)) {
            $this->error('العنوان لازم يبقى زي https://elkhodary.net (من غير / في الآخر ولا مسار).');

            return self::FAILURE;
        }
        $db = [
            'DB_HOST' => (string) $this->ask('سيرفر القاعدة', $d('DB_HOST', 'localhost')),
            'DB_PORT' => (string) $this->ask('البورت', $d('DB_PORT', '3306')),
            'DB_DATABASE' => (string) $this->ask('اسم القاعدة (من cPanel ← MySQL Databases)', $d('DB_DATABASE')),
            'DB_USERNAME' => (string) $this->ask('يوزر القاعدة', $d('DB_USERNAME')),
        ];
        $pass = (string) $this->secret('باسورد القاعدة (مش هيظهر — Enter فاضي = سيب القديم)');
        $db['DB_PASSWORD'] = $pass !== '' ? $pass : $d('DB_PASSWORD');

        try {
            new \PDO("mysql:host={$db['DB_HOST']};port={$db['DB_PORT']};dbname={$db['DB_DATABASE']};charset=utf8mb4", $db['DB_USERNAME'], $db['DB_PASSWORD'],
                [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_TIMEOUT => 5]);
        } catch (\PDOException $e) {
            $this->error('الاتصال بالقاعدة فشل — ولا حاجة اتكتبت. (' . preg_replace('/\s+/', ' ', $e->getMessage()) . ')');

            return self::FAILURE;
        }
        $this->line('  ✔ الاتصال بالقاعدة شغال');

        $set = $db + [
            'APP_URL' => $url, 'APP_ENV' => 'production', 'APP_DEBUG' => 'false',
            'DB_CONNECTION' => in_array($d('DB_CONNECTION'), ['mysql', 'mariadb'], true) ? $d('DB_CONNECTION') : 'mariadb',   // السيرفر الحالي: mariadb (docs/05)
            'APP_LOCALE' => $d('APP_LOCALE', 'ar'), 'APP_FALLBACK_LOCALE' => $d('APP_FALLBACK_LOCALE', 'ar'),
        ];
        // APP_KEY: في النقل لازم نفس القديم (docs/05 §6.1) عشان أي بيانات متشفّرة أو جلسات تفضل تتقري
        $key = trim((string) $this->secret('APP_KEY من .env القديم (base64:…) — Enter فاضي = ' . ($d('APP_KEY') !== '' ? 'سيب الحالي' : 'موقع جديد بمفتاح جديد')));
        if ($key !== '') {
            if (! str_starts_with($key, 'base64:') || strlen((string) base64_decode(substr($key, 7), true)) !== 32) {
                $this->error('APP_KEY لازم يبدأ بـ base64: وطوله 32 بايت (انسخه كامل من .env القديم) — ولا حاجة اتكتبت.');

                return self::FAILURE;
            }
            $set['APP_KEY'] = $key;
        } elseif ($d('APP_KEY') === '') {
            $set['APP_KEY'] = 'base64:' . base64_encode(random_bytes(32));
        }

        $text = is_file($path) ? (string) file_get_contents($path) : (string) @file_get_contents(base_path('.env.example'));
        foreach ($set as $k => $v) {
            $line = $k . '=' . $this->quote($v);
            $text = preg_match("/^#?\s*{$k}=.*$/m", $text) ? preg_replace("/^#?\s*{$k}=.*$/m", str_replace(['\\', '$'], ['\\\\', '\\$'], $line), $text, 1) : rtrim($text) . "\n{$line}\n";
        }
        $check = Dotenv::parse($text);
        foreach ($set as $k => $v) {
            if (($check[$k] ?? null) !== $v) {
                $this->error("القيمة بتاعة {$k} فيها رموز مش هتتقري صح من .env — غيّرها (مثلًا باسورد من غير ' و \${) — ولا حاجة اتكتبت.");

                return self::FAILURE;
            }
        }
        if (is_file($path)) {
            copy($path, $bak = $path . '.bak-' . date('Ymd-His'));
            @chmod($bak, 0600);
            $this->line('  ✔ القديم اتحفظ: ' . basename($bak));
        }
        file_put_contents($path, $text);
        @chmod($path, 0600);
        $this->info('✔ .env اتكتب (صلاحية 600) — ' . $url . ' · قاعدة ' . $db['DB_DATABASE']);
        $this->line('الخطوة الجاية: ~/bin/php artisan config:clear ثم site:import <الملف> (أو migrate + site:admin لموقع جديد فاضي)');

        return self::SUCCESS;
    }

    /** قيمة آمنة لـ .env: من غير علامات لو بسيطة، وإلا بين ' ' (من غير تفسير لـ $) */
    private function quote(string $v): string
    {
        if ($v === '' || preg_match('/^[A-Za-z0-9_.:\/@+=-]+$/', $v)) {
            return $v;
        }
        if (! str_contains($v, "'")) {
            return "'{$v}'";
        }

        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $v) . '"';
    }
}
