<?php

namespace Modules\Reports\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Reports\Models\PriceModeDevice;
use Modules\Reports\PriceMode\PriceMode;

/** 🔒 وضع الأسعار (R-4): صفحة الرمز · دخول · خروج · الأسعار (JSON) · تسجيل جهاز معرض (من اللوحة) */
class PriceModeController
{
    private function noStore($response)
    {
        return $response->header('Cache-Control', 'private, no-store, max-age=0')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function form(Request $r)
    {
        abort_unless(PriceMode::enabled(), 404);
        $back = $this->back($r);

        return $this->noStore(response()->view('reports::price-mode.pin', [
            'error' => session('pm_error'), 'back' => $back, 'active' => (bool) PriceMode::session($r),
            'locked' => PriceMode::lockedFor($r), 'device' => PriceMode::deviceAllowed($r),
        ]));
    }

    public function start(Request $r)
    {
        abort_unless(PriceMode::enabled(), 404);
        $r->validate(['pin' => ['required', 'string', 'max:12']]);
        $res = PriceMode::start($r, (string) $r->input('pin'));
        if (! $res['ok']) {
            return back()->with('pm_error', $res['error']);
        }

        return redirect()->to($this->back($r))->with('pm_hello', $res['name']);
    }

    public function end(Request $r)
    {
        PriceMode::end($r, $r->query('why') === 'timeout' ? 'timeout' : 'exit');

        return $this->noStore(redirect()->to($this->back($r)));
    }

    public function prices(Request $r)
    {
        $s = PriceMode::session($r);
        if (! $s) {
            return $this->noStore(response()->json(['ok' => false], 401));
        }
        $codes = explode(',', (string) $r->query('codes', ''));

        return $this->noStore(response()->json(['ok' => true, 'until' => strtotime((string) $s->expires_at), 'items' => PriceMode::prices($s, $codes)]));
    }

    /** تسجيل الجهاز ده كجهاز معرض — من اللوحة (مدير) */
    public function register(Request $r)
    {
        $u = auth()->user();
        abort_unless($u && (\Modules\Reports\Filament\Pages\ManagePriceMode::canAccess()), 403);
        $name = Str::limit(trim((string) $r->query('name', 'جهاز المعرض')), 70, '') ?: 'جهاز المعرض';
        $token = Str::random(64);
        PriceModeDevice::create(['name' => $name, 'token_hash' => hash('sha256', $token), 'user_agent' => Str::limit((string) $r->userAgent(), 190, ''),
            'last_seen_at' => now(), 'created_by' => $u->id]);
        rescue(fn () => activity('price_mode')->causedBy($u)->log('تسجيل جهاز معرض: ' . $name), report: false);
        // سنتين — مشفّرة (Laravel) و HttpOnly
        $cookie = cookie(PriceMode::DEVICE, $token, 60 * 24 * 730, '/', null, $r->isSecure() || app()->isProduction(), true, false, 'lax');

        return redirect()->to(\Modules\Reports\Filament\Pages\ManagePriceMode::getUrl())->withCookie($cookie)
            ->with('pm_registered', $name);
    }

    private function back(Request $r): string
    {
        $b = (string) ($r->input('back') ?: $r->query('back') ?: '/');

        return str_starts_with($b, '/') && ! str_starts_with($b, '//') && ! str_starts_with($b, '/admin') ? $b : '/';
    }
}
