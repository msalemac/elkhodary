<?php

namespace Modules\Catalog\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Catalog\Support\Phone;
use Modules\System\Models\Concerns\LogsChanges;

/** 📞 استفسار / "اطلب نكلمك" من الموقع */
class Inquiry extends Model
{
    use LogsChanges, \Modules\System\Models\Concerns\HasTrainingFlag;

    protected static string $logName = 'inquiries';

    protected static string $logLabel = 'استفسار';

    /** المسار (CLOSE-2 — 01 §15): جديد ← اتكلّمنا ← اتسعّر ← اتباع / ضاع */
    public const STATUSES = ['new' => 'جديد', 'contacted' => 'اتكلّمنا معاه', 'priced' => 'اتسعّر', 'won' => 'اتباع ✓', 'lost' => 'ضاع'];

    public const STATUS_COLORS = ['new' => 'danger', 'contacted' => 'warning', 'priced' => 'info', 'won' => 'success', 'lost' => 'gray'];

    public const LOST_REASONS = ['price' => 'السعر', 'not_available' => 'المقاس/الطقم مش متوفر', 'elsewhere' => 'اشترى من مكان تاني',
        'no_answer' => 'مابيردّش', 'just_asking' => 'بيسأل بس', 'later' => 'هيرجع بعدين', 'other' => 'سبب تاني', 'old' => 'مقفول (قبل التحديث)'];

    public const CHANNELS = ['site' => 'الموقع', 'whatsapp' => 'واتساب', 'phone' => 'تليفون', 'walkin' => 'زيارة للمركز', 'social' => 'فيسبوك/سوشيال'];

    public const SOURCES = ['callback' => 'اطلب نكلمك', 'contact' => 'صفحة التواصل', 'panel' => 'من اللوحة'];

    /** الميعاد المناسب للمكالمة (01 §15) — الكلام نفسه من النصوص store.cb.time.* */
    public const TIMES = ['now' => 'في أقرب وقت', 'morning' => 'الصبح (10 – 1)', 'afternoon' => 'الضهر (1 – 5)', 'evening' => 'بالليل (5 – 10)'];

    protected $fillable = ['customer_id', 'item_id', 'name', 'phone', 'governorate', 'subject', 'message', 'preferred_time', 'source', 'status',
        'handled_by', 'contacted_at', 'staff_notes', 'ip', 'channel', 'lost_reason', 'lost_note', 'priced_at', 'closed_at'];

    protected function casts(): array
    {
        return ['contacted_at' => 'datetime', 'priced_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function whatsappUrl(): string
    {
        return Phone::whatsapp($this->phone, 'أهلًا ' . $this->name . '، معاك مركز الخضري بخصوص استفسارك' . ($this->subject ? ' عن ' . $this->subject : '') . '.');
    }

    public function markContacted(): void
    {
        $this->moveTo('contacted');
    }

    /** نقل في المسار (الكانبان والأزرار) — الوقت والموظف بيتسجّلوا لوحدهم */
    public function moveTo(string $status, ?string $reason = null, ?string $note = null): void
    {
        if (! isset(self::STATUSES[$status])) {
            return;
        }
        $data = ['status' => $status, 'handled_by' => $this->handled_by ?? auth()->id()];
        if ($status !== 'new' && ! $this->contacted_at) {
            $data['contacted_at'] = now();
        }
        if ($status === 'priced' && ! $this->priced_at) {
            $data['priced_at'] = now();
        }
        $data['closed_at'] = in_array($status, ['won', 'lost'], true) ? ($this->closed_at ?? now()) : null;
        $data['lost_reason'] = $status === 'lost' ? ($reason ?: 'other') : null;
        $data['lost_note'] = $status === 'lost' ? $note : null;
        $this->update($data);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['new', 'contacted', 'priced'], true);
    }
}
