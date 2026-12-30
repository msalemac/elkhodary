<?php

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Catalog\Support\TireMath;
use Modules\System\Support\Site;

/**
 * 🛞 أدوات المقاسات (STEP 22 — 01 §10، 02 §5):
 *   /fitment/tools           🧰 صفحة الأدوات كلها (F-80)
 *   /fitment/read-your-tire  🔎 اقرا كاوتشك
 *   /fitment/calculator      🧮 حاسبة المقاسات (?size=205/55R16&rim=17)
 *   /fitment/compare         ⚖️ قارن مقاسين (?a=…&b=…)
 * الحساب نفسه في المتصفح (public/js/fitment.js) عشان يبقى فوري — والأرقام والجداول من هنا.
 */
class FitmentToolsController
{
    private function guard(): void
    {
        abort_unless(rescue(fn () => TireMath::settings()->tools_enabled, true, false), 404);
    }

    /** البيانات المشتركة اللي fitment.js بيقراها */
    private function config(): array
    {
        $s = TireMath::settings();

        return [
            'excellent' => (float) $s->tolerance_excellent,
            'max' => (float) $s->tolerance_max,
            'widthRange' => (int) $s->width_range,
            'stock' => $s->show_stock ? TireMath::stockSizes() : null,
            'notifyBase' => $s->show_stock ? TireMath::notifyBase() : null,
            'load' => TireMath::LOAD,
            'speed' => TireMath::SPEED,
            'wa' => Site::whatsapp(''),
            // FIX-79: ⓘ للخانات اللي بتترسم بالـ JS (الكارت + أعمدة البدائل والمقارنة)
            'h' => collect(['size', 'total', 'side', 'circ', 'revs', 'width', 'rim_d', 'stock', 'speedo', 'height'])
                ->mapWithKeys(fn ($k) => [$k => \Illuminate\Support\Facades\Blade::render('<x-store.help :key="$k" />', ['k' => 'fit.' . $k])])->all(),
            't' => [
                'excellent' => t('fit.excellent', 'ممتاز'),
                'ok' => t('fit.ok', 'مقبول'),
                'in_stock' => t('fit.in_stock', 'متاح عندنا'),
                'notify' => t('fit.notify', 'بلّغني'),
                'original' => t('fit.original', 'الأصلي'),
                'higher' => t('fit.higher', 'بتعلى'),
                'lower' => t('fit.lower', 'بتوطى'),
                'same' => t('fit.same', 'زي ما هي'),
                'mm' => t('fit.mm', 'مم'),
                'cm' => t('fit.cm', 'سم'),
                'm' => t('fit.m', 'م'),
                'stock' => t('fit.stock', 'عندنا؟'),
                'cur' => t('fit.cmp.cur', 'الحالي'),
                'new' => t('fit.cmp.new', 'الجديد'),
                'total' => t('fit.total', 'القطر'),
                'side' => t('fit.side', 'الجنب'),
                'circ' => t('fit.circ', 'المسافة في اللفّة'),
                'revs' => t('fit.revs', 'لفّات في الكيلو'),
                'width' => t('fit.width', 'العرض'),
                'rim_d' => t('fit.rim_d', 'قطر الجنط'),
                'speedo' => t('fit.speedo', 'العداد 100 ='),
                'height' => t('fit.height', 'الارتفاع'),
                'none' => t('fit.none', 'مفيش مقاسات في الحدود المسموحة على الجنط ده — جرّب قطر تاني أو كلّمنا.'),
                'bad_size' => t('fit.bad_size', 'اكتب المقاس زي المثال: 205/55 R16'),
                'wa_calc' => t('fit.wa_calc', 'السلام عليكم، استخدمت حاسبة المقاسات: مقاسي :size وعايز جنط :rim — ممكن تساعدني؟'),
                'wa_compare' => t('fit.wa_compare', 'مقارنة مقاسين من موقع الخضري: :a مقابل :b — فرق القطر :diff، العداد 100 = :speedo'),
                'wa_read' => t('fit.wa_read', 'السلام عليكم، كود الكاوتش بتاعي :code — ممكن تشرحهولي أو تقولي البديل؟'),
            ],
        ];
    }

    /** FIX-137: صفحة الباسورد بدل الأداة (لو مقفولة على الجهاز ده) */
    private function lockScreen()
    {
        return \Modules\Catalog\Support\Fitment\Widget::toolsLocked()
            ? response()->view('site.fitment.locked', ['to' => request()->getRequestUri()], 200)->header('X-Robots-Tag', 'noindex')
            : null;
    }

    /** POST /fitment/tools/unlock — محاولات محدودة بالـ throttle */
    public function unlock(Request $request)
    {
        $this->guard();
        $s = TireMath::settings();
        $request->validate(['password' => ['required', 'string', 'max:200'], 'to' => ['nullable', 'string', 'max:500']]);
        $to = (string) $request->input('to');
        $to = str_starts_with($to, '/fitment/') && ! str_starts_with($to, '//') ? $to : route('fitment.tools', [], false);
        if (! $s->tools_locked || ! \Illuminate\Support\Facades\Hash::check((string) $request->input('password'), (string) $s->tools_password)) {
            rescue(fn () => activity('fitment')->withProperties(['ip' => $request->ip()])->log('باسورد غلط لأدوات المقاسات'), report: false);

            return redirect()->to($to)->withErrors(['password' => t('page.lock.wrong', 'الباسورد غلط')]);
        }
        $request->session()->regenerate();
        \Modules\Catalog\Support\Fitment\Widget::unlockTools();

        return redirect()->to($to);
    }

    private function show(string $tool, array $data = [])
    {
        $this->guard();
        if ($locked = $this->lockScreen()) {
            return $locked;
        }

        return view('site.fitment.' . $tool, $data + ['tool' => $tool, 'fit' => $this->config()]);
    }

    /** F-80: صفحة الأدوات (كروت) — نفس الأدوات والترتيب اللي في إعدادات أدوات المقاسات */
    public function tools()
    {
        $this->guard();
        if ($locked = $this->lockScreen()) {
            return $locked;
        }
        abort_unless(\Modules\Catalog\Support\Fitment\Widget::tools(), 404);

        return view('site.fitment.tools');
    }

    public function read(Request $request)
    {
        $code = trim((string) $request->query('code', 'P215/65R15 95H'));

        return $this->show('read', ['code' => mb_substr($code, 0, 40)]);
    }

    public function calculator(Request $request)
    {
        $size = TireMath::parseSize($request->query('size')) ?? [205, 55, 16];
        $rim = (int) $request->query('rim', $size[2]);

        return $this->show('calculator', ['size' => $size, 'rim' => ($rim >= 12 && $rim <= 26) ? $rim : $size[2]]);
    }

    public function compare(Request $request)
    {
        return $this->show('compare', [
            'a' => TireMath::parseSize($request->query('a')) ?? [205, 55, 16],
            'b' => TireMath::parseSize($request->query('b')) ?? [225, 45, 17],
        ]);
    }
}
