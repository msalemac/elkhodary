<?php

namespace Modules\Reports\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\System\Support\Demo;

/** 🧪 بيانات تجريبية للتقارير: price_mode (R-4) — جلسات ومشاهدات ومحاولات غلط على آخر 30 يوم (من غير رموز حقيقية) */
final class ReportsDemo
{
    public static function priceMode(?\Illuminate\Console\Command $cmd = null): void
    {
        $users = DB::table('users')->where('is_active', true)->orderBy('id')->limit(3)->pluck('id')->all();
        $items = DB::table('items')->whereIn('status', ['available', 'reserved', 'sold'])->inRandomOrder()->limit(15)->pluck('id')->all();
        if (! $users || ! $items) {
            $cmd?->warn('   محتاج مستخدمين وأصناف منشورة الأول (demo:seed)');

            return;
        }
        $sessions = $views = $attempts = [];
        for ($i = 0; $i < 24; $i++) {
            $at = now()->subDays(random_int(0, 29))->setTime(random_int(10, 21), random_int(0, 59));
            $sid = DB::table('price_mode_sessions')->insertGetId([
                'token_hash' => hash('sha256', 'demo-' . Str::random(40)), 'user_id' => $users[$i % count($users)], 'ip' => '10.0.0.' . random_int(2, 30),
                'user_agent' => 'تجريبي', 'expires_at' => $at->copy()->addMinutes(5), 'ended_at' => $at->copy()->addMinutes(random_int(1, 5)),
                'end_reason' => random_int(0, 2) ? 'exit' : 'timeout', 'views' => 0, 'created_at' => $at, 'updated_at' => $at,
            ]);
            $sessions[] = $sid;
            $pick = array_slice($items, random_int(0, max(0, count($items) - 4)), random_int(1, 4));
            foreach ($pick as $item) {
                $views[] = DB::table('price_mode_views')->insertGetId(['session_id' => $sid, 'user_id' => $users[$i % count($users)], 'item_id' => $item, 'created_at' => $at]);
            }
            DB::table('price_mode_sessions')->where('id', $sid)->update(['views' => count($pick)]);
            $attempts[] = DB::table('price_mode_attempts')->insertGetId(['success' => true, 'user_id' => $users[$i % count($users)], 'ip' => '10.0.0.5', 'note' => 'ok', 'created_at' => $at]);
        }
        for ($i = 0; $i < 7; $i++) {
            $attempts[] = DB::table('price_mode_attempts')->insertGetId(['success' => false, 'ip' => '41.33.' . random_int(1, 200) . '.' . random_int(1, 200),
                'note' => $i === 6 ? 'locked' : 'wrong', 'created_at' => now()->subDays(random_int(0, 20))]);
        }
        Demo::rows('price_mode_views', $views);
        Demo::rows('price_mode_attempts', $attempts);
        Demo::rows('price_mode_sessions', $sessions);
        $cmd?->line('   24 دخول + ' . count($views) . ' مشاهدة + 7 محاولات غلط (تجريبي)');
    }
}
