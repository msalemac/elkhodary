<?php

namespace Modules\System\Filament\Widgets;

use Filament\Widgets\Widget;
use Livewire\Attributes\Url;
use Modules\System\Support\Tour;

/**
 * 🧭 الجولة التعريفية — كارت فوق لوحة البداية:
 * بيظهر لوحده أول مرة لكل موظف (لحد ما يدوس "خلصت")، ويرجع من قائمة المستخدم ← "الجولة التعريفية".
 */
class OnboardingTour extends Widget
{
    protected static ?int $sort = -20;

    protected static ?bool $isLazyLoaded = false;

    protected string $view = 'system::filament.widgets.onboarding-tour';

    protected int|string|array $columnSpan = 'full';

    #[Url(as: 'tour')]
    public ?string $restart = null;

    public int $step = 0;

    public bool $hidden = false;

    /** بيظهر أول مرة (لحد "خلصت")، أو لما يطلبها من قائمة المستخدم (?tour=1) */
    public static function canView(): bool
    {
        return auth()->check() && (request()->has('tour') || ! Tour::completed()) && Tour::forUser() !== [];
    }

    public function next(): void
    {
        $this->step = min($this->step + 1, max(0, count(Tour::forUser()) - 1));
    }

    public function previous(): void
    {
        $this->step = max(0, $this->step - 1);
    }

    public function finish(): void
    {
        Tour::complete();
        $this->restart = null;
        $this->hidden = true;
    }

    /** "بعدين": يخفيها للزيارة دي بس */
    public function later(): void
    {
        $this->hidden = true;
    }

    protected function getViewData(): array
    {
        $steps = Tour::forUser();
        $show = ! $this->hidden && $steps && ($this->restart || ! Tour::completed());
        $this->step = min($this->step, max(0, count($steps) - 1));

        return ['show' => $show, 'steps' => $steps, 'current' => $steps[$this->step] ?? null, 'total' => count($steps)];
    }
}
