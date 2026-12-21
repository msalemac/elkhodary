<?php

namespace Modules\Catalog\Filament\Resources\Items\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Modules\Catalog\Filament\Resources\Items\ItemResource;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Item;
use Modules\System\Support\Training;

class ListItems extends ListRecords
{
    protected static string $resource = ItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('quickAdd')->label('إضافة سريعة 📱')->color('gray')
                ->url(fn () => \Modules\Catalog\Filament\Pages\QuickAddItem::getUrl()),
            // 🎓 TR-1: مسح كل بيانات التدريب (أصناف، بيع، شراء، عروض، استفسارات…) — الحقيقي ما بيتلمسش
            Action::make('clearTraining')->label('امسح بيانات التدريب')->color('warning')->icon('heroicon-o-trash')
                ->visible(fn () => Training::active() || Item::userCanPublish())
                ->requiresConfirmation()
                ->modalDescription('بيمسح كل اللي اتعمل في وضع التدريب لكل الموظفين: الأصناف وصورها، البيع والشراء والحجز، العروض، الاستفسارات والعملاء… البيانات الحقيقية ما بتتلمسش.')
                ->action(function () {
                    $n = array_sum(\Modules\System\Support\TrainingGuard::purge());
                    Notification::make()->success()->title($n ? "اتمسح {$n} سطر تدريب" : 'مفيش بيانات تدريب')->send();
                }),
            CreateAction::make()->label('إضافة صنف'),
        ];
    }

    /** تاب لكل قسم رئيسي */
    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make('الكل')];

        // المراجعة: للمدير "مستنية مراجعة" · للموظف "راجعة ليا"
        if (\Modules\Catalog\Models\Item::userCanPublish()) {
            $tabs['review'] = Tab::make('مستنية مراجعة')->icon('heroicon-o-clock')
                ->badge(fn () => \Modules\Catalog\Models\Item::where('status', 'in_review')->count() ?: null)->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'in_review'));
        } else {
            $tabs['returned'] = Tab::make('راجعة ليا')->icon('heroicon-o-arrow-uturn-left')
                ->badge(fn () => \Modules\Catalog\Models\Item::where('status', 'returned')->where('created_by', auth()->id())->count() ?: null)->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'returned')->where('created_by', auth()->id()));
            $tabs['mine'] = Tab::make('اللي أضفته')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('created_by', auth()->id()));
        }
        foreach (Category::whereNull('parent_id')->orderBy('sort_order')->get() as $root) {
            $ids = array_merge([$root->id], $root->descendantIds());
            $tabs['c' . $root->id] = Tab::make($root->name)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('primary_category_id', $ids));
        }

        return $tabs;
    }
}
