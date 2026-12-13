<?php

namespace Modules\Catalog\Filament\Resources\CarSuggestions\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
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
        return [...array_filter([Help::fieldAction('fit.suggestions')?->label('إزاي أراجع؟')->button()->outlined()])];
    }
}
