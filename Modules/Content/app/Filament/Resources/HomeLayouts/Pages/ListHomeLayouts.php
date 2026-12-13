<?php

namespace Modules\Content\Filament\Resources\HomeLayouts\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Modules\Content\Filament\Resources\HomeLayouts\HomeLayoutResource;
use Modules\Content\Models\HomeLayout;
use Modules\Content\Support\HomeGrid;

class ListHomeLayouts extends ListRecords
{
    protected static string $resource = HomeLayoutResource::class;

    public function getSubheading(): ?string
    {
        return 'نسخة واحدة بس منشورة · جرّب على نسخة (أو من قالب) وعاين قبل ما تنشر · الرجوع = تنشر نسخة قديمة.';
    }

    protected function getHeaderActions(): array
    {
        return [
            // H-3
            Action::make('history')->label('سجل النشر')->icon('heroicon-o-clock')->color('gray')
                ->url(fn () => \Modules\Content\Filament\Pages\HomePublishHistory::getUrl()),
            Action::make('devices')->label('معاينة بالأجهزة')->icon('heroicon-o-device-phone-mobile')->color('gray')
                ->visible(fn () => (bool) HomeLayout::published())
                ->url(fn () => \Modules\Content\Filament\Pages\HomeDevices::getUrl()),
            Action::make('defaults')->label('النسخة الافتراضية (النموذج)')->icon('heroicon-o-sparkles')->color('gray')
                ->visible(fn () => ! HomeLayout::query()->exists())
                ->action(fn () => HomeGrid::seedDefault()),
            Action::make('new')->label('نسخة جديدة')->icon('heroicon-o-plus')
                ->schema([
                    TextInput::make('name')->label('الاسم')->required(),
                    Select::make('from')->label('ابدأ من')->native(false)->placeholder('فاضية')
                        ->options(fn () => HomeLayout::query()->orderByDesc('is_template')->pluck('name', 'id')->all()),
                ])
                ->action(function (array $data) {
                    $layout = $data['from'] ? HomeLayout::find($data['from'])->duplicate($data['name']) : HomeLayout::create(['name' => $data['name'], 'user_id' => auth()->id()]);

                    return redirect(HomeLayoutResource::getUrl('edit', ['record' => $layout]));
                }),
        ];
    }
}
