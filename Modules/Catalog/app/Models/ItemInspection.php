<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** تقرير فحص الصنف (واحد لكل صنف) — كله اختياري */
class ItemInspection extends Model
{
    protected $fillable = ['item_id', 'skipped', 'dot_week', 'dot_year', 'dot_photo', 'overall_grade', 'repairs', 'checks', 'notes'];

    protected function casts(): array
    {
        return ['skipped' => 'boolean', 'repairs' => 'array', 'checks' => 'array', 'dot_week' => 'integer', 'dot_year' => 'integer'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function wheels(): HasMany
    {
        return $this->hasMany(ItemInspectionWheel::class, 'inspection_id')->orderBy('position');
    }

    /** "3523" ← الأسبوع 35 من 2023 */
    public function dotCode(): ?string
    {
        return ($this->dot_week && $this->dot_year)
            ? str_pad((string) $this->dot_week, 2, '0', STR_PAD_LEFT) . substr((string) $this->dot_year, -2)
            : null;
    }

    /** أقل نسبة مداس (للكارت: "المداس من 75%") */
    public function minTreadPct(): ?int
    {
        $min = $this->wheels->pluck('tread_pct')->filter(fn ($v) => $v !== null)->min();

        return $min === null ? null : (int) $min;
    }
}
