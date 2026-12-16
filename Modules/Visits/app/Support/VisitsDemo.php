<?php

namespace Modules\Visits\Support;

use Modules\Catalog\Models\CarMake;
use Modules\Catalog\Models\Customer;
use Modules\Services\Models\Service;
use Modules\System\Support\Demo;
use Modules\Visits\Models\CustomerCar;
use Modules\Visits\Models\Visit;

/** 🧪 سجل العربية: 4 عربيات و6 زيارات بقراءات Hunter (من غير ملفات) */
final class VisitsDemo
{
    public static function seed(?\Illuminate\Console\Command $cmd = null): void
    {
        $make = fn (string $n) => CarMake::query()->where('name', $n)->value('id');
        $cars = [
            ['01000000101', 'تجريبي — أحمد', 'Hyundai', 'Elantra', 2018, 'ع ص ب', '1234', '205/55R16', 16, 2],
            ['01000000102', 'تجريبي — محمود', 'Kia', 'Cerato', 2020, 'م ن ط', '4821', '225/45R17', 17, 2],
            ['01000000103', 'تجريبي — سارة', 'Toyota', 'Corolla', 2016, 'س ل', '772', '195/65R15', 15, 1],
            ['01000000104', 'تجريبي — كريم', 'Nissan', 'Sunny', 2019, 'ق ر', '9050', '185/65R15', 15, 1],
        ];
        $svc = rescue(fn () => Service::query()->where('name', 'like', '%زوايا%')->orWhere('name', 'like', '%ترصيص%')->pluck('id')->all(), [], false);
        $n = 0;
        foreach ($cars as $k => [$phone, $name, $mk, $model, $year, $pl, $pn, $tire, $rim, $visits]) {
            if (! ($makeId = $make($mk))) {
                continue;
            }
            $customer = Demo::firstOrCreate(Customer::class, ['phone' => $phone], ['name' => $name, 'governorate' => 'الإسماعيلية', 'last_contact_at' => now()]);
            $car = Demo::firstOrCreate(CustomerCar::class, ['customer_id' => $customer->id, 'model' => $model], [
                'car_make_id' => $makeId, 'year' => $year, 'plate_letters' => $pl, 'plate_numbers' => $pn, 'tire_size' => $tire, 'rim_diameter' => $rim, 'tire_is_oe' => $k < 2,
            ]);
            for ($i = $visits; $i >= 1; $i--) {
                $when = now()->subMonths($i * 3 + $k)->setTime(11 + $k, 30);
                $odo = 40000 + $k * 15000 + (3 - $i) * 5200;
                if (Visit::query()->where('customer_car_id', $car->id)->whereDate('visited_at', $when)->exists()) {
                    continue;
                }
                $v = Demo::create(Visit::class, [
                    'customer_car_id' => $car->id, 'visited_at' => $when, 'odometer' => $odo, 'technician' => 'تجريبي — أحمد',
                    'readings' => self::readings($k + $i),
                    'customer_notes' => 'الزوايا اتظبطت. يُفضّل تغيير الكاوتش الأمامي خلال 5000 كم (تجريبي).',
                    'internal_notes' => 'تجريبي — ملاحظة داخلية.',
                ]);
                if ($svc) {
                    $v->services()->syncWithoutDetaching($svc);
                }
                $n++;
            }
        }
        $cmd?->line("   {$n} زيارة (تجريبي)");
    }

    /** قراءات قبل (منحرفة) وبعد (في الحدود) */
    private static function readings(int $seed): array
    {
        mt_srand($seed);
        $b = $a = [];
        foreach (Readings::fields() as $f) {
            $k = $f['key'];
            $base = str_contains($k, 'caster') ? 4.5 : (str_contains($k, 'camber') ? -0.6 : 0.05);
            $b[$k] = round($base + (mt_rand(-90, 90) / 100), 2);
            $a[$k] = round($base + (mt_rand(-8, 8) / 100), 2);
        }
        mt_srand();

        return ['before' => $b, 'after' => $a];
    }
}
