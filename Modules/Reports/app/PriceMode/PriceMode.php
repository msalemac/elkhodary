<?php

namespace Modules\Reports\PriceMode;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Modules\Reports\Models\PriceModeDevice;
use Modules\Reports\Models\PriceModePin;
use Modules\Reports\Settings\PriceModeSettings;

/**
 * 🔒 وضع الأسعار (R-4 — 04 §5.5)
 * - الدخول بالرمز بس (من غير اسم) ← بيتقارن بكل الرموز الفعّالة (Hash) — الرموز مش بتتكرر
 * - الغلط بيتعد على الجهاز/الـ IP: 5 = قفل 15 دقيقة + إشعار للمدير
 * - نجاح ← جلسة: كوكي pm_session (HttpOnly · Secure · SameSite=Strict · بتتمسح لما المتصفح يتقفل) + pm_until للعدّاد (مفيهاش أسرار)
 * - الأسعار مش في HTML الصفحة أبدًا: بتيجي من /price-mode/prices بس لو الجلسة سليمة — سعر البيع والمتاح بس
 */
final class PriceMode
{
    public const COOKIE = 'pm_session';

    public const UNTIL = 'pm_until';

    public const DEVICE = 'pm_device';

    public static function settings(): ?PriceModeSettings
    {
        return rescue(fn () => app(PriceModeSettings::class), null, false);
    }

    public static function enabled(): bool
    {
        return (bool) (self::settings()?->enabled);
    }

    /** الجهاز المتسجّل (من الكوكي المشفّرة) */
    public static function device(Request $r): ?PriceModeDevice
    {
        $token = (string) $r->cookie(self::DEVICE);
        if (strlen($token) < 32) {
            return null;
        }

        return rescue(fn () => PriceModeDevice::query()->where('token_hash', hash('sha256', $token))->whereNull('revoked_at')->first(), null, false);
    }

    /** مسموح من الجهاز/الشبكة دي؟ (لو حماية الأجهزة مفعّلة) */
    public static function deviceAllowed(Request $r): bool
    {
        $s = self::settings();
        if (! $s?->restrict_devices) {
            return true;
        }
        if (self::device($r)) {
            return true;
        }
        $ip = (string) $r->ip();
        foreach ((array) $s->allowed_ips as $allowed) {
            $allowed = trim((string) $allowed);
            if ($allowed !== '' && \Symfony\Component\HttpFoundation\IpUtils::checkIp($ip, $allowed)) {
                return true;
            }
        }

        return false;
    }

    private static function limiterKey(Request $r): string
    {
        $dev = self::device($r);

        return 'pm-pin:' . ($dev ? 'd' . $dev->id : sha1((string) $r->ip()));
    }

    /** ثواني القفل الباقية (0 = مش مقفول) */
    public static function lockedFor(Request $r): int
    {
        $s = self::settings();

        return RateLimiter::tooManyAttempts(self::limiterKey($r), max(1, (int) ($s?->max_attempts ?: 5))) ? RateLimiter::availableIn(self::limiterKey($r)) : 0;
    }

    private static function attempt(Request $r, bool $ok, ?int $userId, string $note): void
    {
        rescue(fn () => DB::table('price_mode_attempts')->insert(['success' => $ok, 'user_id' => $userId, 'device_id' => self::device($r)?->id,
            'ip' => $r->ip(), 'note' => $note, 'created_at' => now()]), report: false);
    }

    /**
     * محاولة دخول ← ['ok' => bool, 'error' => '…', 'minutes' => n]
     * بيحط الكوكيز في الـ response اللي بعده (Cookie::queue)
     */
    public static function start(Request $r, string $pin): array
    {
        $s = self::settings();
        if (! $s?->enabled) {
            self::attempt($r, false, null, 'disabled');

            return ['ok' => false, 'error' => 'وضع الأسعار مقفول حاليًا.'];
        }
        if (! self::deviceAllowed($r)) {
            self::attempt($r, false, null, 'device');

            return ['ok' => false, 'error' => 'الجهاز ده مش من أجهزة المعرض.'];
        }
        if ($wait = self::lockedFor($r)) {
            self::attempt($r, false, null, 'locked');

            return ['ok' => false, 'error' => 'محاولات كتير غلط — جرّب تاني بعد ' . max(1, (int) ceil($wait / 60)) . ' دقيقة.'];
        }

        $pin = preg_replace('/\D/', '', $pin);
        $match = null;
        if (strlen($pin) >= 4 && strlen($pin) <= 8) {
            foreach (PriceModePin::query()->where('is_active', true)->with('user')->get() as $row) {
                if ($row->user && ($row->user->is_active ?? true) && Hash::check($pin, $row->pin_hash)) {
                    $match = $row;
                    break;
                }
            }
        }

        if (! $match) {
            $max = max(1, (int) ($s->max_attempts ?: 5));
            RateLimiter::hit(self::limiterKey($r), max(1, (int) ($s->lock_minutes ?: 15)) * 60);
            self::attempt($r, false, null, 'wrong');
            if (RateLimiter::attempts(self::limiterKey($r)) === $max) {
                $dev = self::device($r);
                rescue(fn () => \Modules\Catalog\Support\StaffAlerts::send('View:ManagePriceMode', '🔒 وضع الأسعار اتقفل',
                    "{$max} محاولات غلط من " . ($dev ? 'جهاز "' . $dev->name . '"' : 'IP ' . $r->ip()) . ' — اتقفل ' . ((int) ($s->lock_minutes ?: 15)) . ' دقيقة.',
                    \Modules\Reports\Filament\Pages\ManagePriceMode::getUrl(), 'danger'), report: false);
            }
            $left = $max - RateLimiter::attempts(self::limiterKey($r));

            return ['ok' => false, 'error' => $left > 0 ? "الرمز غلط — باقي {$left} محاولة." : 'محاولات كتير غلط — اتقفل مؤقتًا.'];
        }

        RateLimiter::clear(self::limiterKey($r));
        $minutes = max(1, min(60, (int) ($s->minutes ?: 5)));
        $token = Str::random(64);
        $dev = self::device($r);
        DB::table('price_mode_sessions')->insert([
            'token_hash' => hash('sha256', $token), 'user_id' => $match->user_id, 'device_id' => $dev?->id, 'ip' => $r->ip(),
            'user_agent' => Str::limit((string) $r->userAgent(), 190, ''), 'expires_at' => now()->addMinutes($minutes), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $match->forceFill(['last_used_at' => now()])->saveQuietly();
        $dev?->forceFill(['last_seen_at' => now()])->saveQuietly();
        self::attempt($r, true, $match->user_id, 'ok');

        // كوكي الجلسة: من غير مدة = بتتمسح لما المتصفح يتقفل · السيرفر بيقفلها بعد المدة كمان
        Cookie::queue(cookie(self::COOKIE, $token, 0, '/', null, $r->isSecure() || app()->isProduction(), true, false, 'strict'));
        Cookie::queue(cookie(self::UNTIL, (string) now()->addMinutes($minutes)->getTimestamp(), 0, '/', null, $r->isSecure() || app()->isProduction(), false, false, 'strict'));

        return ['ok' => true, 'minutes' => $minutes, 'name' => $match->user->name];
    }

    /** الجلسة السليمة (أو null) */
    public static function session(Request $r): ?object
    {
        if (! self::enabled()) {
            return null;
        }
        $token = (string) $r->cookie(self::COOKIE);
        if (strlen($token) !== 64 || ! self::deviceAllowed($r)) {
            return null;
        }

        return rescue(fn () => DB::table('price_mode_sessions as s')->join('price_mode_pins as p', 'p.user_id', '=', 's.user_id')
            ->where('s.token_hash', hash('sha256', $token))->whereNull('s.ended_at')->where('s.expires_at', '>', now())->where('p.is_active', true)
            ->first(['s.id', 's.user_id', 's.expires_at']), null, false);
    }

    public static function end(Request $r, string $reason = 'exit'): void
    {
        $token = (string) $r->cookie(self::COOKIE);
        if (strlen($token) === 64) {
            rescue(fn () => DB::table('price_mode_sessions')->where('token_hash', hash('sha256', $token))->whereNull('ended_at')
                ->update(['ended_at' => now(), 'end_reason' => $reason, 'updated_at' => now()]), report: false);
        }
        Cookie::queue(Cookie::forget(self::COOKIE));
        Cookie::queue(Cookie::forget(self::UNTIL));
    }

    /**
     * أسعار أصناف بالكود ← [code => ['price' => …, 'avail' => …, 'variants' => n]] — سعر البيع والمتاح بس (أبدًا تكلفة/ربح/أقل سعر)
     * @param list<string> $codes
     */
    public static function prices(object $session, array $codes): array
    {
        $codes = array_slice(array_values(array_unique(array_filter(array_map(fn ($c) => strtoupper(trim((string) $c)), $codes),
            fn ($c) => (bool) preg_match('/^[A-Z]{1,5}-\d{1,7}$/', $c)))), 0, 80);
        if (! $codes) {
            return [];
        }
        $rows = DB::table('items as i')->join('item_variants as v', 'v.item_id', '=', 'i.id')
            ->whereIn('i.code', $codes)->whereNull('i.deleted_at')->whereNull('v.deleted_at')->where('v.is_visible', true)
            ->whereIn('i.status', ['available', 'reserved', 'sold'])
            ->get(['i.id', 'i.code', 'i.status', 'v.sku', 'v.sale_price', 'v.stock_qty', 'v.reserved_qty']);
        $out = [];
        // F-84: أقصى خصم وأقل سعر (للموظف بس — نفس الحساب اللي شاشة البيعة بتمنع بيه)
        $pct = class_exists(\Modules\Catalog\Support\PriceFloor::class) ? \Modules\Catalog\Support\PriceFloor::percents($rows->pluck('id')->unique()->all()) : [];
        foreach ($rows->groupBy('code') as $code => $vs) {
            $prices = $vs->pluck('sale_price')->filter(fn ($p) => $p !== null)->map(fn ($p) => (float) $p);
            $disc = (float) ($pct[$vs->first()->id] ?? 0);
            $min = $prices->isEmpty() ? null : \Modules\Catalog\Support\PriceFloor::min($prices->min(), $disc);
            $out[$code] = [
                'disc' => $disc,
                'min' => $min,
                'price' => $prices->isEmpty() ? null : ($prices->min() == $prices->max() ? $prices->min() : [$prices->min(), $prices->max()]),
                'avail' => round((float) $vs->sum(fn ($v) => max(0, (float) $v->stock_qty - (float) ($v->reserved_qty ?? 0))), 3),
                'variants' => $vs->count(),
                'status' => $vs->first()->status,
            ];
            rescue(fn () => DB::table('price_mode_views')->insertOrIgnore(['session_id' => $session->id, 'user_id' => $session->user_id,
                'item_id' => $vs->first()->id, 'created_at' => now()]), report: false);
        }
        rescue(fn () => DB::table('price_mode_sessions')->where('id', $session->id)->update(['views' => DB::raw('(SELECT COUNT(*) FROM price_mode_views WHERE session_id = ' . (int) $session->id . ')')]), report: false);

        return $out;
    }

    /** الرمز مستخدم عند موظف تاني؟ (الرموز لازم تختلف عشان الدخول من غير اسم) */
    public static function pinTaken(string $pin, ?int $exceptUserId = null): bool
    {
        foreach (PriceModePin::query()->when($exceptUserId, fn ($q) => $q->where('user_id', '!=', $exceptUserId))->get(['pin_hash']) as $row) {
            if (Hash::check($pin, $row->pin_hash)) {
                return true;
            }
        }

        return false;
    }

    /** رموز سهلة التخمين */
    public static function weak(string $pin): bool
    {
        return (bool) preg_match('/^(\d)\1+$/', $pin) || str_contains('0123456789012', $pin) || str_contains('9876543210987', $pin);
    }
}
