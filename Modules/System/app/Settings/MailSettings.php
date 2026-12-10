<?php

namespace Modules\System\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * البريد — الجزء اللي يتغيّر من اللوحة.
 * بيانات SMTP والباسورد في .env بس (docs/03 — الإيميل)، ومش بتتحفظ هنا أبدًا.
 */
class MailSettings extends Settings
{
    /** اسم المرسل (لو فاضي ← اسم الموقع من الهوية) */
    public ?string $from_name;

    /** الرد بيروح فين (لو فاضي ← نفس عنوان الإرسال) */
    public ?string $reply_to;

    /** الإيميلات اللي بتستلم الإشعارات (رسايل التواصل، الاستفسارات…) */
    public array $notify_emails;

    /** المستلمين الفعليين: القائمة دي، ولو فاضية ← أول إيميل ظاهر في صفحة التواصل */
    public function recipients(): array
    {
        $list = array_values(array_filter($this->notify_emails, fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
        if ($list !== []) {
            return $list;
        }

        try {
            foreach (app(ContactSettings::class)->emails as $row) {
                $email = is_array($row) ? ($row['email'] ?? null) : $row;
                if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return [$email];
                }
            }
        } catch (\Throwable) {
            // الإعدادات لسه مش متعملة
        }

        return [];
    }

    public static function group(): string
    {
        return 'mail';
    }
}
