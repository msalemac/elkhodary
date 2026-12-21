<?php

namespace Modules\Visits\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;
use Modules\Catalog\Models\Customer;
use Modules\Services\Models\Service;
use Modules\System\Models\Concerns\LogsChanges;
use Modules\System\Support\Site;
use Modules\Visits\Settings\VisitsSettings;

/** 🧾 زيارة (V-1): الخدمات · Hunter قبل/بعد · ملاحظات · ملفات · الضبط الجاي · تقرير /r/{token} */
class Visit extends Model
{
    use LogsChanges, \Modules\System\Models\Concerns\HasTrainingFlag;

    protected static string $logName = 'visits';

    protected static string $logLabel = 'زيارة';

    protected static array $logHidden = ['readings', 'token', 'internal_notes'];

    protected $fillable = ['customer_car_id', 'customer_id', 'visited_at', 'odometer', 'technician', 'readings', 'customer_notes',
        'internal_notes', 'files', 'next_due_date', 'next_due_km'];

    protected function casts(): array
    {
        return ['visited_at' => 'datetime', 'next_due_date' => 'date', 'readings' => 'array', 'files' => 'array', 'report_sent_at' => 'datetime'];
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(CustomerCar::class, 'customer_car_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'visit_service');
    }

    public function reportUrl(): string
    {
        return url('/r/' . $this->token);
    }

    /** رسالة واتساب للعميل باللينك */
    public function whatsappUrl(): ?string
    {
        $c = $this->customer;
        if (! $c?->phone) {
            return null;
        }
        $tpl = VisitsSettings::get()?->wa_template ?: 'أهلًا {name}، ده تقرير زيارة عربيتك {car}: {link}';
        $text = strtr($tpl, ['{name}' => $c->name, '{car}' => $this->car?->label() ?? '', '{link}' => $this->reportUrl(), '{date}' => $this->visited_at?->format('Y-m-d') ?? '']);

        return $c->whatsappUrl($text);
    }

    public function centerWhatsapp(): ?string
    {
        return rescue(fn () => Site::whatsapp('السلام عليكم، بخصوص زيارة ' . $this->number . ' — ' . ($this->car?->label() ?? '')), null, false);
    }

    protected static function booted(): void
    {
        static::creating(function (Visit $v) {
            $v->token ??= Str::random(40);
            $v->created_by ??= auth()->id();
            $v->visited_at ??= now();
        });
        static::saving(function (Visit $v) {
            if ($v->customer_car_id && (! $v->customer_id || $v->isDirty('customer_car_id'))) {
                $v->customer_id = CustomerCar::query()->whereKey($v->customer_car_id)->value('customer_id');
            }
            // الضبط الجاي: من الإعدادات لو فاضي
            $s = VisitsSettings::get();
            if (! $v->next_due_date && $s) {
                $v->next_due_date = ($v->visited_at ?? now())->copy()->addMonths(max(1, $s->next_months));
            }
            if (! $v->next_due_km && $v->odometer && $s) {
                $v->next_due_km = $v->odometer + max(500, $s->next_km);
            }
        });
        static::created(fn (Visit $v) => $v->forceFill(['number' => 'VS-' . str_pad((string) $v->id, 4, '0', STR_PAD_LEFT)])->saveQuietly());
        // آخر زيارة بتحدّث العربية (العداد والضبط الجاي)
        static::saved(function (Visit $v) {
            $car = $v->car;
            if ($car && ! $car->visits()->where('visited_at', '>', $v->visited_at)->exists()) {
                $due = ['odometer_last' => $v->odometer ?? $car->odometer_last, 'next_due_date' => $v->next_due_date, 'next_due_km' => $v->next_due_km];
                if ((string) $car->next_due_date?->toDateString() !== (string) $v->next_due_date?->toDateString()) {
                    $due['reminded_at'] = null;   // V-2: ميعاد جديد ← تذكير جديد
                }
                $car->forceFill($due)->saveQuietly();
            }
        });
    }
}
