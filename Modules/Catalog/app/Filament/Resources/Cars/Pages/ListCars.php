<?php

namespace Modules\Catalog\Filament\Resources\Cars\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\HtmlString;
use Modules\Catalog\Filament\Resources\Cars\CarResource;
use Modules\Catalog\Settings\FitmentSettings;
use Modules\Catalog\Support\Fitment\Ankusi;
use Throwable;

class ListCars extends ListRecords
{
    protected static string $resource = CarResource::class;

    public function getSubheading(): ?string
    {
        $s = rescue(fn () => app(FitmentSettings::class), null, false);

        return $s?->last_import_at
            ? 'آخر تحديث من ANKUSI: ' . $s->last_import_at . ' · النسخة ' . $s->last_import_version . ' · أي تعديل يدوي بيقفل السطر 🔒'
            : 'لسه ما اتعملش استيراد — دوس "🔄 تحديث بيانات العربيات" (أو من الترمينال: php artisan fitment:import-ankusi)';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')->label('🔄 تحديث بيانات العربيات')->color('info')
                ->visible(fn () => auth()->user()?->hasRole('developer') || auth()->user()?->can('Update:Car'))
                ->modalHeading('تحديث بيانات العربيات من ANKUSI')
                ->modalDescription(fn () => $this->planHtml())
                ->modalSubmitActionLabel('نفّذ التحديث')
                ->action(function () {
                    try {
                        $path = Ankusi::fetch();
                        $res = Ankusi::apply(Ankusi::read($path), $path);
                        Notification::make()->success()->title('اتحدثت بيانات العربيات ✓')
                            ->body("اتضاف {$res['added']} · اتحدث {$res['updated']} · مقفول {$res['locked']}")->send();
                    } catch (Throwable $e) {
                        report($e);
                        Notification::make()->danger()->title('ما اتحدثتش')->body($e->getMessage())->persistent()->send();
                    }
                }),
            CreateAction::make()->label('إضافة عربية'),
        ];
    }

    /** الملخص قبل التنفيذ (02 §28: هيتضاف كام، وهيتحدث كام، وهيتخطّى كام مقفول) */
    private function planHtml(): HtmlString
    {
        try {
            $p = Ankusi::plan(Ankusi::read(Ankusi::fetch()));
        } catch (Throwable $e) {
            return new HtmlString('⚠️ ' . e($e->getMessage()));
        }

        return new HtmlString(sprintf(
            '<div style="line-height:2">سطور في الملف: <b>%d</b><br>➕ هيتضاف: <b>%d</b> · ✏️ هيتحدث: <b>%d</b><br>🔒 مقفول (هيتخطّى): <b>%d</b> · = زي ما هو: <b>%d</b><br>ماركات جديدة: <b>%d</b><br><small>هتتاخد نسخة من جدول العربيات قبل التحديث — والرجوع: <code>php artisan fitment:restore</code></small></div>',
            $p['total'], $p['added'], $p['updated'], $p['locked'], $p['same'], $p['makes_new']
        ));
    }
}
