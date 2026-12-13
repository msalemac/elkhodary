<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Support\TireMath;

/**
 * 📋 سطر مقترح (CARS-1): جيل موديل × سنين ← PCD/سنتر/صامولة/ET/مقاسات + المصدر.
 * ما بيتطبّقش على العربيات غير لما تدوس "طبّق" — وتقدر تعدّله من خبرتك الأول.
 */
class CarSuggestion extends Model
{
    public const STATUS = ['new' => 'مقترح', 'edited' => 'معدّل منك', 'applied' => 'متطبّق', 'skipped' => 'متخطّى'];

    protected $fillable = ['make', 'model', 'label_ar', 'gen', 'year_from', 'year_to', 'bolt_pattern', 'center_bore', 'nut_thread',
        'offset_min', 'offset_max', 'tire_sizes', 'source_url', 'note', 'needs_check', 'status', 'applied_at', 'applied_cars'];

    protected function casts(): array
    {
        return ['tire_sizes' => 'array', 'needs_check' => 'boolean', 'center_bore' => 'float', 'applied_at' => 'datetime'];
    }

    public function label(): string
    {
        return trim(($this->label_ar ?: "{$this->make} {$this->model}") . ($this->gen ? " ({$this->gen})" : '')) . ' ' . $this->years();
    }

    public function years(): string
    {
        return $this->year_from . '–' . ($this->year_to ?? 'الآن');
    }

    /** العربيات اللي "سنة بدايتها" جوه سنين الجيل ده (عشان الأجيال ما تتداخلش) */
    public function carsQuery(): Builder
    {
        $kw = '%' . addcslashes($this->model, '%_\\') . '%';

        return Car::query()
            ->whereHas('make', fn ($m) => $m->where('name', $this->make))
            ->where(fn ($w) => $w->where('model', 'like', $kw)->orWhere('model_ar', 'like', $kw))
            // أول جيل: كمان العربيات اللي بدأت قبله وكمّلت جواه (زي E90 2005–2011)
            ->when($this->isFirstGen(),
                fn ($q) => $q->where(fn ($w) => $w->whereNull('year_to')->orWhere('year_to', '>=', $this->year_from)),
                fn ($q) => $q->where('year_from', '>=', $this->year_from))
            ->when($this->year_to, fn ($q) => $q->where('year_from', '<=', $this->year_to));
    }

    /** مفيش جيل أقدم منه لنفس الموديل في الجدول */
    public function isFirstGen(): bool
    {
        return ! static::query()->where('make', $this->make)->where('model', $this->model)
            ->where('year_from', '<', $this->year_from)->whereKeyNot($this->getKey())->exists();
    }

    /** M12 x 1.5 ← M12x1.5 */
    public static function thread(?string $t): ?string
    {
        $t = strtoupper(preg_replace('/\s+/', '', (string) $t));

        return $t === '' ? null : $t;
    }

    /** @return list<int> أقطار الجنوط من المقاسات (للعربيات اللي مالهاش أقطار) */
    public function rimDiameters(): array
    {
        $d = [];
        foreach ((array) $this->tire_sizes as $s) {
            if ($p = TireMath::parseSize($s)) {
                $d[] = $p[2];
            }
        }
        $d = array_values(array_unique($d));
        sort($d);

        return $d;
    }

    /** القيم اللي هتتكتب في العربية (الفاضي من السطر ما بيتكتبش) */
    public function carValues(): array
    {
        $pcd = $this->bolt_pattern ? str_replace(['×', 'X', ' '], ['x', 'x', ''], $this->bolt_pattern) : null;

        return array_filter([
            'bolt_pattern' => $pcd,
            'lug_count' => $pcd && preg_match('/^(\d+)x/', $pcd, $m) ? (int) $m[1] : null,
            'center_bore' => $this->center_bore,
            'nut_thread' => self::thread($this->nut_thread),
            'offset_min' => $this->offset_min,
            'offset_max' => $this->offset_max,
            'tire_sizes' => $this->tire_sizes ? array_values($this->tire_sizes) : null,
            'rim_sizes' => $this->rimDiameters() ?: null,
        ], fn ($v) => $v !== null && $v !== []);
    }

    /**
     * طبّق على العربيات: الفاضي بيتملا دايمًا · الموجود بيتكتب فوقه بس لو اخترت.
     *
     * @return int عدد العربيات اللي اتغيّرت
     */
    public function applyToCars(bool $overSizes = false, bool $overWheel = false): int
    {
        $vals = $this->carValues();
        $n = 0;
        foreach ($this->carsQuery()->get() as $car) {
            $set = [];
            foreach ($vals as $k => $v) {
                $empty = $car->{$k} === null || $car->{$k} === '' || $car->{$k} === [];
                $over = in_array($k, ['tire_sizes', 'rim_sizes'], true) ? $overSizes : $overWheel;
                if ($empty || $over) {
                    $set[$k] = $v;
                }
            }
            if (! $set) {
                continue;
            }
            if (! $car->source_url && $this->source_url) {
                $set['source_url'] = $this->source_url;
            }
            $car->forceFill($set + ['is_locked' => true])->save();
            $n++;
        }
        $this->forceFill(['status' => 'applied', 'applied_at' => now(), 'applied_cars' => $n])->save();
        rescue(fn () => activity('fitment')->causedBy(auth()->user())->performedOn($this)
            ->withProperties(['cars' => $n, 'over_sizes' => $overSizes, 'over_wheel' => $overWheel])
            ->log('طبّق مقترح: ' . $this->label()), report: false);

        return $n;
    }

    /** موديل مش موجود في البيانات خالص ← عربية يدوي من السطر */
    public function createCar(): Car
    {
        $make = CarMake::fromSource($this->make);
        $car = Car::create(['car_make_id' => $make->id, 'model' => $this->model,
            'model_ar' => $this->label_ar ? trim(str_replace((string) $make->name_ar, '', $this->label_ar)) ?: null : null,
            'year_from' => $this->year_from, 'year_to' => $this->year_to, 'trim' => $this->gen,
            'source' => 'manual', 'source_url' => $this->source_url, 'is_locked' => true,
            'notes' => 'من جدول المقترحات (CARS-1)'] + $this->carValues());
        $this->forceFill(['status' => 'applied', 'applied_at' => now(), 'applied_cars' => 1])->save();
        rescue(fn () => activity('fitment')->causedBy(auth()->user())->performedOn($car)->log('عربية من مقترح: ' . $this->label()), report: false);

        return $car;
    }
}
