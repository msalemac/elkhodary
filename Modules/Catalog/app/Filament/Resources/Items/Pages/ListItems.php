<?php

namespace Modules\Catalog\Filament\Resources\Items\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Modules\Catalog\Filament\Resources\Items\ItemResource;
use Modules\Catalog\Models\Category;

class ListItems extends ListRecords
{
    protected static string $resource = ItemResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('إضافة صنف')];
    }

    /** تاب لكل قسم رئيسي */
    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make('الكل')];
        foreach (Category::whereNull('parent_id')->orderBy('sort_order')->get() as $root) {
            $ids = array_merge([$root->id], $root->descendantIds());
            $tabs['c' . $root->id] = Tab::make($root->name)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('primary_category_id', $ids));
        }

        return $tabs;
    }
}
