<?php

namespace Modules\Booking\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Booking\Settings\BookingSettings;
use Modules\Catalog\Models\CarMake;
use Modules\Catalog\Models\Customer;
use Modules\Catalog\Support\Phone;
use Modules\Services\Models\Service;
use Modules\System\Models\Concerns\LogsChanges;

/** 📅 طلب حجز (B-1) — العميل بيختار يوم وفترة، والمركز بيكلّمه يأكد الميعاد */
class Booking extends Model
{
    use LogsChanges, \Modules\System\Models\Concerns\HasTrainingFlag;

    protected static string $logName = 'booking';

    protected static string $logLabel = 'حجز';

    public const STATUSES = ['new' => 'جديد', 'confirmed' => 'اتأكد', 'done' => 'جه ✓', 'cancelled' => 'اتلغى', 'no_show' => 'ما جاش'];

    public const COLORS = ['new' => 'danger', 'confirmed' => 'info', 'done' => 'success', 'cancelled' => 'gray', 'no_show' => 'warning'];

    protected $fillable = ['name', 'phone', 'customer_id', 'customer_car_id', 'car_make_id', 'model', 'year', 'preferred_date', 'period', 'notes',
        'status', 'confirmed_for', 'staff_notes', 'handled_by', 'visit_id', 'source', 'ip'];

    protected function casts(): array
    {
        return ['preferred_date' => 'date', 'confirmed_for' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function make(): BelongsTo
    {
        return $this->belongsTo(CarMake::class, 'car_make_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'handled_by');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'booking_service');
    }

    public function carLabel(): ?string
    {
        return trim(($this->make?->label() ?? '') . ' ' . $this->model . ' ' . $this->year) ?: null;
    }

    public function whenLabel(): string
    {
        if ($this->confirmed_for) {
            return BookingDay::label($this->confirmed_for) . ' الساعة ' . $this->confirmed_for->format('g:i') . ($this->confirmed_for->format('A') === 'AM' ? ' ص' : ' م');
        }

        return BookingDay::label($this->preferred_date) . ($this->period ? ' — ' . (BookingDay::PERIODS[$this->period] ?? '') : '');
    }

    public function whatsapp(?string $text = null): string
    {
        return Phone::whatsapp($this->phone, $text);
    }

    /** رسالة التأكيد من الإعدادات */
    public function confirmText(): string
    {
        $tpl = BookingSettings::get()?->confirm_template ?: 'أهلًا {name}، ميعادك اتأكد: {when}. رقم الحجز {number}.';

        return strtr($tpl, ['{name}' => $this->name, '{when}' => $this->whenLabel(), '{number}' => $this->number,
            '{services}' => $this->services->pluck('name')->implode('، ') ?: 'الزيارة', '{car}' => $this->carLabel() ?? '']);
    }

    /** الربط بعربية من سجل العربية (لو الموديول موجود ونفس العميل ونفس الموديل) */
    public function linkCustomerCar(): void
    {
        if ($this->customer_car_id || ! $this->customer_id || ! class_exists(\Modules\Visits\Models\CustomerCar::class)) {
            return;
        }
        $this->customer_car_id = rescue(fn () => \Modules\Visits\Models\CustomerCar::query()->where('customer_id', $this->customer_id)
            ->when($this->car_make_id, fn ($q) => $q->where('car_make_id', $this->car_make_id))
            ->when($this->model, fn ($q) => $q->where('model', 'like', '%' . $this->model . '%'))
            ->orderByDesc('updated_at')->value('id'), null, false);
    }

    protected static function booted(): void
    {
        static::saving(function (Booking $b) {
            $b->phone = Phone::normalize((string) $b->phone);
            if (! $b->customer_id && $b->phone) {
                $b->customer_id = rescue(fn () => Customer::touchFromContact($b->name, $b->phone, null)->id, null, false);
            }
            $b->linkCustomerCar();
        });
        static::created(fn (Booking $b) => $b->forceFill(['number' => 'BK-' . str_pad((string) $b->id, 4, '0', STR_PAD_LEFT)])->saveQuietly());
    }
}
