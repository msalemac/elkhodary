<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\System\Settings\SeoSettings;
use Modules\System\Support\Demo;
use Modules\System\Support\Site;

/**
 * 🚀 قائمة الإطلاق (STEP 21) — بتفحص النسخة دي جاهزة تتفتح للناس ولا لأ. ما بتغيّرش أي حاجة.
 *   php artisan app:launch-check
 * ✘ = لازم يتصلّح قبل الفتح (الأمر بيرجع خطأ) · ⚠ = يستحسن · ✔ = تمام.
 * 🔒 ما بتطبعش أي باسورد أو مفتاح — بتقول موجود ولا لأ بس.
 */
class LaunchCheckCommand extends Command
{
    protected $signature = 'app:launch-check {--dev : افحص نسخة التطوير (من غير شروط الإنتاج)}';

    protected $description = 'قائمة الإطلاق: البيئة والأمان والمحتوى والنسخ الاحتياطي';

    private array $rows = [];

    private int $fails = 0;

    public function handle(): int
    {
        $prod = ! $this->option('dev');

        // ── البيئة والأمان
        $this->section('البيئة والأمان');
        $this->check($prod ? app()->isProduction() : true, 'APP_ENV = production', 'APP_ENV = ' . app()->environment(), $prod);
        $this->check(! config('app.debug'), 'APP_DEBUG = false', 'APP_DEBUG مفتوح ← أي خطأ بيكشف تفاصيل السيرفر للناس', true);
        $this->check(filled(config('app.key')), 'APP_KEY موجود', 'APP_KEY فاضي ← php artisan key:generate (مرة واحدة بس في العمر)', true);
        $url = (string) config('app.url');
        $this->check(str_starts_with($url, 'https://'), "APP_URL = {$url}", "APP_URL لازم يبدأ بـ https:// (دلوقتي: {$url})", $prod);
        $env = base_path('.env');
        $perm = is_file($env) ? substr(sprintf('%o', fileperms($env)), -3) : null;
        $this->check($perm === '600', '.env صلاحياته 600', '.env صلاحياته ' . ($perm ?? 'مش موجود') . ' ← chmod 600 .env', true);
        $this->check(! $prod || (bool) config('session.secure'), 'الكوكيز آمنة (SESSION_SECURE_COOKIE=true)', 'SESSION_SECURE_COOKIE=true في .env', false);
        $this->check(! is_file(public_path('server-check.php')), 'فاحص السيرفر مش موجود في public', 'public/server-check.php موجود ← امسحه (rm public/server-check.php)', true);
        $this->check(! is_file(public_path('robots.txt')), 'robots.txt ديناميكي (مفيش ملف ثابت)', 'public/robots.txt موجود ← امسحه عشان robots الديناميكي يشتغل', false);
        $this->check(is_link(public_path('storage')) || is_dir(public_path('storage')), 'لينك الصور (storage:link)', 'php artisan storage:link', true);
        $this->check(is_writable(storage_path()) && is_writable(base_path('bootstrap/cache')), 'storage و bootstrap/cache قابلين للكتابة', 'chmod -R 775 storage bootstrap/cache', true);

        // ── قاعدة البيانات
        $this->section('قاعدة البيانات');
        $db = rescue(fn () => DB::connection()->getPdo() !== null, false, false);
        $this->check($db, 'الاتصال شغال', 'مفيش اتصال بالقاعدة ← راجع DB_* في .env', true);
        if ($db) {
            $pending = rescue(function () {
                $migrator = app('migrator');
                $files = $migrator->getMigrationFiles(array_merge([database_path('migrations')], $migrator->paths()));

                return count(array_diff(array_keys($files), $migrator->getRepository()->getRan()));
            }, null, false);
            $this->check($pending === 0, 'كل الجداول متنفّذة', 'فيه ' . ($pending ?? '?') . ' migration مستنية ← php artisan migrate --force', true);
            $this->check(! rescue(fn () => Demo::exists(), false, false), 'مفيش بيانات تجريبية', 'فيه بيانات تجريبية ← php artisan demo:clear --yes', $prod);
            $training = rescue(fn () => Schema::hasTable('items') ? DB::table('items')->where('is_training', true)->count() : 0, 0, false);
            $this->check($training === 0, 'مفيش أصناف تدريب', "{$training} صنف تدريب (مستخبيين عن الموقع، بس الأحسن تمسحهم)", false);
            $dev = rescue(fn () => DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->where('roles.name', 'developer')->count(), 0, false);
            $this->check($dev > 0, "حساب المطوّر موجود ({$dev})", 'مفيش حساب مطوّر ← php artisan app:create-developer', true);
        }

        // ── المحتوى
        $this->section('المحتوى');
        $site = rescue(fn () => Site::data(), [], false);
        $c = $site['contact'] ?? [];
        $this->check(! empty($c['phones']) || ! empty($c['whatsapp']), 'أرقام التواصل / الواتساب', 'مفيش ولا رقم ← الإعدادات ← التواصل', true);
        $this->check(filled($c['address'] ?? null), 'العنوان', 'العنوان فاضي ← الإعدادات ← التواصل', false);
        $this->check(! empty($c['hours']['list'] ?? []), 'مواعيد العمل', 'المواعيد فاضية ← الإعدادات ← التواصل', false);
        $this->check(filled($c['map_url'] ?? null) || filled($c['map_embed'] ?? null), 'الخريطة', 'رابط الخريطة فاضي', false);
        $this->check(filled($site['logo'] ?? null), 'اللوجو', 'مفيش لوجو ← المظهر ← الهوية', false);
        $home = rescue(fn () => Schema::hasTable('home_layouts') && DB::table('home_layouts')->where('is_published', true)->exists(), false, false);
        $this->check($home, 'فيه رئيسية منشورة', 'مفيش نسخة رئيسية منشورة ← المحتوى ← الرئيسية', false);
        $items = rescue(fn () => DB::table('items')->whereIn('status', ['available', 'reserved'])->where('is_training', false)->whereNull('deleted_at')->count(), 0, false);
        $this->check($items >= 10, "{$items} صنف ظاهر", "{$items} صنف ظاهر بس — الموقع هيبان فاضي (يستحسن 10 على الأقل)", false);
        $pages = rescue(fn () => DB::table('pages')->where('is_published', true)->count(), 0, false);
        $this->check($pages >= 3, "{$pages} صفحة منشورة", "{$pages} صفحة منشورة — راجع من نحن والخصوصية والشروط وانشرهم", false);
        $this->check(config('mail.default') !== 'log' && filled(config('mail.from.address')), 'الإيميل متظبط', 'MAIL_MAILER = ' . config('mail.default') . ' ← إيميلات إعادة الباسورد مش هتوصل', false);

        // ── السيو
        $this->section('السيو');
        $seo = rescue(fn () => app(SeoSettings::class), null, false);
        $this->check((bool) ($seo?->indexing_enabled), 'الأرشفة مفتوحة', 'الأرشفة مقفولة ← السيو والتتبع ← الأرشفة (افتحها يوم الإطلاق)', $prod);
        $this->check(filled($seo?->google_verification), 'تحقق Search Console', 'كود تحقق جوجل فاضي (بعد الإطلاق — docs/steps/STEP-20)', false);
        $this->check(Route::has('sitemap'), 'sitemap.xml', 'مفيش sitemap', false);

        // ── النسخ الاحتياطي
        $this->section('النسخ الاحتياطي');
        $dir = rtrim((string) env('BACKUP_DIR', ($_SERVER['HOME'] ?? getenv('HOME') ?: '') . '/backups/' . basename(base_path())), '/');
        $latest = collect(glob($dir . '/db-*.sql.gz') ?: [])->sortByDesc(fn ($f) => filemtime($f))->first();
        $age = $latest ? (int) round((time() - filemtime($latest)) / 3600) : null;
        $this->check($latest && $age <= 26, $latest ? 'آخر نسخة قاعدة من ' . $age . ' ساعة' : '', $latest ? "آخر نسخة من {$age} ساعة ← الـ cron شغال؟" : "مفيش نسخ في {$dir} ← scripts/backup-db.sh + cron", $prod);

        $this->newLine();
        $this->table(['', 'الفحص'], $this->rows);
        $this->newLine();
        if ($this->fails) {
            $this->error("✘ {$this->fails} حاجة لازم تتصلّح قبل الفتح.");

            return self::FAILURE;
        }
        $this->info('✔ مفيش موانع — راجع الـ ⚠ وبعدين افتح.');

        return self::SUCCESS;
    }

    private function section(string $title): void
    {
        $this->rows[] = ['', "<options=bold>── {$title}</>"];
    }

    /** $required = ✘ لو فشل، غير كده ⚠ */
    private function check(bool $ok, string $okText, string $failText, bool $required): void
    {
        if ($ok) {
            $this->rows[] = ['<fg=green>✔</>', $okText];

            return;
        }
        $this->rows[] = [$required ? '<fg=red>✘</>' : '<fg=yellow>⚠</>', $failText];
        if ($required) {
            $this->fails++;
        }
    }
}
