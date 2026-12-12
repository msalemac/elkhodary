<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\Models\FitmentWatch;

/**
 * 📊 أشهر الموديلات في السوق المصري (STEP 24 — 01 §9.8 #6) — نقطة بداية، والقائمة بتتعدّل من اللوحة.
 * آمن تشغّله أكتر من مرة (ما بيكرّرش).
 *   php artisan db:seed --class="Modules\Catalog\Database\Seeders\FitmentWatchSeeder"
 */
class FitmentWatchSeeder extends Seeder
{
    public function run(): void
    {
        // [ماركة المصدر, كلمة الموديل, الاسم بالعربي, من سنة]
        $rows = [
            ['Hyundai', 'Elantra', 'هيونداي إلنترا', 2008], ['Hyundai', 'Accent', 'هيونداي أكسنت', 2006], ['Hyundai', 'Verna', 'هيونداي فيرنا', 2008],
            ['Hyundai', 'Tucson', 'هيونداي توسان', 2010], ['Hyundai', 'i10', 'هيونداي i10', 2010], ['Hyundai', 'i20', 'هيونداي i20', 2012],
            ['Kia', 'Cerato', 'كيا سيراتو', 2009], ['Kia', 'Rio', 'كيا ريو', 2011], ['Kia', 'Sportage', 'كيا سبورتاج', 2010], ['Kia', 'Picanto', 'كيا بيكانتو', 2011],
            ['Nissan', 'Sunny', 'نيسان صني', 2011], ['Nissan', 'Sentra', 'نيسان سنترا', 2013], ['Nissan', 'Qashqai', 'نيسان قشقاي', 2014],
            ['Toyota', 'Corolla', 'تويوتا كورولا', 2008], ['Toyota', 'Yaris', 'تويوتا ياريس', 2010], ['Toyota', 'Fortuner', 'تويوتا فورتشنر', 2012],
            ['Toyota', 'Hilux', 'تويوتا هايلكس', 2012], ['Toyota', 'C-HR', 'تويوتا C-HR', 2018],
            ['Chevrolet', 'Optra', 'شيفروليه أوبترا', 2008], ['Chevrolet', 'Lanos', 'شيفروليه لانوس', 2005], ['Chevrolet', 'Aveo', 'شيفروليه أفيو', 2008],
            ['Chevrolet', 'Cruze', 'شيفروليه كروز', 2010],
            ['Renault', 'Logan', 'رينو لوجان', 2008], ['Renault', 'Sandero', 'رينو سانديرو', 2010], ['Renault', 'Duster', 'رينو داستر', 2012], ['Renault', 'Megane', 'رينو ميجان', 2010],
            ['Peugeot', '301', 'بيجو 301', 2013], ['Peugeot', '3008', 'بيجو 3008', 2017], ['Peugeot', '2008', 'بيجو 2008', 2014], ['Peugeot', '508', 'بيجو 508', 2012],
            ['Skoda', 'Octavia', 'سكودا أوكتافيا', 2008], ['Skoda', 'Fabia', 'سكودا فابيا', 2008], ['Skoda', 'Kodiaq', 'سكودا كودياك', 2017],
            ['Mitsubishi', 'Lancer', 'ميتسوبيشي لانسر', 2008], ['Mitsubishi', 'Attrage', 'ميتسوبيشي أتراج', 2014], ['Mitsubishi', 'Pajero', 'ميتسوبيشي باجيرو', 2008],
            ['Chery', 'Tiggo', 'شيري تيجو', 2014], ['Chery', 'Arrizo', 'شيري أريزو', 2016],
            ['Geely', 'Emgrand', 'جيلي إمجراند', 2012], ['Geely', 'Coolray', 'جيلي كولراي', 2020],
            ['BYD', 'F3', 'بي واي دي F3', 2008], ['MG', 'MG 5', 'إم جي 5', 2019], ['MG', 'ZS', 'إم جي ZS', 2018], ['MG', 'RX5', 'إم جي RX5', 2019],
            ['Fiat', 'Tipo', 'فيات تيبو', 2016], ['Fiat', '128', 'فيات 128', 1990],
            ['Volkswagen', 'Passat', 'فولكس فاجن باسات', 2008], ['Volkswagen', 'Golf', 'فولكس فاجن جولف', 2008], ['Volkswagen', 'Jetta', 'فولكس فاجن جيتا', 2010],
            ['Opel', 'Astra', 'أوبل أسترا', 2010], ['Honda', 'Civic', 'هوندا سيفيك', 2008], ['Suzuki', 'Swift', 'سوزوكي سويفت', 2010],
            ['Mercedes-Benz', 'C-Class', 'مرسيدس C', 2008], ['Mercedes-Benz', 'E-Class', 'مرسيدس E', 2008], ['BMW', '3 Series', 'بي إم دبليو الفئة 3', 2008],
            ['Jeep', 'Cherokee', 'جيب شيروكي', 2014], ['Mazda', '3', 'مازدا 3', 2010],
        ];
        $n = 0;
        foreach ($rows as $i => [$make, $model, $ar, $from]) {
            $w = FitmentWatch::firstOrCreate(['make' => $make, 'model' => $model], ['label_ar' => $ar, 'year_from' => $from, 'sort_order' => $i + 1, 'is_active' => true]);
            $n += (int) $w->wasRecentlyCreated;
        }
        $this->command?->info("✔ قائمة عربيات مصر: اتضاف {$n} (الإجمالي " . FitmentWatch::count() . ')');
    }
}
