<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\Models\CarSuggestion;
use Modules\Catalog\Models\FitmentWatch;

/**
 * 📋 جدول المقترحات (CARS-1) — بيانات من مواقع مقاسات عامة (أغلبها tirewheelguide.com، نسخة الشرق الأوسط لو موجودة).
 * دي "مقترحات" مش حقائق: كل سطر ليه رابط مصدره، و⚠️ = المصدر مش لسوق مصر أو فيه شك.
 * آمن تشغّله أكتر من مرة: السطر الموجود (حتى لو عدّلته) ما بيتلمسش.
 *   php artisan db:seed --class="Modules\Catalog\Database\Seeders\CarSuggestionsSeeder"
 */
class CarSuggestionsSeeder extends Seeder
{
    private const T = 'https://tirewheelguide.com/sizes/';

    public function run(): void
    {
        [$added, $refreshed] = self::sync();
        $this->command?->info("✔ جدول المقترحات: اتضاف {$added} · اتحدّث {$refreshed} (الإجمالي " . CarSuggestion::count() . ')');
    }

    /**
     * FIX-59: بيضيف السطور الجديدة، وبيحدّث السطور اللي لسه "مقترح" بس.
     * المعدّل منك / المتطبّق / المتخطّى ما بيتلمسش أبدًا.
     *
     * @return array{0:int,1:int} [اتضاف, اتحدّث]
     */
    public static function sync(): array
    {
        $T = self::T;
        // [ماركة, كلمة الموديل, الجيل, من, لحد, PCD, سنتر, صامولة, ET من, ET لحد, [المقاسات], رابط المصدر, ملاحظة, ⚠️]
        $rows = [
            ['Hyundai', 'Elantra', 'HD', 2008, 2010, '5x114.3', 67.1, 'M12x1.5', 46, 47, ['195/65R15', '205/55R16'], $T . 'hyundai/elantra/2008/', null, false],
            ['Hyundai', 'Elantra', 'MD', 2011, 2015, '5x114.3', 67.1, 'M12x1.5', 46, 53, ['195/65R15', '205/55R16', '215/45R17'], $T . 'hyundai/elantra/2013/', null, false],
            ['Hyundai', 'Elantra', 'AD', 2016, 2020, '5x114.3', 67.1, 'M12x1.5', 46, 55, ['195/65R15', '205/55R16', '225/45R17'], $T . 'hyundai/elantra/2018/', '16 و17 من tiresizes.com (سنين 2017–2020)', false],
            ['Hyundai', 'Elantra', 'CN7', 2021, null, '5x114.3', 67.1, 'M12x1.5', 42, 49, ['195/65R15', '205/55R16', '225/45R17'], $T . 'hyundai/elantra/2023/', null, false],
            ['Hyundai', 'Accent', 'MC', 2006, 2010, '4x100', 54.1, null, 39, 46, ['175/70R14'], $T . 'hyundai/accent/2008/', null, false],
            ['Hyundai', 'Accent', 'RB', 2011, 2017, '4x100', 54.1, 'M12x1.5', 39, 52, ['175/70R14', '185/60R15'], $T . 'hyundai/accent/2012/', '185/60R15 من صفحة فيرنا RB (نفس الشاسيه)', false],
            ['Hyundai', 'Accent', 'HC', 2018, null, '4x100', 54.1, 'M12x1.5', 45, 52, ['185/65R15'], $T . 'hyundai/accent/2020/', null, false],
            ['Hyundai', 'Verna', 'MC (مصر)', 2008, null, '4x100', 54.1, 'M12x1.5', 39, 46, ['175/70R14'], $T . 'hyundai/accent/2008/', 'فيرنا مصر مبنية على أكسنت MC — القيم من صفحة أكسنت MC. راجعها من خبرتك.', true],
            ['Hyundai', 'Tucson', 'LM / ix35', 2010, 2015, '5x114.3', 67.1, 'M12x1.5', 35, 46, ['225/55R18'], $T . 'hyundai/tucson/2012/', 'المصدر جاب فئة الشرق الأوسط 2.4 بس — الفئات الأقل غالبًا 16/17 بوصة، ضيفها من خبرتك.', true],
            ['Hyundai', 'Tucson', 'TL', 2016, 2020, '5x114.3', 67.1, 'M12x1.5', 51, 53, ['225/60R17', '225/55R18', '245/45R19'], $T . 'hyundai/tucson/2018/', null, false],
            ['Hyundai', 'Tucson', 'NX4', 2021, null, '5x114.3', 67.1, 'M12x1.5', 43, 51, ['215/65R17', '235/55R18'], $T . 'hyundai/tucson/2023/', null, false],
            ['Hyundai', 'i10', 'PA', 2010, 2013, '4x100', 54.1, 'M12x1.5', 46, 46, ['155/70R13', '165/60R14'], $T . 'hyundai/i10/2011/', null, false],
            ['Hyundai', 'i10', 'IA', 2014, 2019, '4x100', 54.1, 'M12x1.5', 35, 47, ['155/70R13', '175/65R14'], $T . 'hyundai/i10/2015/', null, false],
            ['Hyundai', 'i10', 'AC3', 2020, null, '4x100', 54.1, 'M12x1.5', 42, 48, ['175/65R14', '185/55R15'], $T . 'hyundai/i10/2021/', null, false],
            ['Hyundai', 'i20', 'PB', 2012, 2014, '4x100', 54.1, 'M12x1.5', 46, 54, ['175/70R14', '185/60R15'], $T . 'hyundai/i20/2012/', null, false],
            ['Hyundai', 'i20', 'GB', 2015, 2019, '4x100', 54.1, 'M12x1.5', 47, 50, ['185/65R15', '195/55R16'], $T . 'hyundai/i20/2016/', null, false],
            ['Hyundai', 'i20', 'BC3', 2020, null, '4x100', 54.1, 'M12x1.5', 47, 54, ['185/65R15', '195/55R16'], $T . 'hyundai/i20/2022/', null, false],

            ['Kia', 'Cerato', 'TD', 2009, 2013, '5x114.3', 67.1, 'M12x1.5', 41, 50, ['195/65R15', '205/55R16', '215/45R17'], $T . 'kia/cerato/2011/', null, false],
            ['Kia', 'Cerato', 'YD', 2014, 2018, '5x114.3', 67.1, 'M12x1.5', 46, 55, ['195/65R15', '205/55R16', '215/45R17'], $T . 'kia/cerato/2016/', null, false],
            ['Kia', 'Cerato', 'BD', 2019, null, '5x114.3', 67.1, 'M12x1.5', 46, 55, ['195/65R15', '205/55R16', '225/45R17'], $T . 'kia/cerato/2021/', null, false],
            ['Kia', 'Rio', 'UB', 2011, 2016, '4x100', 54.1, 'M12x1.5', 48, 52, ['185/65R15', '195/55R16'], $T . 'kia/rio/2013/', null, false],
            ['Kia', 'Rio', 'YB', 2017, null, '4x100', 54.1, 'M12x1.5', 46, 49, ['185/65R15', '195/55R16'], $T . 'kia/rio/2019/', null, false],
            ['Kia', 'Sportage', 'SL', 2010, 2015, '5x114.3', 67.1, 'M12x1.5', 31, 45, ['215/70R16', '225/60R17', '235/55R18'], $T . 'kia/sportage/2013/', null, false],
            ['Kia', 'Sportage', 'QL', 2016, 2021, '5x114.3', 67.1, 'M12x1.5', 42, 50, ['215/70R16', '225/60R17', '225/55R18', '245/45R19'], $T . 'kia/sportage/2018/', null, false],
            ['Kia', 'Sportage', 'NQ5', 2022, null, '5x114.3', 67.1, 'M12x1.5', 43, 51, ['215/65R17', '235/55R18', '235/50R19'], $T . 'kia/sportage/2023/', null, false],
            ['Kia', 'Picanto', 'TA', 2011, 2016, '4x100', 54.1, 'M12x1.5', 46, 59, ['155/70R13', '165/60R14'], $T . 'kia/picanto/2013/', null, false],
            ['Kia', 'Picanto', 'JA', 2017, null, '4x100', 54.1, 'M12x1.5', 41, 51, ['175/65R14', '185/55R15'], $T . 'kia/picanto/2019/', null, false],

            ['Nissan', 'Sunny', 'N17', 2011, null, '4x100', 60.1, 'M12x1.25', 40, 40, ['175/70R14', '185/65R15'], $T . 'nissan/sunny/2017/', 'صني N18 (الشرق الأوسط 2020+): 195/65R15، 205/55R16 — لو بتيجي مصر قسّم السطر.', true],
            ['Nissan', 'Sentra', 'B17', 2013, 2019, '5x114.3', 66.1, 'M12x1.25', 40, 45, ['195/65R15', '195/60R16', '205/55R16'], $T . 'nissan/sentra/2016/', null, false],
            ['Nissan', 'Sentra', 'B18', 2020, null, '5x114.3', 66.1, 'M12x1.25', 40, 48, ['205/60R16', '215/50R17'], $T . 'nissan/sentra/2021/', null, false],
            ['Nissan', 'Qashqai', 'J11', 2014, 2021, '5x114.3', 66.1, null, 37, 45, ['215/65R16', '215/60R17', '215/55R18'], $T . 'nissan/qashqai/2016/', 'الصامولة: المصدر بيقول M12x1.25 أو M12x1.5 حسب السنة — سيبتها فاضية.', true],
            ['Nissan', 'Qashqai', 'J12', 2022, null, '5x114.3', 66.1, 'M12x1.5', null, null, ['215/65R17', '235/55R18'], $T . 'nissan/qashqai/2022/', null, false],

            ['Toyota', 'Corolla', 'E140/E150', 2008, 2013, '5x114.3', 60.1, null, 39, 45, ['195/65R15'], $T . 'toyota/corolla/2010/', null, false],
            ['Toyota', 'Corolla', 'E170/E180', 2014, 2018, '5x114.3', 60.1, null, 39, 45, ['195/65R15', '205/55R16'], $T . 'toyota/corolla/2016/', null, false],
            ['Toyota', 'Corolla', 'E210', 2019, null, '5x114.3', 60.1, null, 40, 40, ['225/45R17'], $T . 'toyota/corolla/2023/', 'المصدر جاب مقاس 17 بس — ضيف مقاس الفئات الأقل من خبرتك.', true],
            ['Toyota', 'Yaris', 'XP90', 2010, 2013, '4x100', 54.1, 'M12x1.5', 45, 45, ['175/65R14', '185/60R15'], $T . 'toyota/yaris/2013/', null, false],
            ['Toyota', 'Yaris', 'XP150', 2014, null, '4x100', 54.1, 'M12x1.5', 39, 45, ['175/65R14', '185/60R15'], $T . 'toyota/yaris/2013/', 'لو الموديلات الأحدث في مصر جيل تاني (5x100) قسّم السطر.', true],
            ['Toyota', 'Fortuner', 'AN50/AN60', 2012, 2015, '6x139.7', 106.1, 'M12x1.5', 15, 20, ['265/70R16', '265/65R17'], $T . 'toyota/fortuner/2014/', null, false],
            ['Toyota', 'Fortuner', 'AN150/AN160', 2016, null, '6x139.7', 106.1, 'M12x1.5', 30, 30, ['265/65R17', '265/60R18'], $T . 'toyota/fortuner/2020/', null, false],
            ['Toyota', 'Hilux', 'AN10–AN120', 2012, null, null, null, 'M12x1.5', null, null, null, $T . 'toyota/hilux/2020/', 'هايلكس ليه نوعين: 5x114.3 سنتر 60.1 (2WD بنزين: 205/70R15) و6x139.7 سنتر 106.1 (4x4/ديزل: 265/65R17). ما ينفعش سطر واحد — اكتبها في كل عربية لوحدها.', true],
            ['Toyota', 'C-HR', 'AX10', 2018, null, '5x114.3', 60.1, 'M12x1.5', 45, 50, ['215/60R17', '225/50R18'], $T . 'toyota/c-hr/2019/', null, false],

            ['Chevrolet', 'Optra', 'J200', 2008, 2012, '4x114.3', 56.6, 'M12x1.5', 46, 46, ['195/55R15'], $T . 'chevrolet/optra/2010/', 'المصدر جاب مقاس واحد — ضيف 14 بوصة لو موجود عندك.', true],
            ['Chevrolet', 'Optra', 'الجديدة', 2019, null, '4x114.3', 57.1, 'M12x1.5', 45, 45, ['195/60R15', '195/55R16'], $T . 'chevrolet/optra/2020/', 'السنين في المصدر 2014–2023 (مش سوق مصر بالتحديد).', true],
            ['Chevrolet', 'Lanos', 'T100', 2005, null, '4x100', 56.6, 'M12x1.5', 44, 49, ['175/70R13', '185/60R14'], $T . 'chevrolet/lanos/2008/', null, false],
            ['Chevrolet', 'Aveo', 'T250', 2008, null, '4x100', 56.6, 'M12x1.5', 45, 45, ['185/60R14', '185/55R15'], $T . 'chevrolet/aveo/2015/', 'نسخة الشرق الأوسط (T250). الأفيو الأوروبي T300 مقاساته أكبر.', false],
            ['Chevrolet', 'Cruze', 'J300', 2010, null, '5x105', 56.6, 'M12x1.5', 39, 42, ['205/60R16', '215/50R17'], $T . 'chevrolet/cruze/2013/', null, false],

            ['Renault', 'Logan', 'L90', 2008, 2013, '4x100', 60.1, 'M12x1.5', 43, 50, ['185/70R14', '185/65R15'], $T . 'renault/logan/2010/', null, false],
            ['Renault', 'Logan', 'L8', 2014, null, '4x100', 60.1, 'M12x1.5', 40, 43, ['185/65R15'], $T . 'renault/logan/2016/', null, false],
            ['Renault', 'Sandero', 'BS', 2010, 2013, '4x100', 60.1, 'M12x1.5', 43, 50, ['185/70R14', '185/65R15'], $T . 'renault/sandero/2011/', null, false],
            ['Renault', 'Sandero', 'B8', 2014, null, '4x100', 60.1, 'M12x1.5', 40, 43, ['185/65R15', '195/55R16'], $T . 'renault/sandero/2017/', null, false],
            ['Renault', 'Duster', 'HS', 2012, 2017, '5x114.3', 66.1, 'M12x1.5', 48, 50, ['215/65R16', '215/60R17'], $T . 'renault/duster/2014/', null, false],
            ['Renault', 'Duster', 'HM', 2018, null, '5x114.3', 66.1, 'M12x1.5', 48, 50, ['215/65R16', '215/60R17'], $T . 'renault/duster/2020/', 'المصدر بيبدأ الجيل ده 2020 — راجع سنة التغيير في مصر.', true],
            ['Renault', 'Megane', 'III', 2010, 2015, '5x114.3', 66.1, 'M12x1.5', 43, null, ['195/65R15', '205/55R16'], $T . 'renault/megane/2012/', null, false],
            ['Renault', 'Megane', 'IV', 2016, null, '5x114.3', 66.1, 'M12x1.5', 41, 46, ['205/55R16', '225/45R17'], $T . 'renault/megane/2018/', null, false],

            ['Peugeot', '301', 'I', 2013, null, '4x108', 65.1, 'M12x1.25', 23, 29, ['185/65R15', '195/55R16'], $T . 'peugeot/301/2016/', null, false],
            ['Peugeot', '3008', 'P84', 2017, null, '5x108', 65.1, 'M12x1.25', 38, 50, ['215/65R17', '225/55R18'], $T . 'peugeot/3008/2019/', null, false],
            ['Peugeot', '2008', 'A94', 2014, 2019, '4x108', 65.1, 'M12x1.25', 18, 22, ['195/65R15', '195/60R16', '205/55R16'], $T . 'peugeot/2008/2016/', null, false],
            ['Peugeot', '2008', 'P24', 2020, null, '4x108', 65.1, 'M12x1.25', 30, 35, ['215/60R17'], $T . 'peugeot/2008/2022/', 'المصدر جاب مقاس 17 بس.', true],
            ['Peugeot', '508', 'I', 2012, 2018, '5x108', 65.1, 'M12x1.25', 40, 49, ['215/60R16', '215/55R17'], $T . 'peugeot/508/2014/', null, false],
            ['Peugeot', '508', 'R83', 2019, null, '5x108', 65.1, 'M12x1.25', 40, 44, ['215/55R17', '235/45R18'], $T . 'peugeot/508/2020/', null, false],

            ['Skoda', 'Octavia', 'A5', 2008, 2012, '5x112', 57.1, 'M14x1.5', 47, 54, ['195/65R15', '205/55R16'], $T . 'skoda/octavia/2011/', null, false],
            ['Skoda', 'Octavia', 'A7', 2013, 2019, '5x112', 57.1, 'M14x1.5', 43, 51, ['195/65R15', '205/55R16', '225/45R17'], $T . 'skoda/octavia/2017/', null, false],
            ['Skoda', 'Octavia', 'A8', 2020, null, '5x112', 57.1, 'M14x1.5', 45, 48, ['205/60R16', '205/55R17', '225/45R18'], $T . 'skoda/octavia/2022/', null, false],
            ['Skoda', 'Fabia', '5J', 2008, 2014, '5x100', 57.1, 'M14x1.5', 35, 48, ['185/60R14', '185/55R15'], $T . 'skoda/fabia/2012/', 'المصدر ما بيفرّقش الأصلي من الاختياري — راجع.', true],
            ['Skoda', 'Fabia', 'NJ', 2015, null, '5x100', 57.1, 'M14x1.5', 35, 46, ['175/70R14', '185/60R15'], $T . 'skoda/fabia/2017/', null, false],
            ['Skoda', 'Kodiaq', 'NS7', 2017, null, '5x112', 57.1, 'M14x1.5', 38, 43, ['215/65R17', '235/55R18'], $T . 'skoda/kodiaq/2019/', 'نسخة أوروبا.', false],

            ['Mitsubishi', 'Lancer', 'CY', 2008, null, '5x114.3', 67.1, 'M12x1.5', 46, 46, ['205/60R16'], $T . 'mitsubishi/lancer/2011/', 'المصدر أوروبي ومقاس واحد — ضيف مقاس الفئات الأقل من خبرتك.', true],
            ['Mitsubishi', 'Attrage', 'A10', 2014, null, '4x100', 56.1, 'M12x1.5', 38, 38, ['165/65R14', '175/65R14', '185/55R15'], $T . 'mitsubishi/attrage/2016/', null, false],
            ['Mitsubishi', 'Pajero', 'V80/V90', 2008, null, '6x139.7', 67.1, 'M12x1.5', 46, 46, ['265/65R17', '265/60R18'], $T . 'mitsubishi/pajero/2012/', null, false],

            ['Chery', 'Tiggo', 'كل الأجيال', 2014, null, null, null, 'M12x1.5', null, null, null, $T . 'chery/tiggo-7/2021/', 'كلمة "Tiggo" بتجمع تيجو 3 و7 وغيرهم: القديم 5x114.3 سنتر 60.1، وتيجو 7 5x108 سنتر 60.1 (225/65R17، 225/60R18). اكتبها في كل عربية لوحدها.', true],
            ['Chery', 'Arrizo', 'Arrizo 5', 2016, null, '5x108', 65.1, 'M12x1.5', 47, 47, ['195/65R15', '205/55R16'], $T . 'chery/arrizo-5/2018/', null, false],

            ['Geely', 'Emgrand', 'EC7', 2012, 2015, null, null, null, null, null, null, null, 'مفيش مصدر اتفتح للجيل ده — من خبرتك أو سيبه.', true],
            ['Geely', 'Emgrand', 'Emgrand 7', 2016, null, '5x114.3', 54.1, 'M12x1.5', 45, 45, ['205/65R15', '205/55R16'], $T . 'geely/emgrand-7/2017/', 'سنتر 54.1 مع 5x114.3 غريب — راجعه.', true],
            ['Geely', 'Coolray', 'BMA', 2020, null, '5x114.3', 54.1, 'M12x1.5', 45, 53, ['215/60R17', '215/55R18'], $T . 'geely/coolray/2021/', 'سنتر 54.1 — راجعه.', true],
            ['BYD', 'F3', 'F3', 2008, null, '4x100', 54.1, 'M12x1.5', 43, 46, ['195/60R15', '205/55R16'], $T . 'byd/f3/2010/', null, false],

            ['MG', 'MG 5', 'MG5', 2019, null, '5x112', 57.1, 'M14x1.5', 41, 41, ['205/55R16', '215/50R17'], $T . 'mg/5/2021/', 'المصدر فيه جيلين متداخلين 2019–2023 — راجع اللي في مصر.', true],
            ['MG', 'ZS', 'ZS11', 2018, null, '5x100', 57.1, 'M14x1.5', 38, 41, ['205/60R16', '215/55R17'], $T . 'mg/zs/2020/', 'نسخة أوروبا (مفيش شرق أوسط في المصدر).', true],
            ['MG', 'RX5', 'RX5', 2019, null, '5x112', 66.6, 'M14x1.5', 41, 41, ['215/60R17', '235/50R18'], $T . 'mg/rx5/2020/', null, false],

            ['Fiat', 'Tipo', '356', 2016, null, '5x98', 58.1, 'M12x1.25', 38, 41, ['195/65R15', '205/55R16'], $T . 'fiat/tipo/2018/', null, false],
            ['Fiat', '128', 'نصر 128', 1990, null, null, null, null, null, null, null, null, 'مفيش مصدر موثوق لقيته — من خبرتك.', true],

            ['Volkswagen', 'Passat', 'B7', 2010, 2014, '5x112', 57.1, 'M14x1.5', 42, 47, ['205/55R16', '215/55R16'], $T . 'volkswagen/passat/2011/', 'باسات 2008–2009 (B6) مش في الجدول.', false],
            ['Volkswagen', 'Passat', 'B8', 2015, null, '5x112', 57.1, 'M14x1.5', 40, 44, ['215/60R16', '215/55R17', '235/45R18'], $T . 'volkswagen/passat/2017/', null, false],
            ['Volkswagen', 'Golf', 'Mk6', 2008, 2012, '5x112', 57.1, 'M14x1.5', 47, 54, ['195/65R15', '205/55R16', '225/45R17'], $T . 'volkswagen/golf/2011/', null, false],
            ['Volkswagen', 'Golf', 'Mk7', 2013, null, '5x112', 57.1, 'M14x1.5', 43, 49, ['195/65R15', '205/55R16', '225/45R17'], $T . 'volkswagen/golf/2016/', null, false],
            ['Volkswagen', 'Jetta', 'A6', 2010, 2018, '5x112', 57.1, 'M14x1.5', 45, 54, ['195/65R15', '205/55R16'], $T . 'volkswagen/jetta/2013/', null, false],
            ['Volkswagen', 'Jetta', 'A7', 2019, null, '5x112', 57.1, 'M14x1.5', 45, 46, ['205/60R16', '205/55R17'], $T . 'volkswagen/jetta/2020/', null, false],

            ['Opel', 'Astra', 'J', 2010, 2015, '5x105', 56.6, 'M12x1.5', 39, 46, ['205/60R16', '215/50R17'], $T . 'opel/astra/2012/', 'بعض فئات J بـ 5x115 سنتر 70.2 — راجع.', true],
            ['Opel', 'Astra', 'K', 2016, null, '5x105', 56.6, 'M12x1.5', 37, 45, ['195/65R15', '205/55R16'], $T . 'opel/astra/2018/', null, false],
            ['Honda', 'Civic', 'FD', 2008, 2011, '5x114.3', 64.1, 'M12x1.5', 45, 45, ['195/65R15', '205/55R16'], $T . 'honda/civic/2010/', null, false],
            ['Honda', 'Civic', 'FB', 2012, 2015, '5x114.3', 64.1, 'M12x1.5', 45, 47, ['205/55R16', '215/45R17'], $T . 'honda/civic/2014/', null, false],
            ['Honda', 'Civic', 'FC', 2016, null, '5x114.3', 64.1, 'M12x1.5', 45, 45, ['215/55R16', '215/50R17'], $T . 'honda/civic/2019/', 'سيفيك 2022+ (FE) مش في الجدول.', false],
            ['Suzuki', 'Swift', 'ZC/ZD', 2010, null, '4x100', 54.1, 'M12x1.25', 40, 45, ['175/65R15', '185/55R16'], $T . 'suzuki/swift/2019/', null, false],

            ['Mercedes-Benz', 'C-Class', 'W204', 2008, 2014, '5x112', 66.6, 'M14x1.5', 39, 58, ['205/55R16', '225/45R17'], $T . 'mercedes/c-class/2011/', 'بعض الفئات مختلف قدام/ورا: 225/45R17 قدام و245/40R17 ورا.', false],
            ['Mercedes-Benz', 'C-Class', 'W205', 2015, null, '5x112', 66.6, 'M14x1.5', 36, 56, ['205/60R16', '225/50R17'], $T . 'mercedes/c-class/2017/', null, false],
            ['Mercedes-Benz', 'E-Class', 'W212', 2009, 2016, '5x112', 66.6, 'M14x1.5', 38, 54, ['225/55R16', '245/45R17'], $T . 'mercedes/e-class/2011/', 'E 2008 (W211) مش في الجدول.', false],
            ['Mercedes-Benz', 'E-Class', 'W213', 2017, null, '5x112', 66.6, 'M14x1.5', 32, 53, ['225/55R17', '245/45R18'], $T . 'mercedes/e-class/2018/', 'فئات بـ 245/45R18 قدام و275/40R18 ورا.', false],
            ['BMW', '3 Series', 'E90', 2008, 2011, '5x120', 72.6, 'M12x1.5', 31, 39, ['205/55R16', '225/45R17'], $T . 'bmw/3-series/2010/', null, false],
            ['BMW', '3 Series', 'F30', 2012, 2018, '5x120', 72.6, 'M14x1.25', 30, 47, ['205/60R16', '225/50R17'], $T . 'bmw/3-series/2016/', null, false],
            ['BMW', '3 Series', 'G20', 2019, null, '5x112', 66.6, 'M14x1.25', 22, 40, ['205/60R16', '225/50R17', '225/45R18'], $T . 'bmw/3-series/2021/', 'G20 اتغيّر لـ 5x112 — مهم.', false],
            ['Jeep', 'Cherokee', 'KL', 2014, null, '5x110', 65.1, 'M12x1.25', 31, 41, ['225/60R17', '225/55R18'], $T . 'jeep/cherokee/2016/', null, false],
            ['Mazda', '3', 'BL', 2010, 2013, '5x114.3', 67.1, 'M12x1.5', null, null, ['205/55R16', '205/50R17'], $T . 'mazda/mazda3/2012/', 'كلمة "3" بتطابق أي موديل فيه رقم 3 — راجع العربيات قبل التطبيق.', true],
            ['Mazda', '3', 'BM/BN', 2014, 2018, '5x114.3', 67.1, 'M12x1.5', null, null, ['205/60R16'], $T . 'mazda/mazda3/2017/', 'المصدر جاب 16 بس بوضوح. + راجع كلمة "3".', true],
            ['Mazda', '3', 'BP', 2019, null, '5x114.3', 67.1, 'M12x1.5', 45, 45, ['205/60R16', '215/45R18'], $T . 'mazda/mazda3/2024/', 'راجع كلمة "3".', true],
        ];

        $labels = FitmentWatch::query()->pluck('label_ar', 'model')->all();
        [$added, $refreshed] = [0, 0];
        foreach ($rows as [$make, $model, $gen, $from, $to, $pcd, $cb, $th, $etA, $etB, $sizes, $url, $note, $check]) {
            $vals = ['label_ar' => $labels[$model] ?? null, 'gen' => $gen, 'year_to' => $to, 'bolt_pattern' => $pcd, 'center_bore' => $cb,
                'nut_thread' => $th, 'offset_min' => $etA, 'offset_max' => $etB, 'tire_sizes' => $sizes, 'source_url' => $url,
                'note' => $note, 'needs_check' => $check];
            $s = CarSuggestion::query()->where(['make' => $make, 'model' => $model, 'year_from' => $from])->first();
            if (! $s) {
                CarSuggestion::create(['make' => $make, 'model' => $model, 'year_from' => $from, 'status' => 'new'] + $vals);
                $added++;
            } elseif ($s->status === 'new') {
                $s->fill($vals);
                if ($s->isDirty()) {
                    $s->save();
                    $refreshed++;
                }
            }
        }

        return [$added, $refreshed];
    }
}
