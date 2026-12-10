<?php

namespace Modules\Content\Filament\Resources\MenuItems\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Modules\Content\Filament\Resources\MenuItems\MenuItemResource;
use Modules\Content\Models\MenuItem;

class ManageMenuItems extends ManageRecords
{
    protected static string $resource = MenuItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('إضافة عنصر')
                ->mutateDataUsing(function (array $data): array {
                    $data['sort'] = (int) MenuItem::where('menu', $data['menu'])->max('sort') + 1;

                    return $data;
                }),
        ];
    }

    /** تاب لكل قائمة — والترتيب بالسحب جوه كل تاب */
    public function getTabs(): array
    {
        $tabs = [];
        foreach (MenuItem::menus() as $key => $label) {
            $tabs[$key] = Tab::make($label)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('menu', $key))
                ->badge(fn () => MenuItem::where('menu', $key)->count());
        }

        return $tabs;
    }

    public function getSubheading(): ?string
    {
        return 'لو قائمة الهيدر فاضية، الموقع بيعرض: الرئيسية · فيديوهات · تواصل معانا';
    }
}
