<?php

namespace Modules\TradeIn\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\TradeIn\Models\TradeIn;
use Modules\TradeIn\Settings\TradeInSettings;

/** ♻️ /sell-your-set (L-1): فورم العميل بالصور ← طلب جديد + إشعار للموظفين — مقفول = 404 */
class TradeInController
{
    public function form()
    {
        abort_unless(TradeInSettings::on(), 404);

        return response()->view('site.trade-in.form', ['s' => app(TradeInSettings::class), 'done' => session('trade_in_done')])
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $r)
    {
        abort_unless(TradeInSettings::on(), 404);
        if (filled($r->input('website'))) {   // 🍯 فخ البوتات
            return redirect()->route('trade-in.form')->with('trade_in_done', 'TR-0000');
        }
        $max = max(1, min(10, (int) app(TradeInSettings::class)->max_photos ?: 6));
        $data = $r->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', function ($a, $v, $fail) {
                if (class_exists(\Modules\Catalog\Support\Phone::class) && ! \Modules\Catalog\Support\Phone::valid((string) $v)) {
                    $fail('رقم الموبايل مش مظبوط.');
                }
            }],
            'governorate' => ['nullable', 'string', 'max:40'],
            'kind' => ['required', 'in:' . implode(',', array_keys(TradeIn::KINDS))],
            'size' => ['required', 'string', 'max:120'],
            'brand' => ['nullable', 'string', 'max:80'],
            'qty' => ['required', 'integer', 'min:1', 'max:8'],
            'year' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1500'],
            'asking_price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'photos' => ['required', 'array', 'min:1', 'max:' . $max],
            'photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
        ], [], ['photos' => 'الصور', 'size' => 'المقاس', 'phone' => 'الموبايل', 'name' => 'الاسم']);

        $paths = [];
        foreach ($r->file('photos', []) as $file) {
            $paths[] = $file->storeAs('trade-in/' . now()->format('Y-m'), Str::random(24) . '.' . $file->extension(), 'local');   // خاص
        }
        $phone = class_exists(\Modules\Catalog\Support\Phone::class) ? \Modules\Catalog\Support\Phone::normalize($data['phone']) : $data['phone'];
        $t = TradeIn::create(collect($data)->except('photos')->all() + ['photos' => $paths, 'phone' => $phone, 'ip' => $r->ip(), 'status' => 'new']);

        rescue(fn () => \Modules\Catalog\Support\StaffAlerts::send('ViewAny:TradeIn', '♻️ طلب بيع طقم: ' . $t->number,
            "{$t->name} · " . (TradeIn::KINDS[$t->kind] ?? '') . " · {$t->size}",
            \Modules\TradeIn\Filament\Resources\TradeIns\TradeInResource::getUrl('edit', ['record' => $t]), 'warning'), report: false);

        return redirect()->route('trade-in.form')->with('trade_in_done', $t->number);
    }
}
