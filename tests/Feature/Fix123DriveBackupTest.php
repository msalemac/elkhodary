<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\System\Settings\BackupSettings;
use Modules\System\Support\DriveBackup;
use Tests\TestCase;

/** FIX-123: رفع آخر نسخة لـ Google Drive — توكن · فولدر · رفع على أجزاء · مسح الأقدم · الحالة */
class Fix123DriveBackupTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'));
        $this->dir = DriveBackup::dir();
        @mkdir($this->dir, 0700, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*-2099-*') ?: [] as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    public function test_not_linked_reports_clearly(): void
    {
        $this->assertStringStartsWith('✘', DriveBackup::run() ?: '');
        $this->assertStringStartsWith('✘', app(BackupSettings::class)->last_status);
    }

    public function test_uploads_latest_and_prunes_old(): void
    {
        file_put_contents($this->dir . '/db-2099-01-02_0315.sql.gz', str_repeat('x', 1000));
        touch($this->dir . '/db-2099-01-02_0315.sql.gz', time() + 3600);
        $s = app(BackupSettings::class);
        $s->google_client_id = 'cid';
        $s->google_client_secret = 'sec';
        $s->google_refresh_token = 'rt';
        $s->drive_keep = 1;
        $s->drive_files = false;
        $s->save();

        $uploaded = false;
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'at']),
            'www.googleapis.com/drive/v3/files?fields=id' => Http::response(['id' => 'FOLDER']),
            'www.googleapis.com/drive/v3/files/old1' => Http::response([], 204),
            'www.googleapis.com/drive/v3/files*' => function () use (&$uploaded) {
                return Http::response(['files' => ! $uploaded ? [['id' => 'old1', 'name' => 'db-2000-01-01_0315.sql.gz']]
                    : [['id' => 'new1', 'name' => 'db-2099-01-02_0315.sql.gz'], ['id' => 'old1', 'name' => 'db-2000-01-01_0315.sql.gz']]]);
            },
            'www.googleapis.com/upload/*' => Http::response([], 200, ['Location' => 'https://upload.example/session1']),
            'upload.example/*' => function () use (&$uploaded) {
                $uploaded = true;

                return Http::response(['id' => 'new1'], 200);
            },
        ]);

        $msg = DriveBackup::run();
        $this->assertStringStartsWith('✔', $msg, $msg);
        $this->assertStringContainsString('db-2099-01-02_0315.sql.gz', $msg);
        $this->assertStringContainsString('اتمسح 1', $msg);
        Http::assertSent(fn ($r) => $r->method() === 'PUT' && $r->header('Content-Range')[0] === 'bytes 0-999/1000');
        Http::assertSent(fn ($r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/old1'));
        $this->assertSame('FOLDER', app(BackupSettings::class)->drive_folder_id);
    }

    public function test_secrets_are_encrypted_at_rest(): void
    {
        $s = app(BackupSettings::class);
        $s->google_refresh_token = 'very-secret-token';
        $s->save();
        $raw = (string) \DB::table('settings')->where('group', 'backup')->where('name', 'google_refresh_token')->value('payload');
        $this->assertStringNotContainsString('very-secret-token', $raw);
    }
}
