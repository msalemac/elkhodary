<?php

namespace Modules\Catalog\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Modules\Catalog\Models\Car;
use Modules\Catalog\Models\FitmentWatch;
use Modules\Catalog\Support\TireMath;
use Modules\System\Support\Nav;

/**
 * 🛞 مقاسات موديلات مصر (FIX-57): اكتب مقاسات الكاوتش مرة واحدة لكل موديل من "تغطية مصر" ← تتطبّق على كل عربياته
 * (بدل 695 عربية واحدة واحدة) — "على الناقص بس" أو "على الكل" · العربية بتتقفل 🔒 ضد تحديث ANKUSI
 */
class CoverageSizes extends Page
{
    use HasPageShield;

    protected string $view = 'catalog::filament.coverage-sizes';

    protected static ?string $slug = 'coverage-sizes';

    /** [watchId => '205/55R16, 215/50R17'] */
    public array $sizes = [];

    public static function getNavigationLabel(): string
    {
        return 'مقاسات موديلات مصر';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('fitment');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('tire');
    }

    public static function getNavigationSort(): ?int
    {
        return 25;
    }

    public function getTitle(): string
    {
        return 'مقاسات كاوتش موديلات مصر';
    }

    public function getSubheading(): ?string
    {
        return 'اكتب المقاسات الأصلية مرة واحدة للموديل (افصل بفاصلة) ← "طبّق" ← بتتكتب في كل عربيات الموديل اللي ناقصة. الموديل اللي سنينه مختلفة: عدّل الاستثناء من جدول العربيات.';
    }

    public function rows(): array
    {
        return FitmentWatch::query()->where('is_active', true)->orderBy('sort_order')->get()->map(function (FitmentWatch $w) {
            $cars = $w->carsQuery()->get(['cars.id', 'cars.tire_sizes']);
            $have = $cars->flatMap(fn ($c) => (array) $c->tire_sizes)->countBy()->sortDesc();

            return ['id' => $w->id, 'label' => $w->label(), 'total' => $cars->count(),
                'missing' => $cars->filter(fn ($c) => empty($c->tire_sizes))->count(), 'have' => $have->keys()->take(6)->all()];
        })->all();
    }

    /** @return list<string>|null المقاسات بعد التنظيف (أو null لو فيه مقاس مش مفهوم) */
    private function parse(string $text): ?array
    {
        $out = [];
        foreach (preg_split('/[,،\s]+/u', trim($text)) ?: [] as $raw) {
            if ($raw === '') {
                continue;
            }
            $p = TireMath::parseSize($raw);
            if (! $p) {
                Notification::make()->danger()->title('مقاس مش مفهوم: ' . $raw)->body('اكتبه زي 205/55R16')->send();

                return null;
            }
            $out[] = strtoupper(str_replace(' ', '', $raw));
        }

        return array_values(array_unique($out));
    }

    public function apply(int $id, bool $all = false): void
    {
        $w = FitmentWatch::find($id);
        $sizes = $w ? $this->parse((string) ($this->sizes[$id] ?? '')) : null;
        if (! $w || ! $sizes) {
            if ($w && $sizes === []) {
                Notification::make()->warning()->title('اكتب مقاس واحد على الأقل')->send();
            }

            return;
        }
        $q = $w->carsQuery();
        if (! $all) {
            $q->where(fn ($x) => $x->whereNull('tire_sizes')->orWhere('tire_sizes', '[]'));
        }
        $n = 0;
        foreach ($q->get() as $car) {
            $car->forceFill(['tire_sizes' => $sizes, 'is_locked' => true])->save();
            $n++;
        }
        rescue(fn () => activity('fitment')->causedBy(auth()->user())->withProperties(['model' => $w->label(), 'sizes' => $sizes, 'all' => $all, 'cars' => $n])
            ->log('مقاسات موديل: ' . $w->label()), report: false);
        unset($this->sizes[$id]);
        Notification::make()->success()->title("اتكتبت في {$n} عربية ✓")->body($w->label() . ': ' . implode('، ', $sizes))->send();
    }
}
