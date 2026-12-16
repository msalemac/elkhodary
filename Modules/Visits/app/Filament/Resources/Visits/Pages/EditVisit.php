<?php

namespace Modules\Visits\Filament\Resources\Visits\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Visits\Filament\Resources\CustomerCars\CustomerCarResource;
use Modules\Visits\Filament\Resources\Visits\VisitResource;

class EditVisit extends EditRecord
{
    protected static string $resource = VisitResource::class;

    public function getSubheading(): ?string
    {
        $v = $this->getRecord();

        return trim(($v->car?->fullLabel() ?? '') . ($v->report_sent_at ? ' · التقرير اتبعت ' . $v->report_sent_at->diffForHumans() : ' · التقرير لسه ما اتبعتش'));
    }

    protected function getHeaderActions(): array
    {
        return [
            VisitResource::sendAction(),
            Action::make('report')->label('افتح التقرير')->icon('heroicon-o-document-text')->color('gray')->url(fn () => $this->getRecord()->reportUrl(), true),
            Action::make('car')->label('العربية')->icon('heroicon-o-truck')->color('gray')
                ->url(fn () => CustomerCarResource::getUrl('edit', ['record' => $this->getRecord()->customer_car_id])),
            DeleteAction::make(),
        ];
    }
}
