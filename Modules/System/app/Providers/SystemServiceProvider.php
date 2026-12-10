<?php

namespace Modules\System\Providers;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\System\Settings\GeneralSettings;
use Modules\System\Settings\MailSettings;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * مزوّد موديول System — متسجّل في Modules/System/module.json (providers).
 */
class SystemServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // إعدادات البريد من اللوحة بتتطبّق لحظة الإرسال (مش وقت تشغيل التطبيق)
        // ← مفيش استعلام زيادة في كل طلب، ومفيش مشكلة لو جدول الإعدادات لسه مش موجود
        Event::listen(MessageSending::class, function (MessageSending $event): void {
            $message = $event->message;
            if (! $message instanceof Email) {
                return;
            }

            try {
                $mail = app(MailSettings::class);
                $siteName = app(GeneralSettings::class)->site_name;
            } catch (\Throwable) {
                return;
            }

            // اسم المرسل: بيتغيّر بس لو الرسالة طالعة من العنوان الافتراضي
            $fromAddress = (string) config('mail.from.address');
            $name = $mail->from_name ?: ($siteName ?: (string) config('mail.from.name'));
            foreach ($message->getFrom() as $from) {
                if (strcasecmp($from->getAddress(), $fromAddress) === 0) {
                    $message->from(new Address($fromAddress, $name));
                    break;
                }
            }

            // الرد: بس لو الرسالة نفسها ما حددتش reply-to
            if ($mail->reply_to && $message->getReplyTo() === []) {
                $message->replyTo($mail->reply_to);
            }
        });
    }
}
