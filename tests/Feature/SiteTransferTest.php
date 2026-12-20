<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\System\Support\SiteTransfer;
use Tests\TestCase;

/** T-1: التصدير — ملف واحد فيه القاعدة وملف الوصف، والبصمات مظبوطة، ومفيش .env */
class SiteTransferTest extends TestCase
{
    use RefreshDatabase;

    private array $made = [];

    protected function setUp(): void
    {
        $db = (string) (getenv('DB_DATABASE') ?: ($_ENV['DB_DATABASE'] ?? ''));
        if ((getenv('DB_CONNECTION') ?: ($_ENV['DB_CONNECTION'] ?? '')) === 'mysql' && ! str_ends_with($db, '_test')) {
            $this->fail("قاعدة الاختبار لازم اسمها يخلص بـ _test — الحالية: {$db}");
        }
        parent::setUp();
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->made as $f) {
            @unlink($f);
        }
        // الاستيراد فيه DROP/CREATE (بيعمل commit لوحده) ← الكلاس اللي بعده يبدأ من قاعدة نضيفة
        \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
        parent::tearDown();
    }

    public function test_export_archive_is_complete_and_secret_free(): void
    {
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        DB::table('pages')->insert(['title' => "سطر\nجديد 'وعلامة'", 'slug' => 'x', 'content' => '<p>a;b</p>', 'is_published' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $this->artisan('site:export --db-only')->expectsOutputToContain('خلص')->assertSuccessful();
        $file = $this->made[] = collect(glob(base_path(SiteTransfer::DIR . '/elkhodary-export-*.tar.gz')))->sortByDesc(fn ($f) => filemtime($f))->first();
        $this->assertSame('600', substr(sprintf('%o', fileperms($file)), -3));

        $m = json_decode(file_get_contents("phar://{$file}/manifest.json"), true);
        $this->assertSame(DB::table('categories')->count(), $m['tables']['categories']);
        $this->assertSame(1, $m['tables']['pages']);
        $this->assertSame($m['sha256']['db.sql.gz'], hash('sha256', file_get_contents("phar://{$file}/db.sql.gz")));
        $this->assertFalse(file_exists("phar://{$file}/.env"));

        $sql = gzdecode(file_get_contents("phar://{$file}/db.sql.gz"));
        $this->assertStringContainsString('CREATE TABLE `categories`', $sql);
        $this->assertStringNotContainsString((string) config('database.connections.mysql.password') . "'@", $sql);
        $this->assertCount(count($m['tables']), array_filter(explode(SiteTransfer::SEP, $sql), fn ($s) => str_starts_with($s, 'CREATE TABLE')));
    }

    /** T-2: تصدير ← تغيير ← استيراد = رجع زي ما كان، والدومين اتبدّل، والملف الضارب بيترفض */
    public function test_round_trip_import_and_domain_replace(): void
    {
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        DB::table('settings')->updateOrInsert(['group' => 'general', 'name' => 'x_link'], ['payload' => json_encode('https://old.test/rims'), 'locked' => false]);
        DB::table('menu_items')->insert(['menu' => 'header', 'label' => 'جنوط', 'type' => 'url', 'url' => 'https://old.test/rims', 'is_visible' => 1, 'sort' => 1, 'created_at' => now(), 'updated_at' => now()]);
        config(['app.url' => 'https://old.test']);
        $file = $this->made[] = SiteTransfer::export(null, true);
        $cats = DB::table('categories')->count();

        DB::table('categories')->update(['name' => 'اتغيّر']);                          // "السيرفر الجديد" مختلف
        config(['app.url' => 'https://new.test']);

        $this->artisan('site:import', ['file' => $file])->expectsOutputToContain('فيها')->assertFailed();   // فيها بيانات من غير --force
        $this->artisan('site:import', ['file' => $file, '--force' => true])
            ->expectsConfirmation('هيتكتب في القاعدة "' . DB::connection()->getDatabaseName() . '" والملفات في storage/app — أكمّل؟', 'yes')
            ->expectsOutputToContain('النقل خلص')->assertSuccessful();
        foreach (glob(base_path(SiteTransfer::DIR . '/pre-import-*.tar.gz')) as $f) {
            $this->made[] = $f;
        }

        $this->assertSame($cats, DB::table('categories')->count());
        $this->assertSame(0, DB::table('categories')->where('name', 'اتغيّر')->count());
        $this->assertSame('https://new.test/rims', DB::table('menu_items')->where('label', 'جنوط')->value('url'));
        $this->assertSame('https://new.test/rims', json_decode(DB::table('settings')->where('name', 'x_link')->value('payload')));

        $bad = $this->made[] = base_path(SiteTransfer::DIR . '/bad.tar.gz');
        file_put_contents($bad, substr(file_get_contents($file), 0, 2000));
        $this->artisan('site:import', ['file' => $bad, '--force' => true])->expectsOutputToContain('الملف مش سليم')->assertFailed();
    }
}
