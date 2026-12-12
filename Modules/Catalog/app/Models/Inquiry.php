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
    use LogsChanges;

    protected static string $logName = 'inquiries';

    protected static string $logLabel = 'استفسار';

    public const STATUSES = ['new' => 'جديد', 'contacted' => 'اتكلّمنا معاه', 'closed' => 'مقفول'];

    public const STATUS_COLORS = ['new' => 'danger', 'contacted' => 'warning', 'closed' => 'success'];

    public const SOURCES = ['callback' => 'اطلب نكلمك', 'contact' => 'صفحة التواصل'];

    /** الميعاد المناسب للمكالمة (01 §15) — الكلام نفسه من النصوص store.cb.time.* */
    public const TIMES = ['now' => 'في أقرب وقت', 'morning' => 'الصبح (10 – 1)', 'afternoon' => 'الضهر (1 – 5)', 'evening' => 'بالليل (5 – 10)'];

    protected $fillable = ['customer_id', 'item_id', 'name', 'phone', 'governorate', 'subject', 'message', 'preferred_time', 'source', 'status',
        'handled_by', 'contacted_at', 'staff_notes', 'ip'];

    protected function casts(): array
    {
        return ['contacted_at' => 'datetime'];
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
        $this->update(['status' => 'contacted', 'contacted_at' => now(), 'handled_by' => auth()->id()]);
    }
}
