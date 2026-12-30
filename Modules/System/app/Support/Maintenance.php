<?php

namespace Modules\System\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * 🛠 الصيانة (STEP 26b): فحص حالة السيرفر + أوامر الترمينال المعتادة بزراير + مفتاح GitHub لنسخة الإنتاج.
 * كل الأوامر بتشتغل جوه PHP (Artisan::call) — مش exec — فشغالة على cPanel من غير ترمينال.
 */
final class Maintenance
{
    /** الأوامر المسموحة من اللوحة (مفيش أي أمر برّه القايمة دي) */
    public const COMMANDS = [
        'errors' => ['label' => 'آخر أخطاء الموقع', 'icon' => 'heroicon-o-bug-ant', 'color' => 'danger',
            'desc' => 'لو ظهر "حدث خطأ أثناء تحميل الصفحة" — آخر 5 أخطاء من اللوج (الأحدث فوق). لو الخطأ مش هنا يبقى السيرفر نفسه منع الطلب.',
            'run' => [['log:errors', ['--n' => 5]]]],   // FIX-134
        'clear' => ['label' => 'مسح الكاش', 'icon' => 'heroicon-o-sparkles', 'color' => 'gray',
            'desc' => 'بعد أي zip أو تعديل في الإعدادات — زي optimize:clear',
            'run' => [['optimize:clear', []]]],
        'sync' => ['label' => 'تحديث الشروحات والنصوص', 'icon' => 'heroicon-o-language', 'color' => 'info',
            'desc' => 'help:sync + texts:sync — بعد أي خطوة فيها شروحات أو نصوص جديدة',
            'run' => [['help:sync', []], ['texts:sync', []]]],
        'migrate' => ['label' => 'تحديث قاعدة البيانات', 'icon' => 'heroicon-o-circle-stack', 'color' => 'warning',
            'desc' => 'migrate — بعد أي zip فيه جداول أو إعدادات جديدة (بيتاخد نسخة القاعدة الليلية زي ما هي)',
            'run' => [['migrate', ['--force' => true]]], 'confirm' => true],
        'perms' => ['label' => 'تحديث الصلاحيات', 'icon' => 'heroicon-o-shield-check', 'color' => 'warning',
            'desc' => 'shield:generate + RolesSeeder — بعد أي شاشة أو صفحة جديدة في اللوحة',
            'run' => [['shield:generate', ['--all' => true, '--panel' => 'admin']],
                ['db:seed', ['--class' => 'Modules\\System\\Database\\Seeders\\RolesSeeder', '--force' => true]]], 'confirm' => true],
        'helpcheck' => ['label' => 'فحص الشروحات', 'icon' => 'heroicon-o-light-bulb', 'color' => 'gray',
            'desc' => 'help:check — أي ⓘ في الكود مالوش شرح (والشروحات المكتوبة ومش مستخدمة)',
            'run' => [['help:check', ['--unused' => true]]]],
        'stock' => ['label' => 'فحص المخزون', 'icon' => 'heroicon-o-scale', 'color' => 'gray',
            'desc' => 'stock:selftest + stock:rebuild — الحسابات صح؟ والرصيد مطابق للدفتر؟ (بيصلّح الفروق)',
            'run' => [['stock:selftest', []], ['stock:rebuild', []]]],
        'queue' => ['label' => 'شغّل الطابور دلوقتي', 'icon' => 'heroicon-o-play', 'color' => 'gray',
            'desc' => 'الصور الصغيرة والإيميلات المستنية — من غير ما تستنى الـ cron',
            'run' => [['queue:work', ['--stop-when-empty' => true, '--max-time' => 50, '--tries' => 3, '--timeout' => 45]]]],
        'retry' => ['label' => 'إعادة المهام الفاشلة', 'icon' => 'heroicon-o-arrow-path', 'color' => 'gray',
            'desc' => 'queue:retry all — بعد ما تحل سبب الفشل',
            'run' => [['queue:retry', ['id' => ['all']]]]],
        'storage' => ['label' => 'إصلاح لينك الصور', 'icon' => 'heroicon-o-photo', 'color' => 'gray',
            'desc' => 'storage:link — لو الصور مش ظاهرة في الموقع',
            'run' => [['storage:link', ['--force' => true]]], 'confirm' => true],
    ];

    /** FIX-135: أوامر الموديولات متسجلة في الترمينال بس — من اللوحة لازم تتسجل قبل التشغيل وإلا "does not exist" */
    public const CLASSES = [
        'log:errors' => \Modules\System\Console\LastErrorsCommand::class,
        'help:sync' => \Modules\System\Console\SyncHelpCommand::class,
        'texts:sync' => \Modules\System\Console\SyncTextsCommand::class,
        'help:check' => \Modules\System\Console\HelpCheckCommand::class,
        'stock:selftest' => 'Modules\\Stock\\Console\\StockSelftestCommand',
        'stock:rebuild' => 'Modules\\Stock\\Console\\StockRebuildCommand',
    ];

    private static function ensureRegistered(string $name): void
    {
        $class = self::CLASSES[$name] ?? null;
        if ($class && class_exists($class) && ! array_key_exists($name, Artisan::all())) {
            app(\Illuminate\Contracts\Console\Kernel::class)->registerCommand(app($class));
        }
    }

    /** تشغيل مجموعة أوامر ← [ok, output] */
    public static function run(string $key): array
    {
        $cmd = self::COMMANDS[$key] ?? throw new RuntimeException('أمر مش معروف');
        @set_time_limit(300);
        $out = [];
        $ok = true;
        foreach ($cmd['run'] as [$name, $args]) {
            try {
                if ($name === 'storage:link') {
                    self::relinkStorage();
                }
                self::ensureRegistered($name);
                $code = Artisan::call($name, $args);
                $out[] = '$ ' . $name . "\n" . trim(Artisan::output());
                $ok = $ok && $code === 0;
            } catch (Throwable $e) {
                report($e);
                $out[] = '$ ' . $name . "\n✘ " . $e->getMessage();
                $ok = false;
                break;
            }
        }
        activity('system')->withProperties(['command' => $key, 'ok' => $ok])->log('الصيانة: ' . $cmd['label']);

        return [$ok, mb_substr(implode("\n\n", $out), 0, 6000)];
    }

    /** لينك الصور لو بايظ (بيشاور على مكان غلط) ← بيتشال الأول عشان storage:link يعمله صح */
    private static function relinkStorage(): void
    {
        $link = public_path('storage');
        if (is_link($link) && realpath($link) !== realpath(storage_path('app/public'))) {
            @unlink($link);
        }
    }

    // ───────────────────────────── الفحص

    /** @return list<array{label:string, ok:?bool, value:string, hint:?string}> — ok: true ✅ / false ❌ / null ⚠ */
    public static function checks(): array
    {
        $rows = [];

        // الـ cron (النبضة من routes/console.php كل دقيقة)
        $beat = Cache::get('system:scheduler_heartbeat');
        $file = storage_path('framework/scheduler-heartbeat');   // CLOSE-1: الكاش ممكن يتمسح ← الملف بيكمّل
        if (is_file($file) && (! $beat || filemtime($file) > Carbon::parse($beat)->getTimestamp())) {
            $beat = Carbon::createFromTimestamp(filemtime($file))->toIso8601String();
        }
        $ago = $beat ? Carbon::parse($beat)->diffInSeconds(now()) : null;
        $rows[] = ['label' => 'الـ cron (schedule:run)', 'ok' => $ago !== null && $ago < 180,
            'value' => $beat ? 'آخر نبضة من ' . Carbon::parse($beat)->diffForHumans() : 'مفيش نبضة خالص',
            'hint' => $ago !== null && $ago < 180 ? null : 'cPanel ← Cron Jobs: التوقيت لازم * * * * * (كل دقيقة)، والأمر: cd $HOME/' . basename(base_path()) . ' && TMPDIR=$HOME/tmp $HOME/bin/php artisan schedule:run >> /dev/null 2>&1'];

        // الطابور
        $jobs = rescue(fn () => DB::table('jobs')->count(), null, false);
        $failed = rescue(fn () => DB::table('failed_jobs')->count(), null, false);
        $rows[] = ['label' => 'الطابور', 'ok' => $jobs === null ? null : ($jobs < 50 && ! $failed ? true : ($failed ? false : null)),
            'value' => 'مستني: ' . ($jobs ?? '?') . ' · فشل: ' . ($failed ?? '?'),
            'hint' => $failed ? 'فيه مهام فشلت — شوف السبب في laravel.log وبعدين "إعادة المهام الفاشلة"' : ($jobs >= 50 ? 'مهام كتير مستنية — الـ cron شغال؟ أو "شغّل الطابور دلوقتي"' : null)];

        // لينك الصور
        $link = public_path('storage');
        $linkOk = is_link($link) && realpath($link) === realpath(storage_path('app/public'));
        $rows[] = ['label' => 'لينك الصور (public/storage)', 'ok' => $linkOk,
            'value' => is_link($link) ? '→ ' . readlink($link) : (file_exists($link) ? 'فولدر عادي مش لينك!' : 'مش موجود'),
            'hint' => $linkOk ? null : 'دوس "إصلاح لينك الصور"'];

        // ⚡ PERF-1: OPcache — من غيره PHP بيعيد قراية كل ملف مع كل طلب (اللوحة أبطأ 2-3 مرات)
        $oc = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;
        $rows[] = ['label' => 'سرعة اللوحة (OPcache)', 'ok' => ($oc['opcache_enabled'] ?? false) ? true : false,
            'value' => ($oc['opcache_enabled'] ?? false)
                ? 'شغّال · ' . round(($oc['memory_usage']['used_memory'] ?? 0) / 1048576) . 'MB · نسبة النجاح ' . round($oc['opcache_statistics']['opcache_hit_rate'] ?? 0) . '%'
                : 'مقفول',
            'hint' => ($oc['opcache_enabled'] ?? false) ? null : 'WHM ← MultiPHP INI Editor (أو cPanel ← Select PHP Version ← Options): opcache.enable=On · opcache.memory_consumption=256 · opcache.max_accelerated_files=20000 · opcache.validate_timestamps=On'];

        // البيئة
        $rows[] = ['label' => 'البيئة', 'ok' => ! (app()->isProduction() && config('app.debug')),
            'value' => 'APP_ENV=' . app()->environment() . ' · DEBUG=' . (config('app.debug') ? 'on' : 'off') . ' · ' . parse_url((string) config('app.url'), PHP_URL_HOST),
            'hint' => app()->isProduction() && config('app.debug') ? '⚠ الإنتاج لازم APP_DEBUG=false' : null];

        // PHP
        $mem = ini_get('memory_limit');
        $rows[] = ['label' => 'PHP', 'ok' => true, 'value' => PHP_VERSION . ' · ' . PHP_SAPI . ' · memory ' . $mem . ' · time ' . ini_get('max_execution_time') . 's', 'hint' => null];

        // .env
        $env = base_path('.env');
        $perm = is_file($env) ? substr(sprintf('%o', fileperms($env)), -3) : null;
        $rows[] = ['label' => 'صلاحيات .env', 'ok' => $perm === '600' ? true : null, 'value' => $perm ?? 'مش موجود',
            'hint' => $perm === '600' ? null : 'cPanel ← File Manager ← .env ← Permissions = 600'];

        // المساحة
        $free = @disk_free_space(base_path());
        $rows[] = ['label' => 'المساحة الفاضية', 'ok' => $free === false ? null : $free > 2 * 1024 ** 3,
            'value' => $free === false ? '?' : round($free / 1024 ** 3, 1) . ' GB', 'hint' => null];

        // النسخ الاحتياطي (STEP 21)
        $dir = dirname(base_path()) . '/backups/' . basename(base_path());
        $last = collect(glob($dir . '/*') ?: [])->map(fn ($f) => filemtime($f))->max();
        $rows[] = ['label' => 'آخر نسخة احتياطية', 'ok' => $last ? $last > time() - 36 * 3600 : null,
            'value' => $last ? Carbon::createFromTimestamp($last)->diffForHumans() : 'مفيش نسخ في ~/backups/' . basename(base_path()),
            'hint' => $last ? null : 'سطر cron النسخ (STEP 21) + ملف ~/.elkhodary-backup.cnf'];

        // FIX-124: النسخة على Google Drive (لو مفعّلة)
        $bs = rescue(fn () => app(\Modules\System\Settings\BackupSettings::class), null, false);
        if ($bs?->drive_enabled) {
            $okDrive = $bs->last_at && str_starts_with((string) $bs->last_status, '✔') && Carbon::parse($bs->last_at)->gt(now()->subHours(36));
            $rows[] = ['label' => 'النسخة على Google Drive', 'ok' => $okDrive,
                'value' => $bs->last_at ? Carbon::parse($bs->last_at)->diffForHumans() . ' · ' . $bs->last_status : 'لسه ما اترفعتش',
                'hint' => $okDrive ? null : 'النظام ← النسخ الاحتياطي ← "ارفع آخر نسخة دلوقتي" وشوف السبب'];
        }

        // الحماية (ModSecurity) — بتتعرف من آخر طلب Livewire اتمنع (حالة 404 من صايد الروابط)
        $blocked = Cache::get('system:livewire_blocked_at');
        $rows[] = ['label' => 'جدار الحماية (ModSecurity)', 'ok' => $blocked ? (Carbon::parse($blocked)->lt(now()->subDay()) ? true : false) : true,
            'value' => $blocked ? 'آخر طلب لوحة اتمنع: ' . Carbon::parse($blocked)->diffForHumans() : 'مفيش طلبات اتمنعت',
            'hint' => $blocked && Carbon::parse($blocked)->gt(now()->subDay()) ? 'WHM ← ModSecurity Tools ← Hits List: شوف رقم القاعدة وضيفه لسطر SecRuleRemoveById (05 #40)' : null];

        return $rows;
    }

    // ───────────────────────────── إعدادات السيرفر الضرورية (FIX-49)

    /**
     * الحاجات اللي لازم تتعمل على أي سيرفر/نسخة (dev أو الإنتاج أو سيرفر جديد) — بتظهر دايمًا في الصيانة جاهزة للنسخ،
     * بالمسارات الحقيقية للنسخة دي. المرجع: 03 §3.1ث · 05 #39 #40 #42.
     * @return list<array{title:string, where:string, code:?string, lang:string, why:string, ok:?bool}>
     */
    public static function essentials(): array
    {
        $dir = basename(base_path());
        $home = dirname(base_path());
        $checks = collect(self::checks())->keyBy('label');

        return [
            ['title' => '① سطر الـ cron (كل دقيقة)', 'where' => 'cPanel ← Cron Jobs ← Add New Cron Job — التوقيت كله نجوم: * * * * *',
                'code' => '* * * * * cd $HOME/' . $dir . ' && TMPDIR=$HOME/tmp $HOME/bin/php artisan schedule:run >> /dev/null 2>&1', 'lang' => 'bash',
                'why' => 'من غيره: الصور الصغيرة ما بتتعملش · الطابور بيتراكم · تحديث العربيات والمهام في الخلفية ما بتشتغلش · النسخ الاحتياطي. ⚠ لو الخانة الأولى اتكتب فيها 1 بدل * بيشتغل مرة كل ساعة بس (05 #39).',
                'ok' => $checks->get('الـ cron (schedule:run)')['ok'] ?? null],
            ['title' => '② جدار الحماية (ModSecurity) — استثناء Livewire', 'where' => 'WHM (روت) ← ModSecurity™ Tools ← Rules List ← Edit Rules ← آخر الملف ← Deploy and Restart Apache',
                'code' => "# elkhodary: Livewire (Filament) payloads trip CRS XSS rules — exclude on the Livewire endpoint only\n<LocationMatch \"^/livewire-[0-9a-f]+/update\">\n    SecRuleRemoveById 941130 941160\n</LocationMatch>", 'lang' => 'apache',
                'why' => 'من غيره: أزرار ونوافذ في اللوحة بتطلّع "حدث خطأ أثناء تحميل الصفحة" (404 من غير سطر في اللوج). مرة واحدة على السيرفر وبيغطّي كل الدومينات. لو ظهرت قاعدة جديدة في Hits List لرابط livewire- ← رقمها يتضاف في نفس السطر (05 #40).',
                'ok' => $checks->get('جدار الحماية (ModSecurity)')['ok'] ?? null],
            ['title' => '③ النسخ الاحتياطي اليومي', 'where' => 'cPanel ← Cron Jobs — سطر تاني (3:15 الصبح) + ملف ~/.elkhodary-backup.cnf بصلاحية 600 (انت بتكتب الباسورد فيه)',
                'code' => '15 3 * * * bash ' . $home . '/' . $dir . '/scripts/backup-db.sh >> ' . $home . '/backups/backup.log 2>&1', 'lang' => 'bash',
                'why' => 'القاعدة كل يوم + الملفات يوم الجمعة ← ~/backups/' . $dir . ' لـ 14 يوم. GitHub مش نسخة احتياطية (03 §20).',
                'ok' => $checks->get('آخر نسخة احتياطية')['ok'] ?? null],
            ['title' => '④ لينك الصور', 'where' => 'زرار "إصلاح لينك الصور" فوق — أو من الترمينال',
                'code' => 'php artisan storage:link', 'lang' => 'bash',
                'why' => 'بعد أي نقل أو clone جديد — من غيره الصور مش بتظهر في الموقع (05 #42).',
                'ok' => $checks->get('لينك الصور (public/storage)')['ok'] ?? null],
            ['title' => '⑤ حماية ملف .env', 'where' => 'cPanel ← File Manager ← .env ← Permissions',
                'code' => 'chmod 600 .env', 'lang' => 'bash',
                'why' => 'فيه باسوردات القاعدة والإيميل والمفاتيح — صاحب الحساب بس يقراه. وما يترفعش على GitHub أبدًا.',
                'ok' => $checks->get('صلاحيات .env')['ok'] ?? null],
            ['title' => '⑥ مراقبة الموقع (UptimeRobot) — FIX-124', 'where' => 'uptimerobot.com (مجاني) ← Add New Monitor ← النوع HTTP(s) ← كل 5 دقايق ← الرابط ده ← Alert: إيميلك أو تليجرام',
                'code' => self::healthUrl(), 'lang' => 'text',
                'why' => 'بيبعتلك رسالة لو الموقع وقع، أو القاعدة وقفت، أو الـ cron وقف، أو النسخة الاحتياطية اتأخرت (الرابط بيرجّع 503). الرابط فيه مفتاح سري — ما تنشروش.',
                'ok' => null],
        ];
    }

    // ───────────────────────────── FIX-124: رابط المراقبة

    public static function healthUrl(): string
    {
        $k = rescue(fn () => app(\Modules\System\Settings\BackupSettings::class)->health_key, null, false) ?: 'اعمل-migrate-الأول';

        return rtrim((string) config('app.url'), '/') . '/_health/' . $k;
    }

    /** الفحوصات المهمة للمراقبة: [label => ok] — null = مش معروف (مش فشل) */
    public static function health(): array
    {
        $db = rescue(fn () => \Illuminate\Support\Facades\DB::select('select 1') !== [], false, false);
        $c = collect(self::checks())->keyBy('label');
        $pick = fn (string $l) => $c->has($l) ? $c[$l]['ok'] : null;

        return array_filter([
            'database' => $db,
            'cron' => $pick('الـ cron (schedule:run)'),
            'backup' => $pick('آخر نسخة احتياطية'),
            'disk' => $pick('المساحة الفاضية'),
            'drive' => $pick('النسخة على Google Drive'),
        ], fn ($v) => $v !== null);
    }

    // ───────────────────────────── مفتاح GitHub (Deploy key)

    public const KEY_ALIAS = 'github-elkhodary-prod';

    public const KEY_FILE = 'github_elkhodary_prod';

    public static function sshDir(): string
    {
        return rtrim((string) (getenv('HOME') ?: dirname(base_path())), '/') . '/.ssh';
    }

    /** المفتاح العام لو موجود */
    public static function publicKey(): ?string
    {
        $pub = self::sshDir() . '/' . self::KEY_FILE . '.pub';

        return is_file($pub) ? trim((string) file_get_contents($pub)) : null;
    }

    public static function hasAlias(): bool
    {
        $cfg = self::sshDir() . '/config';

        return is_file($cfg) && preg_match('/^\s*Host\s+' . preg_quote(self::KEY_ALIAS, '/') . '\s*$/m', (string) file_get_contents($cfg));
    }

    /**
     * مفتاح ed25519 جديد لنسخة الإنتاج (للقراءة بس على GitHub) + سطر الـ alias في ~/.ssh/config.
     * المفتاح السري بيتكتب في ~/.ssh بصلاحية 600 وما بيتعرضش أبدًا. لو موجود ← بيرجّع العام زي ما هو (مش بيتكتب فوقه).
     */
    public static function generateDeployKey(): string
    {
        if ($pub = self::publicKey()) {
            self::ensureAlias();

            return $pub;
        }
        if (! function_exists('sodium_crypto_sign_seed_keypair')) {
            throw new RuntimeException('امتداد sodium مش متفعّل في PHP — اعمل المفتاح من الترمينال (03 §20)');
        }
        $dir = self::sshDir();
        if (! is_dir($dir) && ! @mkdir($dir, 0700, true)) {
            throw new RuntimeException('مش قادر أعمل فولدر ~/.ssh');
        }
        @chmod($dir, 0700);
        $file = $dir . '/' . self::KEY_FILE;
        if (is_file($file)) {
            throw new RuntimeException('فيه مفتاح سري موجود من غير .pub — ما اتلمسش. امسحه من File Manager لو مش محتاجه وجرّب تاني');
        }

        $comment = 'elkhodary-prod@' . (gethostname() ?: 'server');
        [$private, $public] = self::ed25519($comment);

        if (file_put_contents($file, $private, LOCK_EX) === false) {
            throw new RuntimeException('مش قادر أكتب المفتاح');
        }
        chmod($file, 0600);
        file_put_contents($file . '.pub', $public . "\n", LOCK_EX);
        chmod($file . '.pub', 0644);
        self::ensureAlias();
        activity('system')->log('الصيانة: مفتاح GitHub جديد لنسخة الإنتاج');

        return $public;
    }

    private static function ensureAlias(): void
    {
        if (self::hasAlias()) {
            return;
        }
        $cfg = self::sshDir() . '/config';
        $block = "\n# elkhodary production (read-only deploy key) — من لوحة الصيانة\nHost " . self::KEY_ALIAS . "\n    HostName github.com\n    User git\n    IdentityFile ~/.ssh/" . self::KEY_FILE . "\n    IdentitiesOnly yes\n";
        file_put_contents($cfg, $block, FILE_APPEND | LOCK_EX);
        @chmod($cfg, 0600);
    }

    /** ed25519 بصيغة OpenSSH (openssh-key-v1، من غير باسورد) — نفس اللي بيطلّعه ssh-keygen -t ed25519 -N "" */
    public static function ed25519(string $comment): array
    {
        $kp = sodium_crypto_sign_seed_keypair(random_bytes(SODIUM_CRYPTO_SIGN_SEEDBYTES));
        $pk = sodium_crypto_sign_publickey($kp);
        $sk = sodium_crypto_sign_secretkey($kp);   // 64 بايت = seed + public
        $s = fn (string $v) => pack('N', strlen($v)) . $v;

        $pubBlob = $s('ssh-ed25519') . $s($pk);
        $check = random_bytes(4);
        $priv = $check . $check . $s('ssh-ed25519') . $s($pk) . $s($sk) . $s($comment);
        for ($i = 1; strlen($priv) % 8; $i++) {
            $priv .= chr($i);
        }
        $body = 'openssh-key-v1' . "\0" . $s('none') . $s('none') . $s('') . pack('N', 1) . $s($pubBlob) . $s($priv);
        $pem = "-----BEGIN OPENSSH PRIVATE KEY-----\n" . chunk_split(base64_encode($body), 70, "\n") . "-----END OPENSSH PRIVATE KEY-----\n";
        sodium_memzero($sk);

        return [$pem, 'ssh-ed25519 ' . base64_encode($pubBlob) . ' ' . $comment];
    }
}
