<?php

namespace Modules\System\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\System\Support\Brand;

/**
 * إيميل عام بقالب الهوية (عربي RTL + ألوان ولوجو من اللوحة + نسخة نص عادي).
 * أي إشعار في المشروع (تواصل، استفسار، باسورد…) بيستخدمه أو بيورث منه.
 *
 *   Mail::to($email)->send(new SystemMessage(
 *       subjectLine: '…', heading: '…', lines: ['…', '…'],
 *       actionText: 'افتح', actionUrl: 'https://…',
 *   ));
 */
class SystemMessage extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $subjectLine,
        public string $heading,
        public array $lines = [],
        public ?string $actionText = null,
        public ?string $actionUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(
            view: 'system::mail.message',
            text: 'system::mail.message-text',
            with: ['brand' => Brand::data()],
        );
    }
}
