<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\System\Settings\BackupSettings;
use Tests\TestCase;

/** FIX-124: رابط المراقبة — مفتاح غلط 404 · صح = JSON بالفحوصات (200 أو 503) */
class Fix124HealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_needs_key_and_reports_checks(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'));
        $key = app(BackupSettings::class)->health_key;
        $this->assertSame(32, strlen((string) $key));

        $this->get('/_health/wrongwrongwrongwrong')->assertNotFound();
        $r = $this->get('/_health/' . $key);
        $this->assertContains($r->getStatusCode(), [200, 503]);
        $r->assertJsonPath('checks.database', true)->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame($r->json('ok'), $r->getStatusCode() === 200);
    }
}
