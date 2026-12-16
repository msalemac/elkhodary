<?php

namespace Modules\Visits\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Modules\Visits\Models\Visit;
use Modules\Visits\Settings\VisitsSettings;
use Modules\Visits\Support\Readings;

/**
 * 🧾 /r/{token} (V-1): تقرير الزيارة للعميل — العربية، الخدمات، قراءات Hunter قبل/بعد، الملاحظة، الضبط الجاي، الملفات.
 * ⛔ من غير أسعار ولا ملاحظات داخلية ولا اسم الموظف اللي سجّل · noindex · مقفول = 404.
 */
class VisitReportController
{
    private function visit(string $token): Visit
    {
        abort_unless(VisitsSettings::on(), 404);

        return Visit::query()->with(['car.make', 'customer', 'services'])->where('token', $token)->firstOrFail();
    }

    public function show(string $token)
    {
        $v = $this->visit($token);
        $s = VisitsSettings::get();
        $files = collect((array) $v->files)->values()->map(fn ($path, $i) => [
            'name' => str_ends_with(strtolower($path), '.pdf') ? 'تقرير جهاز Hunter (PDF)' : 'صورة ' . ($i + 1),
            'url' => route('visits.report.file', ['token' => $v->token, 'i' => $i]),
            'img' => ! str_ends_with(strtolower($path), '.pdf'),
        ]);

        return response()->view('site.visits.report', [
            'v' => $v, 's' => $s, 'files' => $files,
            'readings' => $s?->show_readings ? Readings::rows($v->readings) : [],
            'review' => rescue(fn () => app(\Modules\System\Settings\StoreSettings::class)->review_url, null, false),
        ])->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function file(string $token, int $i)
    {
        $v = $this->visit($token);
        $path = array_values((array) $v->files)[$i] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);
    }
}
