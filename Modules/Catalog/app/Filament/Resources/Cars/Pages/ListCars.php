<?php

namespace Modules\Catalog\Filament\Resources\Cars\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\HtmlString;
use Modules\Catalog\Filament\Resources\Cars\CarResource;
use Modules\Catalog\Settings\FitmentSettings;

class ListCars extends ListRecords
{
    protected static string $resource = CarResource::class;

    public function getSubheading(): ?string
    {
        $s = rescue(fn () => app(FitmentSettings::class), null, false);

        if (filled($s?->import_requested)) {
            return '⏳ فيه طلب ' . ($s->import_requested === 'apply' ? 'تحديث' : 'ملخص') . ' متسجّل من ' . $s->import_requested_at . ' — بيتنفّذ في الخلفية والنتيجة في الجرس 🔔';
        }

        return $s?->last_import_at
            ? 'آخر تحديث من ANKUSI: ' . $s->last_import_at . ' · النسخة ' . $s->last_import_version . ' · أي تعديل يدوي بيقفل السطر 🔒'
            : 'لسه ما اتعملش استيراد — دوس "🔄 تحديث بيانات العربيات" (أو من الترمينال: php artisan fitment:import-ankusi)';
    }

    protected function getHeaderActions(): array
    {
        $s = rescue(fn () => app(FitmentSettings::class), null, false);
        $pending = filled($s?->import_requested);

        return [
            ...array_filter([\Modules\System\Support\Help::fieldAction('fit.update_check')?->label('التحديث إزاي؟')->button()->outlined()]),   // FIX-57: ⓘ
            // FIX-44: الزرار ما بيعملش أي حاجة تقيلة في المتصفح (10 آلاف سطر كانت بتوقّع الطلب) —
            // بيسجّل طلب ← schedule:run بينفّذه في الخلفية خلال دقيقة ← النتيجة توصلك في الجرس 🔔
            Action::make('import')->label($pending ? '⏳ التحديث مستني التنفيذ…' : '🔄 تحديث بيانات العربيات')->color($pending ? 'gray' : 'info')
                ->visible(fn () => auth()->user()?->hasRole('developer') || auth()->user()?->can('Update:Car'))
                ->modalHeading('تحديث بيانات العربيات من ANKUSI')
                ->modalDescription(fn () => $this->infoHtml())
                ->schema([
                    Radio::make('mode')->label('عايز إيه؟')->required()->default('plan')
                        ->options([
                            'plan' => '📋 الملخص بس (هيتضاف كام / هيتحدث كام) — من غير ما يتغيّر حاجة',
                            'apply' => '🔄 نفّذ التحديث (بتتاخد نسخة من الجدول الأول · المقفول 🔒 مش بيتلمس)',
                        ]),
                ])
                ->modalSubmitActionLabel('ابعت الطلب')
                ->action(function (array $data) {
                    $s = app(FitmentSettings::class);
                    $s->import_requested = $data['mode'] === 'apply' ? 'apply' : 'plan';
                    $s->import_requested_at = now()->toDateTimeString();
                    $s->save();
                    Notification::make()->success()->title('اتسجّل الطلب ✓')
                        ->body('هيتنفّذ في الخلفية خلال دقيقة أو اتنين — والنتيجة هتوصلك في الجرس 🔔. تقدر تقفل الصفحة.')->send();
                }),
            Action::make('cancelImport')->label('إلغاء الطلب')->color('gray')->link()
                ->visible(fn () => $pending && (auth()->user()?->hasRole('developer') || auth()->user()?->can('Update:Car')))
                ->requiresConfirmation()
                ->action(function () {
                    $s = app(FitmentSettings::class);
                    $s->import_requested = null;
                    $s->import_requested_at = null;
                    $s->save();
                }),
            CreateAction::make()->label('إضافة عربية'),
        ];
    }

    /** معلومات خفيفة قبل الطلب (من غير قراية الملف) */
    private function infoHtml(): HtmlString
    {
        $s = rescue(fn () => app(FitmentSettings::class), null, false);
        $sum = collect((array) $s?->last_import_summary);

        return new HtmlString('<div style="line-height:2">'
            . ($s?->last_import_at ? 'آخر تحديث: <b>' . e($s->last_import_at) . '</b> · النسخة ' . e((string) $s->last_import_version)
                . ($sum->isNotEmpty() ? '<br>آخر مرة: اتضاف ' . (int) $sum->get('added') . ' · اتحدث ' . (int) $sum->get('updated') . ' · مقفول ' . (int) $sum->get('locked') : '') : 'لسه ما اتعملش استيراد')
            . '<br>' . ($s?->update_available ? '🔄 <b>فيه إصدار جديد من البيانات</b>' : 'آخر فحص للتحديثات: ' . e((string) ($s?->remote_checked_at ?: '—')))
            . (filled($s?->import_requested) ? '<br>⏳ فيه طلب متسجّل من ' . e((string) $s->import_requested_at) . ' — لو عدّى أكتر من 5 دقايق اتأكد إن سطر schedule:run موجود في الـ Cron Jobs' : '')
            . '<br><small>التنفيذ بيحصل في الخلفية (مش في المتصفح) · الرجوع: <code>php artisan fitment:restore</code></small></div>');
    }
}
