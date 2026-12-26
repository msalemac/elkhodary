<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\System\Models\Concerns\LogsChanges;

/** 🚗 عربية (موديل × سنين × فئة) لـ "اختار لعربيتك" (STEP 23) */
class Car extends Model
{
    use LogsChanges;

    protected static string $logName = 'cars';

    protected static string $logLabel = 'عربية';

    public const SOURCES = ['ankusi' => 'ANKUSI', 'manual' => 'يدوي', 'visit' => 'من زيارة'];

    /** F-81: نوع التثبيت */
    public const LUG_TYPES = ['nut' => 'صواميل', 'bolt' => 'مسامير'];

    public const SEATS = ['cone' => 'مخروطية', 'ball' => 'كروية (بلية)', 'flat' => 'مسطحة'];

    protected $fillable = ['car_make_id', 'model', 'model_ar', 'year_from', 'year_to', 'trim', 'chassis_code',
        'bolt_pattern', 'lug_count', 'center_bore', 'center_bore_rear', 'oe_wheels', 'flush_wheel', 'max_wheel',
        'offset_min', 'offset_max', 'rim_sizes', 'tire_sizes', 'nut_thread', 'nut_seat', 'lug_type', 'bolt_length', 'has_tpms',
        'source', 'source_url', 'external_key', 'is_locked', 'notes'];

    protected function casts(): array
    {
        return ['oe_wheels' => 'array', 'rim_sizes' => 'array', 'tire_sizes' => 'array', 'has_tpms' => 'boolean',
            'is_locked' => 'boolean', 'center_bore' => 'float', 'center_bore_rear' => 'float', 'bolt_length' => 'float'];
    }

    public function make(): BelongsTo
    {
        return $this->belongsTo(CarMake::class, 'car_make_id');
    }

    public function years(): string
    {
        return $this->year_to === null ? "{$this->year_from}–" : ($this->year_to === $this->year_from ? (string) $this->year_from : "{$this->year_from}–{$this->year_to}");
    }

    public function label(): string
    {
        return trim(($this->make?->label() ?? '') . ' ' . ($this->model_ar ?: $this->model) . ' ' . $this->years() . ($this->trim ? ' · ' . $this->trim : ''));
    }

    /** "17x7.5J ET45" للجنط الأصلي الأول */
    public function oeLabel(): ?string
    {
        $w = $this->oe_wheels[0] ?? null;

        return $w ? trim(($w['d'] ?? '?') . 'x' . ($w['w'] ?? '?') . 'J' . (isset($w['et']) ? ' ET' . $w['et'] : '')) : null;
    }
}
