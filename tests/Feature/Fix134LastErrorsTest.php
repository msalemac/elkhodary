<?php

namespace Tests\Feature;

use Modules\System\Console\LastErrorsCommand;
use Tests\TestCase;

/** FIX-134: زرار "آخر أخطاء الموقع" — الوقت والرسالة بس، الأحدث فوق، من غير الـ stack */
class Fix134LastErrorsTest extends TestCase
{
    public function test_reads_latest_errors_only(): void
    {
        $f = tempnam(sys_get_temp_dir(), 'log');
        file_put_contents($f, implode("\n", [
            '[2026-12-30 08:40:00] production.INFO: عادي',
            '[2026-12-30 08:46:43] production.ERROR: Tried saving settings X {"userId":1,"exception":"[object] secret stack"}',
            '#0 /home/x/vendor/file.php(12): trace',
            '[2026-12-30 08:47:01] production.ERROR: View [a.b] not found. {"exception":"..."}',
        ]));
        $e = LastErrorsCommand::errors($f);
        unlink($f);

        $this->assertSame(['[2026-12-30 08:47:01] View [a.b] not found.', '[2026-12-30 08:46:43] Tried saving settings X'], $e);
        $this->assertArrayHasKey('errors', \Modules\System\Support\Maintenance::COMMANDS);
        $this->artisan('log:errors')->assertSuccessful();
    }

    /** FIX-135: كل أمر من الموديولات في أزرار الصيانة ليه كلاس متسجل (من اللوحة مش بيتسجل لوحده) */
    public function test_panel_commands_are_mapped(): void
    {
        $m = \Modules\System\Support\Maintenance::class;
        foreach ($m::CLASSES as $name => $class) {
            if (class_exists($class)) {
                $this->assertSame($name, app($class)->getName());
            }
        }
        $vendor = ['optimize:clear', 'migrate', 'shield:generate', 'db:seed', 'queue:work', 'queue:retry', 'storage:link'];
        foreach ($m::COMMANDS as $c) {
            foreach ($c['run'] as [$name]) {
                $this->assertTrue(in_array($name, $vendor, true) || isset($m::CLASSES[$name]), "$name مش متسجل للوحة");
            }
        }
    }
}
