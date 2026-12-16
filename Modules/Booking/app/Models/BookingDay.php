<?php

namespace Modules\Booking\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Booking\Settings\BookingSettings;

/**
 * 📅 سعة يوم (B-1): كام عربية نقبل حجزها اليوم ده — بتتظبط يدوي من "أيام الحجز".
 * فاضي = الافتراضي من الإعدادات · مقفول = اليوم مش بيظهر للعميل.
 */
class BookingDay extends Model
{
    protected $fillable = ['date', 'capacity', 'closed', 'note'];

    protected function casts(): array
    {
        return ['date' => 'date', 'closed' => 'boolean'];
    }

    public const PERIODS = ['morning' => 'الصبح', 'noon' => 'الضهر', 'evening' => 'بالليل'];

    public const WEEKDAYS = [6 => 'السبت', 0 => 'الأحد', 1 => 'الاتنين', 2 => 'التلات', 3 => 'الأربع', 4 => 'الخميس', 5 => 'الجمعة'];

    /** الحجوزات اللي واخدة مكان (مش ملغية) */
    public static function booked(Carbon|string $date): int
    {
        return Booking::query()->whereDate('preferred_date', $date)->whereNotIn('status', ['cancelled'])->count();
    }

    /** @return array{capacity:int, closed:bool, booked:int, left:int, note:?string} */
    public static function stateFor(Carbon $date, ?BookingDay $row = null): array
    {
        $s = BookingSettings::get();
        $row ??= static::query()->whereDate('date', $date)->first();
        $closed = $row ? $row->closed : in_array($date->dayOfWeek, (array) ($s?->closed_weekdays ?? []), true);
        $cap = $row?->capacity ?? (int) ($s?->default_capacity ?? 0);
        $booked = static::booked($date);

        return ['capacity' => $cap, 'closed' => $closed, 'booked' => $booked, 'left' => $closed ? 0 : max(0, $cap - $booked), 'note' => $row?->note];
    }

    /** الأيام اللي العميل يقدر يختارها @return list<array{date:string, label:string, left:int, note:?string}> */
    public static function openDates(): array
    {
        $s = BookingSettings::get();
        $from = ($s?->allow_today ?? false) ? today() : today()->addDay();
        $to = today()->addDays(max(1, (int) ($s?->days_ahead ?? 14)));
        $rows = static::query()->whereBetween('date', [$from->toDateString(), $to->toDateString()])->get()->keyBy(fn ($r) => $r->date->toDateString());
        $out = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $st = static::stateFor($d, $rows[$d->toDateString()] ?? null);
            if ($st['left'] > 0) {
                $out[] = ['date' => $d->toDateString(), 'label' => static::label($d), 'left' => $st['left'], 'note' => $st['note']];
            }
        }

        return $out;
    }

    public static function label(Carbon $d): string
    {
        $day = static::WEEKDAYS[$d->dayOfWeek] ?? '';
        $rel = $d->isToday() ? ' (النهارده)' : ($d->isTomorrow() ? ' (بكرة)' : '');

        return $day . ' ' . $d->format('j/n') . $rel;
    }

    /** يتأكد إن صفوف الأيام الجاية موجودة (عشان تتظبط من اللوحة) */
    public static function ensureAhead(int $days = 30): void
    {
        $existing = static::query()->where('date', '>=', today()->toDateString())->pluck('date')->map(fn ($d) => $d->toDateString())->all();
        $s = BookingSettings::get();
        for ($i = 0; $i <= $days; $i++) {
            $d = today()->addDays($i);
            if (! in_array($d->toDateString(), $existing, true)) {
                static::create(['date' => $d->toDateString(), 'capacity' => null, 'closed' => in_array($d->dayOfWeek, (array) ($s?->closed_weekdays ?? []), true)]);
            }
        }
    }
}
