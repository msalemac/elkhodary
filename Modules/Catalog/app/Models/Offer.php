<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * O-1: عرض/خصم للعميل. الصنف بياخد **أكبر** عرض شغال عليه (الأقرب مش مهم — الأوفر للعميل).
 * شغال = مفعّل + بدأ (أو من غير بداية) + ما خلصش (أو من غير نهاية).
 */
class Offer extends Model
{
    use \Modules\System\Models\Concerns\HasTrainingFlag;   // TR-1

    protected $fillable = ['title', 'description', 'type', 'value', 'applies_to', 'category_ids', 'brand_ids', 'item_ids',
        'badge_label', 'badge_color', 'image', 'starts_at', 'ends_at', 'is_active', 'show_on_page', 'sort_order'];

    protected function casts(): array
    {
        return ['value' => 'decimal:2', 'category_ids' => 'array', 'brand_ids' => 'array', 'item_ids' => 'array',
            'starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean', 'show_on_page' => 'boolean'];
    }

    public const APPLIES = ['all' => 'كل الأصناف', 'categories' => 'أقسام معيّنة', 'brands' => 'ماركات معيّنة', 'items' => 'أصناف معيّنة'];

    /** كاش للطلب الواحد (الكروت كتير في الصفحة) */
    private static ?Collection $live = null;

    protected static function booted(): void
    {
        static::saved(fn () => self::$live = null);
        static::deleted(fn () => self::$live = null);
    }

    public function scopeRunning(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    public static function live(): Collection
    {
        return self::$live ??= rescue(fn () => self::query()->running()->orderBy('sort_order')->orderByDesc('id')->get(), collect(), false);
    }

    public static function flush(): void
    {
        self::$live = null;
    }

    public function isRunning(): bool
    {
        return $this->is_active && (! $this->starts_at || $this->starts_at->lte(now())) && (! $this->ends_at || $this->ends_at->gte(now()));
    }

    public function appliesTo(Item $item): bool
    {
        return match ($this->applies_to) {
            'all' => true,
            'brands' => in_array((int) $item->brand_id, array_map('intval', $this->brand_ids ?? []), true),
            'items' => in_array((int) $item->id, array_map('intval', $this->item_ids ?? []), true),
            'categories' => (bool) array_intersect(array_map('intval', $this->category_ids ?? []), self::categoryChain($item)),
            default => false,
        };
    }

    /** القسم وكل اللي فوقه (عرض على "جنوط" بيمسك "جنوط ← أستوكات") */
    private static function categoryChain(Item $item): array
    {
        $c = $item->category;

        return $c ? array_map(fn ($x) => (int) $x->id, array_merge($c->ancestors(), [$c])) : [];
    }

    /** أكبر عرض على الصنف ($price عشان نقارن نسبة بمبلغ) */
    public static function bestFor(Item $item, ?float $price = null): ?self
    {
        return self::live()->filter(fn (self $o) => $o->appliesTo($item))
            ->sortByDesc(fn (self $o) => $price ? $price - $o->apply($price) : ($o->type === 'percent' ? (float) $o->value : 0))
            ->first();
    }

    public function apply(float $price): float
    {
        return $this->type === 'percent' ? round($price * (1 - min(100, (float) $this->value) / 100), 2) : max(0, $price - (float) $this->value);
    }

    public function label(): string
    {
        if (filled($this->badge_label)) {
            return $this->badge_label;
        }
        $v = rtrim(rtrim(number_format((float) $this->value, 2, '.', ','), '0'), '.');

        // ⁦…⁩ = الرقم والعلامة يتقروا شمال لليمين جوه الكلام العربي ("خصم 10%" مش "خصم %10")
        return $this->type === 'percent' ? t('offer.badge.percent', 'خصم :v%', ['v' => "\u{2066}{$v}"]) . "\u{2069}" : t('offer.badge.amount', 'خصم :v ج', ['v' => $v]);
    }

    /** أصناف العرض (للصفحة) */
    public function itemsQuery(Builder $q): Builder
    {
        return match ($this->applies_to) {
            'brands' => $q->whereIn('brand_id', $this->brand_ids ?? []),
            'items' => $q->whereIn('items.id', $this->item_ids ?? []),
            'categories' => $q->whereIn('primary_category_id', collect($this->category_ids ?? [])
                ->flatMap(fn ($id) => ($c = Category::find($id)) ? array_merge([$c->id], $c->descendantIds()) : [])->unique()->all()),
            default => $q,
        };
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->image) : null;
    }
}
