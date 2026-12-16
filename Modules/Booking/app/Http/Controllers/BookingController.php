<?php

namespace Modules\Booking\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Booking\Models\Booking;
use Modules\Booking\Models\BookingDay;
use Modules\Booking\Settings\BookingSettings;
use Modules\Catalog\Models\CarMake;
use Modules\Catalog\Support\Phone;
use Modules\Services\Models\Service;

/** 📅 /booking (B-1): طلب حجز — العميل بيختار الخدمة واليوم والفترة، والمركز بيكلّمه يأكد · مقفول = 404 */
class BookingController
{
    public function form(Request $r)
    {
        abort_unless(BookingSettings::on(), 404);

        return response()->view('site.booking.form', [
            's' => BookingSettings::get(),
            'dates' => BookingDay::openDates(),
            'services' => rescue(fn () => Service::query()->visible()->with('category')->get()->groupBy(fn ($x) => $x->category?->name ?? ''), collect(), false),
            'makes' => rescue(fn () => CarMake::query()->where('is_visible', true)->orderByDesc('is_popular')->orderBy('name')->get(), collect(), false),
            'pre' => (string) $r->query('service', ''),
            'done' => session('booking_done'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $r)
    {
        abort_unless(BookingSettings::on(), 404);
        if (filled($r->input('website'))) {   // 🍯 فخ البوتات
            return redirect()->route('booking.form')->with('booking_done', ['number' => 'BK-0000', 'when' => '']);
        }
        $open = collect(BookingDay::openDates())->pluck('date')->all();
        $data = $r->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', function ($a, $v, $fail) {
                if (! Phone::valid((string) $v)) {
                    $fail('رقم الموبايل مش مظبوط.');
                }
            }],
            'services' => ['required', 'array', 'min:1', 'max:6'],
            'services.*' => ['integer', 'exists:services,id'],
            'preferred_date' => ['required', 'date', function ($a, $v, $fail) use ($open) {
                if (! in_array($v, $open, true)) {
                    $fail('اليوم ده اتملا أو مش متاح — اختار يوم تاني.');
                }
            }],
            'period' => ['nullable', 'in:' . implode(',', array_keys(BookingDay::PERIODS))],
            'car_make_id' => ['nullable', 'integer', 'exists:car_makes,id'],
            'model' => ['nullable', 'string', 'max:120'],
            'year' => ['nullable', 'integer', 'min:1960', 'max:' . ((int) date('Y') + 1)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], ['services' => 'الخدمة', 'preferred_date' => 'اليوم', 'phone' => 'الموبايل', 'name' => 'الاسم']);

        $b = Booking::create(collect($data)->except('services')->all() + ['status' => 'new', 'source' => 'site', 'ip' => $r->ip()]);
        $b->services()->sync($data['services']);

        rescue(fn () => \Modules\Catalog\Support\StaffAlerts::send('ViewAny:Booking', '📅 طلب حجز: ' . $b->number,
            "{$b->name} · " . BookingDay::label($b->preferred_date) . ' · ' . $b->services()->pluck('name')->implode('، '),
            \Modules\Booking\Filament\Resources\Bookings\BookingResource::getUrl('edit', ['record' => $b]), 'warning'), report: false);

        return redirect()->route('booking.form')->with('booking_done', ['number' => $b->number, 'when' => $b->whenLabel()]);
    }
}
