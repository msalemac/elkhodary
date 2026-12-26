<?php

namespace Modules\Fleet\Support;

use Modules\Fleet\Models\FleetCompany;
use Modules\Fleet\Models\FleetJob;
use Modules\Fleet\Models\FleetRequest;
use Modules\Fleet\Models\FleetVehicle;
use Modules\System\Support\Demo;

/** 🧪 أسطول تجريبي: شركتين بعربياتهم وأسعارهم و40 شغلانة على 60 يوم + 3 طلبات */
final class FleetDemo
{
    public static function seed(?\Illuminate\Console\Command $cmd = null): void
    {
        $jobs = 0;
        foreach ([['تجريبي — شركة النقل السريع', 6, 10], ['تجريبي — توزيع القناة', 4, 5]] as [$name, $nv, $disc]) {
            $c = Demo::firstOrCreate(FleetCompany::class, ['name' => $name], [], ['contact_name' => 'أ. تجريبي', 'phone' => '01000000099', 'status' => 'active',
                'discount_pct' => $disc, 'payment_terms' => 'شهري', 'contract_starts' => now()->subMonths(3)->toDateString(), 'contract_ends' => now()->addMonths(9)->toDateString()]);
            $vs = [];
            for ($i = 1; $i <= $nv; $i++) {
                $vs[] = Demo::firstOrCreate(FleetVehicle::class, ['fleet_company_id' => $c->id, 'label' => 'هايس 2021 — عربية ' . $i], [],
                    ['plate' => 'ق س ' . (100 + $i), 'tire_size' => '195/R15C', 'is_active' => true]);
            }
            $works = [['ضبط زوايا', 350], ['ترصيص 4 عجل', 200], ['كاوتش 195/R15C', 2400], ['خرط طنابير', 300]];
            // D-4: أسعار التعاقد (كانت فاضية)
            foreach ($works as [$label, $price]) {
                Demo::firstOrCreate(\Modules\Fleet\Models\FleetPrice::class, ['fleet_company_id' => $c->id, 'label' => $label], [],
                    ['price' => round($price * (1 - $disc / 100)), 'note' => "بعد خصم {$disc}٪"]);
            }
            for ($k = 0; $k < 20; $k++) {
                [$w, $amt] = $works[$k % 4];
                Demo::create(FleetJob::class, ['fleet_company_id' => $c->id, 'fleet_vehicle_id' => $vs[$k % count($vs)]->id, 'work' => $w,
                    'done_at' => now()->subDays(($k * 3) % 60)->toDateString(), 'amount' => round($amt * (1 - $disc / 100)), 'odometer' => 40000 + $k * 900]);
                $jobs++;
            }
        }
        foreach (['تجريبي — شركة أدوية', 'تجريبي — مدارس خاصة', 'تجريبي — مقاولات'] as $k => $co) {
            Demo::firstOrCreate(FleetRequest::class, ['company' => $co], [], ['contact_name' => 'مسؤول تجريبي', 'phone' => '0111000000' . $k,
                'fleet_size' => [12, 8, 25][$k], 'needs' => ['alignment', 'tires'], 'status' => ['new', 'contacted', 'lost'][$k]]);
        }
        $cmd?->line("   شركتين + أسعار التعاقد + {$jobs} شغلانة + 3 طلبات (تجريبي)");
    }
}
