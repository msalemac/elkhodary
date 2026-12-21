<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Catalog\Support\Phone;
use Modules\System\Models\Concerns\LogsChanges;

/** 👥 عميل — بيتعمل لوحده من أول استفسار أو "بلّغني" (بالموبايل) */
class Customer extends Model
{
    use LogsChanges, \Modules\System\Models\Concerns\HasTrainingFlag;

    protected static string $logName = 'customers';

    protected static string $logLabel = 'عميل';

    protected $fillable = ['name', 'phone', 'governorate', 'notes', 'last_contact_at'];

    protected function casts(): array
    {
        return ['last_contact_at' => 'datetime'];
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class)->latest();
    }

    public function notifyRequests(): HasMany
    {
        return $this->hasMany(NotifyRequest::class)->latest();
    }

    /** نفس الموبايل = نفس العميل (الاسم والمحافظة بيتحدّثوا لو كانوا فاضيين) */
    public static function touchFromContact(string $name, string $phone, ?string $governorate): self
    {
        $customer = static::firstOrNew(['phone' => Phone::normalize($phone)]);
        $customer->name = $customer->name ?: $name;
        $customer->governorate = $governorate ?: $customer->governorate;
        $customer->last_contact_at = now();
        $customer->save();

        return $customer;
    }

    public function whatsappUrl(?string $text = null): string
    {
        return Phone::whatsapp($this->phone, $text);
    }
}
