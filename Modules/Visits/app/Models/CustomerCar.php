<?php

namespace Modules\Visits\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Catalog\Models\Car;
use Modules\Catalog\Models\CarMake;
use Modules\Catalog\Models\Customer;
use Modules\Catalog\Support\Phone;
use Modules\System\Models\Concerns\LogsChanges;
use Modules\Visits\Support\Plate;

/** 🚗 عربية عميل (V-1) — الماركة والموديل والسنة إجباريين */
class CustomerCar extends Model
{
    use LogsChanges, \Modules\System\Models\Concerns\HasTrainingFlag;

    protected static string $logName = 'visits';

    protected static string $logLabel = 'عربية عميل';

    protected $fillable = ['customer_id', 'car_make_id', 'model', 'year', 'trim', 'car_id', 'plate_letters', 'plate_numbers', 'color',
        'tire_size', 'rim_diameter', 'tire_is_oe', 'odometer_last', 'next_due_date', 'next_due_km', 'notes'];

    protected function casts(): array
    {
        return ['next_due_date' => 'date', 'year' => 'integer', 'tire_is_oe' => 'boolean', 'reminded_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function make(): BelongsTo
    {
        return $this->belongsTo(CarMake::class, 'car_make_id');
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class)->latest('visited_at');
    }

    public function lastVisit(): HasOne
    {
        return $this->hasOne(Visit::class)->latestOfMany('visited_at');
    }

    public function label(): string
    {
        return trim(($this->make?->label() ?? '') . ' ' . $this->model . ' ' . $this->year . ($this->trim ? ' · ' . $this->trim : ''));
    }

    public function plate(): ?string
    {
        return Plate::label($this->plate_letters, $this->plate_numbers);
    }

    /** "هيونداي إلنترا 2018 — ع ص ب · 1234 — أحمد (0100…)" */
    public function fullLabel(): string
    {
        return $this->label() . ($this->plate() ? ' — ' . $this->plate() : '') . ($this->customer ? ' — ' . $this->customer->name . ' (' . $this->customer->phone . ')' : '');
    }

    /** بحث بالتليفون أو اللوحة أو الاسم أو الموديل */
    public function scopeSearch(Builder $q, string $s): Builder
    {
        $s = trim($s);
        $plate = Plate::fromSearch($s);
        $phone = Phone::normalize($s);

        return $q->where(function ($w) use ($s, $plate, $phone) {
            $w->whereHas('customer', fn ($c) => $c->where('name', 'like', "%{$s}%")
                ->when(strlen($phone) >= 4, fn ($c2) => $c2->orWhere('phone', 'like', "%{$phone}%")))
                ->orWhere('model', 'like', "%{$s}%");
            if (mb_strlen($plate) >= 2) {
                $w->orWhere('plate_norm', 'like', "%{$plate}%");
            }
        });
    }

    /** الربط ببيانات "اختار لعربيتك": نفس الماركة + الموديل + السنة جوه سنين العربية */
    public function resolveCatalogCar(): ?int
    {
        return rescue(fn () => Car::query()->where('car_make_id', $this->car_make_id)
            ->where(fn ($w) => $w->where('model', $this->model)->orWhere('model_ar', $this->model))
            ->where('year_from', '<=', $this->year)->where(fn ($w) => $w->whereNull('year_to')->orWhere('year_to', '>=', $this->year))
            ->when($this->trim, fn ($q) => $q->orderByRaw('trim = ? desc', [$this->trim]))
            ->value('id'), null, false);
    }

    /** عميل جديد أو موجود (بالموبايل) + عربيته */
    public static function createWithCustomer(array $d): self
    {
        $customer = Customer::touchFromContact((string) $d['customer_name'], (string) $d['customer_phone'], null);
        unset($d['customer_name'], $d['customer_phone']);

        return static::create(['customer_id' => $customer->id] + $d);
    }

    protected static function booted(): void
    {
        static::saving(function (CustomerCar $c) {
            $c->plate_letters = Plate::letters($c->plate_letters) ?: null;
            $c->plate_numbers = Plate::numbers($c->plate_numbers) ?: null;
            $c->plate_norm = Plate::norm($c->plate_letters, $c->plate_numbers);
            $c->tire_size = $c->tire_size ? strtoupper(str_replace(' ', '', $c->tire_size)) : null;
            if (! $c->car_id || $c->isDirty(['car_make_id', 'model', 'year', 'trim'])) {
                $c->car_id = $c->resolveCatalogCar();
            }
            if ($c->tire_size && ! $c->rim_diameter && ($p = \Modules\Catalog\Support\TireMath::parseSize($c->tire_size))) {
                $c->rim_diameter = (int) $p[2];
            }
            // ميعاد جديد ← التذكير القديم ما يحسبش
            if ($c->isDirty('next_due_date')) {
                $c->reminded_at = null;
            }
        });
        // V-2: "المقاس ده الأصلي" بيكمّل "اختار لعربيتك" (الفاضي بس)
        static::saved(function (CustomerCar $c) {
            if ($c->wasChanged(['tire_size', 'tire_is_oe', 'car_id']) && \Modules\Visits\Support\FitmentFeed::on()) {
                rescue(fn () => \Modules\Visits\Support\FitmentFeed::fromCar($c), report: false);
            }
        });
    }

    /** V-2: رسالة التذكير بالضبط */
    public function reminderUrl(): ?string
    {
        if (! $this->customer?->phone) {
            return null;
        }
        $s = \Modules\Visits\Settings\VisitsSettings::get();
        $tpl = $s?->remind_template ?: 'أهلًا {name}، ميعاد ضبط زوايا عربيتك {car} قرّب. تحب نحجزلك ميعاد؟';
        $last = $this->visits()->value('visited_at');
        $text = strtr($tpl, ['{name}' => $this->customer->name, '{car}' => $this->label(),
            '{date}' => $last ? \Illuminate\Support\Carbon::parse($last)->format('Y-m-d') : '—', '{km}' => $this->next_due_km ? number_format($this->next_due_km) : '—']);

        return $this->customer->whatsappUrl($text);
    }
}
