<?php

namespace Modules\TradeIn\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** ♻️ طلب "بيع طقمك القديم" (L-1) */
class TradeIn extends Model
{
    use \Modules\System\Models\Concerns\HasTrainingFlag;   // TR-1

    public const KINDS = ['set' => 'جنوط بالكاوتش', 'rims' => 'جنوط بس', 'tires' => 'كاوتش بس'];

    public const STATUSES = ['new' => 'جديد', 'reviewing' => 'بنقيّمه', 'offered' => 'اتبعت عرض', 'accepted' => 'وافق ✓', 'rejected' => 'مش مناسب', 'converted' => 'اتحوّل لصنف'];

    public const COLORS = ['new' => 'danger', 'reviewing' => 'warning', 'offered' => 'info', 'accepted' => 'success', 'rejected' => 'gray', 'converted' => 'success'];

    protected $fillable = ['name', 'phone', 'governorate', 'kind', 'size', 'brand', 'qty', 'year', 'notes', 'photos', 'asking_price',
        'status', 'offer_price', 'offer_note', 'offered_at', 'staff_notes', 'handled_by', 'item_id', 'ip'];

    protected $casts = ['photos' => 'array', 'offered_at' => 'datetime', 'asking_price' => 'decimal:2', 'offer_price' => 'decimal:2'];

    protected static function booted(): void
    {
        static::creating(function (self $t) {
            if (blank($t->number)) {
                $last = (int) preg_replace('/\D/', '', (string) static::query()->orderByDesc('id')->value('number'));
                $t->number = 'TR-' . str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'handled_by');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(\Modules\Catalog\Models\Item::class);
    }

    public function whatsapp(?string $text = null): string
    {
        return class_exists(\Modules\Catalog\Support\Phone::class) ? \Modules\Catalog\Support\Phone::whatsapp($this->phone, $text)
            : 'https://wa.me/2' . ltrim(preg_replace('/\D/', '', $this->phone), '2') . ($text ? '?text=' . rawurlencode($text) : '');
    }
}
