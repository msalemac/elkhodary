<?php

namespace Modules\Catalog\Filament\Resources\FitmentWatches\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\FitmentWatches\FitmentWatchResource;
use Modules\Catalog\Support\Fitment\Coverage;

class ManageFitmentWatches extends ManageRecords
{
    protected static string $resource = FitmentWatchResource::class;

    public function getSubheading(): ?string
    {
        $s = rescue(fn () => Coverage::summary(), ['full' => 0, 'partial' => 0, 'missing' => 0], false);

        return "✅ كامل {$s['full']} · 🟡 ناقص {$s['partial']} · ❌ مش موجود {$s['missing']} — الناقص يتكمّل يدوي قبل تشغيل \"اختار لعربيتك\" (دوس \"العربيات\" جنب أي سطر).";
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('إضافة موديل للمتابعة')];
    }
}
