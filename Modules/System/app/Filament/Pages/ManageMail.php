<?php

namespace Modules\System\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Mail;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Settings\MailSettings;

class ManageMail extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = MailSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'البريد';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'الإعدادات';
    }

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-envelope';
    }

    public static function getNavigationSort(): ?int
    {
        return 4;
    }

    public function getTitle(): string
    {
        return 'إعدادات البريد';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTest')
                ->label('إرسال رسالة تجربة')
                ->icon('heroicon-o-paper-airplane')
                ->modalDescription('بتتبعت فورًا بالإعدادات المحفوظة (احفظ الأول لو غيّرت حاجة)')
                ->modalSubmitActionLabel('إرسال')
                ->schema([
                    TextInput::make('to')->label('إلى')->email()->required()
                        ->default(fn () => auth()->user()?->email)
                        ->helperText('لاختبار الوصول: إيميل من mail-tester.com'),
                ])
                ->action(function (array $data): void {
                    try {
                        Mail::raw(
                            "دي رسالة تجربة من لوحة تحكم " . config('app.name') . ".\n"
                            . 'وقت الإرسال: ' . now()->format('Y-m-d H:i') . "\n"
                            . 'لو وصلتك في الـ Inbox يبقى البريد شغال ✓',
                            fn ($m) => $m->to($data['to'])->subject('رسالة تجربة — ' . config('app.name'))
                        );

                        activity('mail')->causedBy(auth()->user())
                            ->withProperties(['to' => $data['to']])
                            ->log('رسالة تجربة');

                        Notification::make()->success()
                            ->title('اتبعتت ✓')
                            ->body('شوف الـ Inbox (والـ Spam) لـ ' . $data['to'])
                            ->send();
                    } catch (\Throwable $e) {
                        // التفاصيل الفنية (السيرفر، البورت…) في storage/logs بس — ما بتظهرش في اللوحة لأي حد
                        report($e);
                        Notification::make()->danger()->persistent()
                            ->title('فشل الإرسال')
                            ->body('البريد مش قادر يبعت دلوقتي — بلّغ المطوّر (التفاصيل في سجل الأخطاء على السيرفر).')
                            ->send();
                    }
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('الإرسال')
                ->columns(2)
                ->schema([
                    TextInput::make('from_name')->label('اسم المرسل')->maxLength(100)
                        ->placeholder('لو فاضي ← اسم الموقع من الهوية'),
                    TextInput::make('reply_to')->label('الرد يروح على')->email()->maxLength(150)
                        ->placeholder('لو فاضي ← نفس عنوان الإرسال')
                        ->helperText('مثلاً إيميل المبيعات — عشان رد العميل يوصل لحد فعلًا'),
                    TagsInput::make('notify_emails')->label('الإشعارات بتوصل لـ')
                        ->placeholder('اكتب الإيميل واضغط Enter')
                        ->nestedRecursiveRules(['email', 'max:150'])
                        ->helperText('رسايل التواصل والاستفسارات · لو فاضية ← أول إيميل ظاهر في صفحة التواصل')
                        ->columnSpanFull(),
                ]),

        ]);
    }
}
