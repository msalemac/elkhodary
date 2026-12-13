<?php

namespace Modules\Stock\Filament\Resources\Sales\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Modules\Stock\Filament\Resources\Sales\SaleResource;
use Modules\Stock\Models\SaleLine;
use Modules\Stock\Support\SalesService;
use Modules\Stock\Support\StockLedger;

/** عرض البيعة + المرتجع (P-5) */
class ViewSale extends ViewRecord
{
    protected static string $resource = SaleResource::class;

    protected string $view = 'stock::filament.sale-view';

    public function getTitle(): string
    {
        return 'بيعة ' . $this->record->number;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('return')->label('مرتجع')->icon('heroicon-o-arrow-uturn-left')->color('warning')
                ->visible(fn () => $this->record->status !== 'returned' && SaleResource::canCreate())
                ->modalHeading('مرتجع من ' . $this->record->number)
                ->modalDescription('اكتب الكمية اللي راجعة من كل سطر (بالوحدة الأساسية) — هترجع لنفس الدفعات اللي اتصرفت منها.')
                ->schema(fn () => array_merge(
                    $this->record->lines()->with('variant.item')->get()->filter(fn (SaleLine $l) => $l->remaining() > 0)->map(fn (SaleLine $l) => TextInput::make('q_' . $l->id)
                        ->label($l->variant?->sku . ' — ' . $l->variant?->item?->title . ' (فاضل ' . StockLedger::qty($l->remaining()) . ')')
                        ->numeric()->minValue(0)->maxValue($l->remaining())->default(0))->values()->all(),
                    [TextInput::make('reason')->label('السبب')->maxLength(200)->placeholder('مقاس غلط · عيب · العميل غيّر رأيه')],
                ))
                ->action(function (array $data) {
                    $qtys = [];
                    foreach ($data as $k => $v) {
                        if (str_starts_with($k, 'q_') && (float) $v > 0) {
                            $qtys[(int) substr($k, 2)] = (float) $v;
                        }
                    }
                    try {
                        $r = SalesService::returnSale($this->record, $qtys, $data['reason'] ?? null);
                        Notification::make()->success()->title('المرتجع اتسجّل ✓ ' . $r->number)->body('الكميات رجعت للمخزون')->send();
                        $this->record->refresh();
                    } catch (\RuntimeException $e) {
                        Notification::make()->danger()->title('ما اتسجّلش')->body($e->getMessage())->send();
                    }
                }),
        ];
    }
}
