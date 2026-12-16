<?php

namespace Modules\Visits\Support;

use Modules\Catalog\Support\TireMath;
use Modules\Visits\Models\CustomerCar;
use Modules\Visits\Settings\VisitsSettings;

/**
 * 🔁 تغذية "اختار لعربيتك" من سجل العربيات (V-2):
 * عربية عميل مربوطة ببيانات العربيات + مقاسها متعلّم "ده الأصلي" ← بيكمّل الفاضي بس في العربية (المقاس + قطر الجنط) ويقفلها 🔒.
 * عمره ما بيكتب فوق مقاس موجود.
 */
final class FitmentFeed
{
    public static function on(): bool
    {
        return (bool) (VisitsSettings::get()?->feed_fitment ?? false);
    }

    /** @return bool اتكمّل حاجة؟ */
    public static function fromCar(CustomerCar $c): bool
    {
        if (! $c->tire_is_oe || ! $c->car_id || ! $c->tire_size || ! ($p = TireMath::parseSize($c->tire_size))) {
            return false;
        }
        $car = $c->car()->first();
        if (! $car) {
            return false;
        }
        $set = [];
        if (empty($car->tire_sizes)) {
            $set['tire_sizes'] = [$c->tire_size];
        }
        if (empty($car->rim_sizes)) {
            $set['rim_sizes'] = [(int) $p[2]];
        }
        if (! $set) {
            return false;
        }
        $car->forceFill($set + ['is_locked' => true])->save();
        rescue(fn () => activity('fitment')->causedBy(auth()->user())->performedOn($car)
            ->withProperties(['from' => 'customer_car', 'customer_car_id' => $c->id] + $set)->log('مقاس من سجل العربيات: ' . $c->tire_size), report: false);

        return true;
    }

    /** كل العربيات المتعلّمة "الأصلي" @return int عدد عربيات "اختار لعربيتك" اللي اتكمّلت */
    public static function all(): int
    {
        $n = 0;
        CustomerCar::query()->where('tire_is_oe', true)->whereNotNull('car_id')->whereNotNull('tire_size')
            ->chunkById(200, function ($cars) use (&$n) {
                foreach ($cars as $c) {
                    $n += (int) self::fromCar($c);
                }
            });

        return $n;
    }
}
