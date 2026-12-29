<?php

namespace Modules\System\Http\Controllers;

use Modules\System\Settings\BackupSettings;
use Modules\System\Support\Maintenance;

/** FIX-124: رابط المراقبة — 200 لو كله تمام · 503 لو فيه فحص واقع (UptimeRobot بينبّهك) · المفتاح غلط = 404 */
class HealthController
{
    public function __invoke(string $key)
    {
        $real = (string) rescue(fn () => app(BackupSettings::class)->health_key, '', false);
        abort_unless($real !== '' && hash_equals($real, $key), 404);
        $checks = Maintenance::health();
        $ok = ! in_array(false, $checks, true);

        return response()->json(['ok' => $ok, 'checks' => $checks, 'at' => now()->toIso8601String()], $ok ? 200 : 503)
            ->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex');
    }
}
