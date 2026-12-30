<?php

namespace Modules\System\Filament\Widgets;

use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Widgets\Widget;
use Illuminate\Contracts\Support\Htmlable;
use Modules\System\Support\Nav;

/**
 * 🏠 لوحة البداية: ترحيب + أزرار سريعة + أرقام + كارت لكل مجموعة الموظف يقدر يدخلها.
 * كله من القائمة نفسها (بعد الصلاحيات) ومن Nav ← أي موديول جديد بيظهر هنا لوحده.
 * من غير Shield: كل واحد بيشوف المجموعات المسموحة له بس.
 */
class GroupsOverview extends Widget
{
    protected static ?int $sort = -10;

    // بيترسم مع الصفحة نفسها (مش بطلب Livewire متأخر) ← القائمة ومجموعاتها جاهزين
    protected static ?bool $isLazyLoaded = false;

    protected string $view = 'system::filament.widgets.groups-overview';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $cards = [];
        $panel = Filament::getCurrentPanel();

        /** @var NavigationGroup $navGroup */
        foreach ($panel ? $panel->getNavigation() : [] as $navGroup) {
            $label = $navGroup->getLabel();
            $label = $label instanceof Htmlable ? strip_tags($label->toHtml()) : (string) $label;
            $g = $label !== '' ? Nav::byLabel($label) : null;
            if (! $g) {
                continue;
            }

            $items = collect($navGroup->getItems())->map(fn (NavigationItem $i) => [
                'label' => (string) (($l = $i->getLabel()) instanceof Htmlable ? strip_tags($l->toHtml()) : $l),
                'url' => $i->getUrl(),
                'badge' => $i->getBadge(),
            ])->filter(fn ($i) => filled($i['url']))->values()->all();

            $key = $g['key'];
            $cards[$key] ??= $g + ['items' => [], 'steps' => Nav::steps($key)];
            $cards[$key]['items'] = array_merge($cards[$key]['items'], $items);
        }

        $hour = (int) now()->format('G');
        $name = (string) (auth()->user()?->name ?? '');

        return [
            'greeting' => ($hour < 12 ? 'صباح الخير' : 'مساء الخير') . ($name !== '' ? ' يا ' . explode(' ', $name)[0] : ''),
            'cards' => array_values($cards),
            'quick' => \Modules\System\Support\QuickLinks::forUser(),   // FIX-136
            'stats' => array_values(array_filter(Nav::stats(), fn ($s) => isset($cards[$s['group']]))),
            'actions' => array_values(array_filter(Nav::actions(), fn ($a) => ! $a['group'] || isset($cards[$a['group']]))),
        ];
    }
}
