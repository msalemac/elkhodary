<?php

namespace Modules\Booking\Support;

use Modules\Booking\Models\Booking;
use Modules\Services\Models\Service;
use Modules\System\Support\Demo;

/** 🧪 8 طلبات حجز تجريبية: جديد · اتأكد · جه · ما جاش · اتلغى */
final class BookingDemo
{
    public static function seed(?\Illuminate\Console\Command $cmd = null): void
    {
        $svc = rescue(fn () => Service::query()->orderBy('id')->limit(4)->pluck('id')->all(), [], false);
        $rows = [[1, 'new', 'morning'], [1, 'new', null], [2, 'new', 'evening'], [0, 'confirmed', 'noon'], [1, 'confirmed', 'morning'],
            [-1, 'done', 'morning'], [-2, 'no_show', 'evening'], [3, 'cancelled', 'noon']];
        foreach ($rows as $i => [$day, $status, $period]) {
            $date = today()->addDays($day);
            // العميل تجريبي كمان (عشان demo:clear يمسحه)
            $c = Demo::firstOrCreate(\Modules\Catalog\Models\Customer::class, ['phone' => '0100000020' . $i], ['name' => 'تجريبي — حجز ' . ($i + 1), 'last_contact_at' => now()]);
            $b = Demo::firstOrCreate(Booking::class, ['phone' => '0100000020' . $i], [
                'customer_id' => $c->id, 'name' => 'تجريبي — حجز ' . ($i + 1), 'preferred_date' => $date, 'period' => $period, 'status' => $status,
                'model' => ['Elantra', 'Cerato', 'Corolla', 'Sunny'][$i % 4], 'year' => 2015 + $i,
                'confirmed_for' => in_array($status, ['confirmed', 'done', 'no_show'], true) ? $date->copy()->setTime(10 + $i, 0) : null,
                'notes' => $i === 0 ? 'العربية بتشد يمين (تجريبي).' : null, 'source' => $i % 3 ? 'site' : 'phone',
            ]);
            if ($svc && $b->wasRecentlyCreated) {
                $b->services()->sync(array_slice($svc, $i % 2, 2));
            }
        }
        $cmd?->line('   8 حجوزات (تجريبي)');
    }
}
