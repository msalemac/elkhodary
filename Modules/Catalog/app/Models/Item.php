<?php

namespace Modules\Catalog\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Catalog\Support\ItemCode;
use Modules\Catalog\Support\Watermark;
use Modules\System\Models\Concerns\LogsChanges;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * الصنف الأساسي. المخزون والأسعار والفواتير على النسخ (ItemVariant) — وكل صنف ليه نسخة افتراضية دايمًا.
 */
class Item extends Model implements HasMedia
{
    use InteractsWithMedia;
    use LogsChanges;
    use SoftDeletes;

    protected static string $logName = 'catalog';

    protected static string $logLabel = 'صنف';

    protected static array $logHidden = ['description', 'internal_notes', 'review_note'];

    protected $fillable = [
        'code', 'primary_category_id', 'condition_id', 'brand_id', 'title', 'slug', 'summary', 'description',
        'sale_mode', 'set_size', 'status', 'review_note', 'is_featured', 'warranty', 'video_url',
        'internal_notes', 'published_at', 'is_training',
    ];

    protected function casts(): array
    {
        return [
            'review_note' => 'array', 'is_featured' => 'boolean', 'has_variants' => 'boolean',
            'is_training' => 'boolean', 'published_at' => 'datetime', 'set_size' => 'integer',
        ];
    }

    public static function statuses(): array
    {
        return [
            'draft' => 'مسودة',
            'in_review' => 'مستني مراجعة',
            'returned' => 'راجع للتعديل',
            'available' => 'متاح',
            'reserved' => 'محجوز',
            'sold' => 'اتباع',
            'hidden' => 'مخفي',
        ];
    }

    public static function statusColors(): array
    {
        return [
            'draft' => 'gray', 'in_review' => 'warning', 'returned' => 'danger', 'available' => 'success',
            'reserved' => 'info', 'sold' => 'gray', 'hidden' => 'gray',
        ];
    }

    public static function saleModes(): array
    {
        return ['single' => 'بالقطعة', 'set_only' => 'طقم كامل بس'];
    }

    // ===== الصور والفيديو (spatie/laravel-medialibrary) =====

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('video')
            ->singleFile()
            ->acceptsMimeTypes(['video/mp4']);
    }

    /**
     * thumb: مربع صغير للوحة والكروت (فوري) · web: للموقع بالعلامة المائية (في الطابور — بتظهر خلال دقيقة)
     * أي تغيير في العلامة المائية ← php artisan media-library:regenerate
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        if ($media && ! str_starts_with((string) $media->mime_type, 'image/')) {
            return;
        }

        $this->addMediaConversion('thumb')
            ->width(400)->height(400)
            ->format('webp')
            ->nonQueued();

        Watermark::apply(
            $this->addMediaConversion('web')->width(1600)->format('webp')
        );
    }

    /** أول صورة (للكارت والجدول) */
    public function coverUrl(string $conversion = 'thumb'): ?string
    {
        $media = $this->getFirstMedia('images');

        return $media ? ($media->hasGeneratedConversion($conversion) ? $media->getUrl($conversion) : $media->getUrl()) : null;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'primary_category_id');
    }

    public function extraCategories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_item');
    }

    public function condition(): BelongsTo
    {
        return $this->belongsTo(Condition::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ItemVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    public function defaultVariant(): HasOne
    {
        return $this->hasOne(ItemVariant::class)->where('is_default', true);
    }

    public function units(): HasMany
    {
        return $this->hasMany(ItemUnit::class)->orderBy('sort_order')->orderBy('id');
    }

    public function attributeValues(): HasMany
    {
        return $this->hasMany(ItemAttributeValue::class);
    }

    public function scopeStatus(Builder $q, string ...$statuses): Builder
    {
        return $q->whereIn('status', $statuses);
    }

    /** الكمية الكلية (كل النسخ) بالوحدة الأساسية */
    public function totalStock(): float
    {
        return (float) $this->variants->sum('stock_qty');
    }

    /** النسخة الافتراضية (بتتعمل لو مش موجودة) */
    public function ensureDefaultVariant(): ItemVariant
    {
        $default = $this->variants()->where('is_default', true)->first();
        if ($default) {
            return $default;
        }

        return $this->variants()->create([
            'sku' => $this->code, 'is_default' => true, 'is_visible' => true, 'is_training' => $this->is_training,
        ]);
    }

    /** الوحدة الأساسية "قطعة" (بتتعمل لو مفيش وحدات) */
    public function ensureBaseUnit(): void
    {
        if (! $this->units()->where('is_base', true)->exists()) {
            $this->units()->create(['name' => 'قطعة', 'factor' => 1, 'is_base' => true, 'purchasable' => true, 'sellable' => true]);
        }
    }

    public static function makeSlug(string $title, string $code): string
    {
        $base = Category::makeSlug($title);

        return trim(mb_substr($base, 0, 200), '-') . '-' . strtolower($code);
    }

    protected static function booted(): void
    {
        static::creating(function (Item $item) {
            if (blank($item->code)) {
                $item->code = ItemCode::next($item);
            }
            $item->created_by ??= auth()->id();
        });

        static::saving(function (Item $item) {
            $item->slug = static::makeSlug((string) $item->title, (string) $item->code);
            if ($item->status === 'available' && ! $item->published_at) {
                $item->published_at = now();
            }
        });

        static::created(function (Item $item) {
            $item->ensureDefaultVariant();
            $item->ensureBaseUnit();
        });
    }
}
