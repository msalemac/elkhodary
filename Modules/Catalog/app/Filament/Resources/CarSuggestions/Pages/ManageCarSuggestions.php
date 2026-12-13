<?php

namespace Modules\Catalog\Filament\Resources\CarSuggestions\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Filament\Notifications\Notification;
use Modules\Catalog\Database\Seeders\CarSuggestionsSeeder;
use Modules\Catalog\Filament\Resources\CarSuggestions\CarSuggestionResource;
use Modules\Catalog\Models\CarSuggestion;
use Modules\System\Support\Help;

class ManageCarSuggestions extends ManageRecords
{
    protected static string $resource = CarSuggestionResource::class;

    public function getSubheading(): ?string
    {
        $c = rescue(fn () => CarSuggestion::query()->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status')->all(), [], false);
        $chk = rescue(fn () => CarSuggestion::query()->where('needs_check', true)->whereIn('status', ['new', 'edited'])->count(), 0, false);

        return 'مقترح ' . ($c['new'] ?? 0) . ' · معدّل منك ' . ($c['edited'] ?? 0) . ' · متطبّق ' . ($c['applied'] ?? 0) . ' · متخطّى ' . ($c['skipped'] ?? 0)
            . ($chk ? " — ⚠️ {$chk} محتاجين مراجعتك قبل التطبيق" : '') . '. ما فيش حاجة بتتكتب في العربيات غير لما تدوس "طبّق".';
    }

    protected function getHeaderActions(): array
    {
        return [
            ...array_filter([Help::fieldAction('fit.suggestions')?->label('إزاي أراجع؟')->button()->outlined()]),
            ...array_filter([Help::fieldAction('fit.sug.refresh')?->label('التحديث بيعمل إيه؟')->button()->outlined()]),
            Action::make('refill')->label('كمّل العربيات الجديدة')->icon('heroicon-o-arrow-path-rounded-square')->color('gray')
                ->requiresConfirmation()
                ->modalDescription('بيعدّي على السطور "المتطبّقة" بس ويملا الفاضي في عربياتها — مفيد بعد تحديث ANKUSI لو نزلت عربيات/سنين جديدة. مش بيكتب فوق حاجة.')
                ->action(function () {
                    [$rows, $cars] = [0, 0];
                    foreach (CarSuggestion::query()->where('status', 'applied')->get() as $s) {
                        $cars += $s->applyToCars();
                        $rows++;
                    }
                    Notification::make()->success()->title("اتعدّى على {$rows} سطر · اتكمّلت {$cars} عربية ✓")->send();
                }),
            Action::make('refresh')->label('🔄 تحديث الجدول')->color('primary')
                ->requiresConfirmation()
                ->modalDescription('بيضيف السطور الجديدة اللي نزلت مع آخر تحديث للنظام، وبيحدّث السطور اللي لسه "مقترح". اللي عدّلته أو طبّقته أو تخطّيته ما بيتلمسش.')
                ->action(function () {
                    [$added, $refreshed] = CarSuggestionsSeeder::sync();
                    Notification::make()->success()->title("اتضاف {$added} · اتحدّث {$refreshed} ✓")
                        ->body($added || $refreshed ? null : 'الجدول متحدّث — مفيش جديد.')->send();
                }),
        ];
    }
}
