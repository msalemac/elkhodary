<?php

namespace Modules\Content\Filament\Resources\HomeBlocks\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Enums\Width;
use Modules\Content\Filament\Resources\HomeBlocks\HomeBlockResource;
use Modules\Content\Models\HomeBlock;
use Modules\Content\Support\HomeBlocks;

class ManageHomeBlocks extends ManageRecords
{
    protected static string $resource = HomeBlockResource::class;

    public function getSubheading(): ?string
    {
        return 'اسحب ⠿ لتغيير الترتيب · الزرار "ظاهر" بيخفي البلوك من غير ما يتمسح · البلوكات اللي مالهاش بيانات (مثلًا مفيش أصناف) بتستخبى لوحدها.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')->label('شوف الرئيسية')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                ->url(fn () => route('home'), shouldOpenInNewTab: true),
            Action::make('defaults')->label('البلوكات الافتراضية')->icon('heroicon-o-sparkles')->color('gray')
                ->visible(fn () => HomeBlock::count() === 0)
                ->action(function (): void {
                    foreach (HomeBlocks::defaults() as $i => $row) {
                        HomeBlock::create($row + ['sort' => $i + 1, 'is_active' => true]);
                    }
                }),
            CreateAction::make()->label('إضافة بلوك')->modalWidth(Width::FourExtraLarge)
                ->mutateDataUsing(function (array $data): array {
                    $data['sort'] = (int) HomeBlock::max('sort') + 1;

                    return $data;
                }),
        ];
    }
}
