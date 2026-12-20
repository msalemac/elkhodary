<?php

namespace Modules\System\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * T-1/T-2: نقل الموقع — ملف واحد فيه القاعدة + الملفات المرفوعة + ملف وصف (بصمات وعدد الصفوف).
 * PHP بس (من غير mysqldump ولا exec) عشان يشتغل على أي استضافة حتى لو الدوال دي مقفولة (docs/05 §3، §9).
 * مفيش .env ولا باسورد جوه الملف.
 */
class SiteTransfer
{
    public const DIR = 'storage/app/exports';

    /** نهاية كل أمر SQL في ملف القاعدة (أأمن من الاعتماد على ";" آخر السطر) */
    public const SEP = "\n-- @@\n";

    /** الملفات المرفوعة اللي بتتنقل (جوه storage/app) */
    public const FILE_DIRS = ['public', 'private'];

    /** ما بيتنقلش: ملفات مؤقتة ونسخ احتياطية */
    public const SKIP = ['private/livewire-tmp', 'public/livewire-tmp'];

    /** جداول بتتنقل فاضية (بتتملا لوحدها) */
    public const NO_DATA = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    /** رقم الـ commit من غير git (exec مقفولة) */
    public static function commit(): ?string
    {
        $head = @file_get_contents(base_path('.git/HEAD'));
        if (! $head) {
            return null;
        }
        if (! str_starts_with($head, 'ref:')) {
            return substr(trim($head), 0, 40);
        }
        $ref = trim(substr($head, 4));
        if (is_file($f = base_path('.git/' . $ref))) {
            return substr(trim((string) file_get_contents($f)), 0, 40);
        }
        foreach (@file(base_path('.git/packed-refs')) ?: [] as $line) {
            if (str_ends_with(trim($line), ' ' . $ref)) {
                return substr($line, 0, 40);
            }
        }

        return null;
    }

    /** الجداول (من غير الـ views) */
    public static function tables(): array
    {
        return array_map(fn ($r) => array_values((array) $r)[0], DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"));
    }

    /** القاعدة كلها ← ملف .sql.gz — يرجّع [جدول => عدد الصفوف] */
    public static function dumpDatabase(string $gzPath): array
    {
        $pdo = DB::connection()->getPdo();
        $gz = gzopen($gzPath, 'wb6');
        $w = fn (string $sql) => gzwrite($gz, $sql . self::SEP);
        $w('SET NAMES utf8mb4');
        $w('SET FOREIGN_KEY_CHECKS=0');
        $w("SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO'");
        $counts = [];
        foreach (self::tables() as $t) {
            $q = '`' . str_replace('`', '``', $t) . '`';
            $create = (array) DB::selectOne("SHOW CREATE TABLE {$q}");
            $w("DROP TABLE IF EXISTS {$q}");
            $w(array_values($create)[1]);
            $counts[$t] = 0;
            if (in_array($t, self::NO_DATA, true)) {
                continue;
            }
            $batch = [];
            $cols = null;
            foreach (DB::table($t)->cursor() as $row) {
                $row = (array) $row;
                $cols ??= '(' . implode(',', array_map(fn ($c) => '`' . str_replace('`', '``', $c) . '`', array_keys($row))) . ')';
                $batch[] = '(' . implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)) . ')';
                $counts[$t]++;
                if (count($batch) >= 200) {
                    $w("INSERT INTO {$q} {$cols} VALUES " . implode(',', $batch));
                    $batch = [];
                }
            }
            if ($batch) {
                $w("INSERT INTO {$q} {$cols} VALUES " . implode(',', $batch));
            }
        }
        $w('SET FOREIGN_KEY_CHECKS=1');
        gzclose($gz);

        return $counts;
    }

    /** [مسار جوه الملف => مسار على السيرفر] للملفات المرفوعة */
    public static function uploadedFiles(): array
    {
        $out = [];
        foreach (self::FILE_DIRS as $dir) {
            $base = storage_path('app/' . $dir);
            if (! is_dir($base)) {
                continue;
            }
            foreach (File::allFiles($base, true) as $f) {
                $rel = $dir . '/' . str_replace('\\', '/', $f->getRelativePathname());
                if (! collect(self::SKIP)->contains(fn ($s) => str_starts_with($rel, $s . '/')) && basename($rel) !== '.gitignore') {
                    $out['files/' . $rel] = $f->getPathname();
                }
            }
        }

        return $out;
    }

    /**
     * التصدير: يرجّع مسار ملف .tar.gz. $say(string) للتقدّم.
     * $dbOnly: من غير الملفات (للنسخة اللي قبل الاستيراد).
     */
    public static function export(?callable $say = null, bool $dbOnly = false, string $prefix = 'elkhodary-export'): string
    {
        $say ??= fn () => null;
        File::ensureDirectoryExists(base_path(self::DIR));
        @chmod(base_path(self::DIR), 0700);
        $stamp = now()->format('Ymd-His');
        $tmp = base_path(self::DIR . "/tmp-{$stamp}");
        File::ensureDirectoryExists($tmp);
        $tar = base_path(self::DIR . "/{$prefix}-{$stamp}.tar");

        try {
            $say('القاعدة…');
            $counts = self::dumpDatabase("{$tmp}/db.sql.gz");
            $files = $dbOnly ? [] : self::uploadedFiles();
            $say('الملفات: ' . count($files) . ' ملف…');
            $sums = ['db.sql.gz' => hash_file('sha256', "{$tmp}/db.sql.gz")];
            $bytes = 0;
            foreach ($files as $local => $path) {
                $sums[$local] = hash_file('sha256', $path);
                $bytes += filesize($path);
            }
            $manifest = [
                'format' => 1, 'app' => 'elkhodary', 'created_at' => now()->toIso8601String(),
                'app_url' => rtrim((string) config('app.url'), '/'), 'commit' => self::commit(),
                'php' => PHP_VERSION, 'tables' => $counts, 'files' => count($files), 'files_bytes' => $bytes,
                'db_only' => $dbOnly, 'sha256' => $sums,
            ];
            $p = new \PharData($tar);
            $p->addFile("{$tmp}/db.sql.gz", 'db.sql.gz');
            if ($files) {
                $p->buildFromIterator(new \ArrayIterator($files));
            }
            $p->addFromString('manifest.json', json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
            $say('الضغط…');
            $p->compress(\Phar::GZ);
            unset($p);
        } finally {
            File::deleteDirectory($tmp);
            if (is_file($tar)) {
                \PharData::unlinkArchive($tar);
            }
        }
        @chmod("{$tar}.gz", 0600);

        return "{$tar}.gz";
    }

    // ───────────────────────── T-2: الاستيراد

    /** يفتح الملف ويتأكد من البصمات — يرجّع [manifest, مجلد مؤقت] (امسح المجلد بعدين) */
    public static function open(string $archive): array
    {
        if (! is_file($archive)) {
            throw new \RuntimeException("الملف مش موجود: {$archive}", 1);
        }
        $tmp = base_path(self::DIR . '/import-' . now()->format('Ymd-His'));
        File::ensureDirectoryExists($tmp);
        try {
            (new \PharData($archive))->extractTo($tmp, null, true);
            $m = json_decode((string) @file_get_contents("{$tmp}/manifest.json"), true);
            if (! is_array($m) || ($m['app'] ?? null) !== 'elkhodary' || ! isset($m['sha256'], $m['tables'])) {
                throw new \RuntimeException('ده مش ملف تصدير من site:export (manifest.json ناقص).', 1);
            }
            foreach ($m['sha256'] as $local => $sum) {
                $path = "{$tmp}/{$local}";
                if (str_contains($local, '..') || ! is_file($path) || hash_file('sha256', $path) !== $sum) {
                    throw new \RuntimeException("ملف باظ أو ناقص في النقل: {$local}", 1);
                }
            }
        } catch (\Throwable $e) {
            File::deleteDirectory($tmp);
            throw $e->getCode() === 1 ? $e : new \RuntimeException('الملف مش سليم أو اتقطع في النقل — انقله تاني. (' . $e->getMessage() . ')', 1, $e);
        }

        return [$m, $tmp];
    }

    /** ينفّذ ملف القاعدة أمر أمر — يرجّع عدد الأوامر */
    public static function loadDatabase(string $gzPath): int
    {
        $gz = gzopen($gzPath, 'rb');
        $buf = '';
        $n = 0;
        $sep = trim(self::SEP);
        while (! gzeof($gz)) {
            $line = gzgets($gz, 1 << 20);
            if ($line === false) {
                break;
            }
            if (rtrim($line, "\r\n") === $sep) {
                if (trim($buf) !== '') {
                    DB::unprepared(rtrim($buf, "\n"));
                    $n++;
                }
                $buf = '';

                continue;
            }
            $buf .= $line;
        }
        gzclose($gz);
        if (trim($buf) !== '') {
            DB::unprepared($buf);
            $n++;
        }

        return $n;
    }

    /** نسخ الملفات المرفوعة لمكانها (بيكتب فوق اللي بنفس الاسم) — يرجّع العدد */
    public static function restoreFiles(string $tmp): int
    {
        $n = 0;
        foreach (self::FILE_DIRS as $dir) {
            $src = "{$tmp}/files/{$dir}";
            if (is_dir($src)) {
                File::ensureDirectoryExists(storage_path("app/{$dir}"));
                File::copyDirectory($src, storage_path("app/{$dir}"));
                $n += count(File::allFiles($src, true));
            }
        }

        return $n;
    }

    /** الدومين القديم ← الجديد في كل خانة نصية (الإعدادات والقوايم والصفحات والرئيسية…) — يرجّع عدد الخانات */
    public static function replaceDomain(string $old, string $new): int
    {
        $old = rtrim($old, '/');
        $new = rtrim($new, '/');
        if ($old === '' || $new === '' || $old === $new) {
            return 0;
        }
        $pairs = [[$old, $new], [str_replace('/', '\/', $old), str_replace('/', '\/', $new)]];   // JSON بيكتب / كـ \/
        $cols = DB::select("SELECT TABLE_NAME t, COLUMN_NAME c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
            AND DATA_TYPE IN ('char','varchar','tinytext','text','mediumtext','longtext','json')");
        $n = 0;
        foreach ($cols as $col) {
            if (in_array($col->t, array_merge(self::NO_DATA, ['migrations']), true)) {
                continue;
            }
            $t = '`' . str_replace('`', '``', $col->t) . '`';
            $c = '`' . str_replace('`', '``', $col->c) . '`';
            foreach ($pairs as [$a, $b]) {
                $n += DB::affectingStatement("UPDATE {$t} SET {$c} = REPLACE({$c}, ?, ?) WHERE INSTR({$c}, ?) > 0", [$a, $b, $a]);
            }
        }

        return $n;
    }

    /** المتطلبات الأساسية قبل الاستيراد (نفس فحوصات server-check.php للـ CLI) — [[ok|fail, النص]] */
    public static function preflight(int $needBytes = 0): array
    {
        $out = [];
        $out[] = [version_compare(PHP_VERSION, '8.4.0', '>=') ? 'ok' : 'fail', 'PHP ' . PHP_VERSION . ' (المطلوب 8.4+)'];
        $missing = array_filter(['pdo_mysql', 'mbstring', 'openssl', 'zip', 'intl', 'gd', 'bcmath', 'fileinfo', 'phar', 'zlib'], fn ($e) => ! extension_loaded($e));
        $out[] = [$missing ? 'fail' : 'ok', $missing ? 'إضافات PHP ناقصة: ' . implode(', ', $missing) : 'إضافات PHP كاملة'];
        foreach (['storage', 'bootstrap/cache'] as $d) {
            $out[] = [is_writable(base_path($d)) ? 'ok' : 'fail', "{$d} " . (is_writable(base_path($d)) ? 'قابل للكتابة' : 'مش قابل للكتابة')];
        }
        $free = @disk_free_space(base_path());
        if ($free !== false && $needBytes) {
            $out[] = [$free > $needBytes * 3 ? 'ok' : 'fail', 'المساحة الفاضية ' . round($free / 1048576) . ' MB (محتاج حوالي ' . round($needBytes * 3 / 1048576) . ' MB)'];
        }
        try {
            DB::connection()->getPdo();
            $out[] = ['ok', 'الاتصال بالقاعدة: ' . DB::connection()->getDatabaseName()];
        } catch (\Throwable $e) {
            $out[] = ['fail', 'الاتصال بالقاعدة فشل — شغّل site:env الأول'];
        }

        return $out;
    }
}
