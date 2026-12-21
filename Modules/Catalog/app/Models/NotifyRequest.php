<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Catalog\Support\Phone;
use Modules\Catalog\Support\Storefront;
use Modules\System\Models\Concerns\LogsChanges;

/** 🔔 "بلّغني لما ييجي" — بيتطابق لوحده مع أي صنف بيتنشر (NotifyMatcher) والموظف بيبلّغ العميل على واتساب */
class NotifyRequest extends Model
{
    use LogsChanges, \Modules\System\Models\Concerns\HasTrainingFlag;

    protected static string $logName = 'notify_requests';

    protected static string $logLabel = 'طلب بلّغني';

    public const DAYS = 30;

    public const STATUSES = ['waiting' => 'مستني', 'matched' => 'وصل مطابق', 'notified' => 'اتبلّغ', 'closed' => 'مقفول'];

    public const STATUS_COLORS = ['waiting' => 'gray', 'matched' => 'danger', 'notified' => 'success', 'closed' => 'gray'];

    protected $fillable = ['customer_id', 'category_id', 'condition_id', 'filters', 'name', 'phone', 'governorate', 'status',
        'matched_item_id', 'matched_at', 'notified_at', 'expires_at', 'staff_notes', 'ip'];

    protected function casts(): array
    {
        return ['filters' => 'array', 'matched_at' => 'datetime', 'notified_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function condition(): BelongsTo
    {
        return $this->belongsTo(Condition::class);
    }

    public function matchedItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'matched_item_id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', 'waiting')->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** "كاوتش · العرض 205 · الارتفاع 55 · استيراد" */
    public function wanted(): string
    {
        $attrs = Attribute::query()->whereIn('key', array_keys((array) $this->filters))->pluck('name', 'key');
        $parts = collect((array) $this->filters)->map(fn ($v, $k) => ($attrs[$k] ?? $k) . ' ' . $v)->values()->all();

        return implode(' · ', array_filter(array_merge([$this->category?->name], $parts, [$this->condition?->name])));
    }

    public function whatsappUrl(): string
    {
        $text = 'أهلًا ' . $this->name . '، معاك مركز الخضري — وصل اللي كنت طالبه (' . $this->wanted() . ')'
            . ($this->matchedItem ? ': ' . Storefront::itemUrl($this->matchedItem) : '');

        return Phone::whatsapp($this->phone, $text);
    }
}
