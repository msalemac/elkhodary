<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Modules\System\Models\Concerns\LogsChanges;

/**
 * قسم في شجرة مفتوحة المستويات.
 * - key 🔒: الأقسام اللي النظام بيعتمد عليها — يتغيّر اسمها وترتيبها وتتخفى، بس ما تتمسحش.
 * - الخصائص: القسم بياخد خصائصه + خصائص كل الأقسام اللي فوقه (effectiveAttributes).
 */
class Category extends Model
{
    use LogsChanges;

    protected static string $logName = 'catalog';

    protected static string $logLabel = 'قسم';

    protected static array $logHidden = ['description', 'tree_path'];

    protected $fillable = ['parent_id', 'key', 'name', 'slug', 'icon', 'image', 'description', 'meta_title', 'meta_description', 'seo_text', 'is_visible', 'sort_order', 'show_price', 'max_discount', 'size_bar'];

    protected function casts(): array
    {
        return ['is_visible' => 'boolean', 'sort_order' => 'integer', 'depth' => 'integer', 'max_discount' => 'float', 'size_bar' => 'array'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    public function conditions(): BelongsToMany
    {
        return $this->belongsToMany(Condition::class, 'category_condition')
            ->withPivot('code_prefix')->orderBy('conditions.sort_order');
    }

    /** اسم العلاقة مش attributes عشان ما يتلخبطش مع خصائص الموديل نفسه في Laravel */
    public function catalogAttributes(): BelongsToMany
    {
        return $this->belongsToMany(Attribute::class, 'category_attribute')
            ->withPivot('is_required', 'is_variant_axis', 'sort_order')
            ->orderByPivot('sort_order');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    public function isSystem(): bool
    {
        return filled($this->key);
    }

    /** الأقسام اللي فوقه (من الجذر للأب) */
    /** FIX-128: إعداد أزرار المقاسات — بتاع القسم نفسه، ولو مالوش ← أقرب قسم فوقه عنده */
    public function sizeBarConfig(): ?array
    {
        foreach (array_reverse(array_merge($this->ancestors(), [$this])) as $c) {
            if (is_array($c->size_bar) && array_key_exists('enabled', $c->size_bar)) {
                return $c->size_bar['enabled'] ? $c->size_bar : null;
            }
        }

        return null;
    }

    public function ancestors(): array
    {
        $chain = [];
        $node = $this->parent;
        while ($node && count($chain) < 20) {
            array_unshift($chain, $node);
            $node = $node->parent;
        }

        return $chain;
    }

    /** IDs القسم وكل اللي تحته (عشان ما يبقاش أب لنفسه) */
    public function descendantIds(): array
    {
        $ids = [];
        $queue = [$this->id];
        while ($queue) {
            $children = DB::table('categories')->whereIn('parent_id', $queue)->pluck('id')->all();
            $ids = array_merge($ids, $children);
            $queue = $children;
        }

        return $ids;
    }

    /** "كاوتش ← استيراد" */
    public function fullName(string $sep = ' ← '): string
    {
        return implode($sep, array_merge(array_map(fn ($c) => $c->name, $this->ancestors()), [$this->name]));
    }

    /**
     * الخصائص الفعلية للقسم: خصائص الأب (والجد…) + خصائصه هو.
     * لو نفس الخاصية متحددة في أكتر من مستوى، الأقرب للقسم بيكسب (الإجباري والنسخ).
     */
    public function effectiveAttributes(): Collection
    {
        $byId = [];
        foreach (array_merge($this->ancestors(), [$this]) as $level) {
            foreach ($level->catalogAttributes as $attr) {
                $attr->inherited_from = $level->is($this) ? null : $level->name;
                $byId[$attr->id] = $attr;
            }
        }

        return new Collection(array_values($byId));
    }

    /** الحالات المتاحة: بتاعة القسم، ولو مالوش ← بتاعة أقرب قسم فوقه عنده حالات */
    public function effectiveConditions(): Collection
    {
        foreach (array_reverse(array_merge($this->ancestors(), [$this])) as $level) {
            if ($level->conditions->isNotEmpty()) {
                return $level->conditions;
            }
        }

        return new Collection();
    }

    /** بادئة الكود لحالة في القسم ده: القسم ← الأب… ← الحالة نفسها */
    public function codePrefixFor(Condition $condition): ?string
    {
        foreach (array_reverse(array_merge($this->ancestors(), [$this])) as $level) {
            $pivot = $level->conditions->firstWhere('id', $condition->id)?->pivot;
            if ($pivot && filled($pivot->code_prefix)) {
                return $pivot->code_prefix;
            }
        }

        return $condition->code_prefix;
    }

    /** خيارات القائمة المنسدلة بالشكل الشجري: "كاوتش ← استيراد" */
    public static function treeOptions(array $exceptIds = []): array
    {
        return static::query()->orderBy('tree_path')->get()
            ->reject(fn (Category $c) => in_array($c->id, $exceptIds, true))
            ->mapWithKeys(fn (Category $c) => [$c->id => str_repeat('— ', $c->depth) . $c->name])
            ->all();
    }

    /** يعيد حساب ترتيب الشجرة والعمق لكل الأقسام (الأقسام قليلة، فده سريع) */
    public static function rebuildTree(): void
    {
        $all = DB::table('categories')->orderBy('sort_order')->orderBy('id')->get(['id', 'parent_id', 'sort_order']);
        $byParent = $all->groupBy(fn ($c) => $c->parent_id ?? 0);

        $walk = function (int $parentId, string $prefix, int $depth) use (&$walk, $byParent) {
            foreach ($byParent->get($parentId, collect()) as $node) {
                $path = $prefix . sprintf('%05d%07d', $node->sort_order, $node->id) . '/';
                DB::table('categories')->where('id', $node->id)->update(['tree_path' => $path, 'depth' => $depth]);
                $walk($node->id, $path, $depth + 1);
            }
        };
        $walk(0, '', 0);
    }

    public static function makeSlug(?string $text): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_strtolower(trim((string) $text))), '-');
    }

    protected static function booted(): void
    {
        static::saving(function (Category $category) {
            $category->slug = static::makeSlug($category->slug ?: $category->name);
            // المفتاح 🔒 ما يتغيّرش بعد ما يتحط
            if ($category->exists && $category->isDirty('key') && filled($category->getOriginal('key'))) {
                $category->key = $category->getOriginal('key');
            }
        });

        static::saved(function (Category $category) {
            if ($category->wasRecentlyCreated || $category->wasChanged(['parent_id', 'sort_order'])) {
                static::rebuildTree();
            }
        });

        // 🔒 الأقسام الأساسية والأقسام اللي تحتها أقسام ما تتمسحش
        static::deleting(function (Category $category) {
            if ($category->isSystem() || $category->children()->exists()) {
                return false;
            }
        });

        static::deleted(fn () => static::rebuildTree());
    }
}
