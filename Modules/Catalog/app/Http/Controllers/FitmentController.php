<?php

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Catalog\Models\Car;
use Modules\Catalog\Models\CarMake;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Support\Fitment\Ankusi;
use Modules\Catalog\Support\Fitment\Engine;
use Modules\Catalog\Support\Fitment\StockIndex;
use Modules\Catalog\Support\TireMath;
use Modules\System\Support\Site;

/**
 * 🛞 اختار لعربيتك (STEP 25 — 01 §9، 02 §4):
 *   /fitment                                  البوكس (بالعربية · بمقاس الكاوتش · بمقاس الجنط) — ?size=205/55R16 · ?rd=17&pcd=5x114.3
 *   /fitment/{make}/{model}/{year}            النتيجة (?car=ID للفئة · ?unsure=1 "مش متأكد" · ?rim=17)
 *   /fitment/api/models|years|trims           القوايم المتتابعة للبوكس
 *   /fitment/api/check?item=&car=             "هيركب على عربيتي؟" (STEP 26)
 */
class FitmentController
{
    private function guard(): void
    {
        abort_unless(rescue(fn () => Engine::settings()->finder_enabled, true, false), 404);
    }

    /** الماركات اللي ليها عربيات (المشهورة في مصر الأول) */
    public static function makes(): array
    {
        return CarMake::query()->where('is_visible', true)->whereHas('cars')
            ->orderByDesc('is_popular')->orderBy('sort_order')->orderBy('name')->get()
            ->map(fn (CarMake $m) => ['slug' => $m->slug, 'label' => $m->label(), 'popular' => $m->is_popular])->all();
    }

    private function makeBySlug(string $slug): CarMake
    {
        return CarMake::query()->where('slug', $slug)->where('is_visible', true)->firstOrFail();
    }

    /** عربيات ماركة + موديل (بالـ slug) */
    private function carsOf(CarMake $make, string $modelSlug): Collection
    {
        return $make->cars()->get()->filter(fn (Car $c) => Str::slug($c->model) === $modelSlug)->values();
    }

    private function yearsOf(Collection $cars): array
    {
        $now = (int) date('Y') + 1;

        return $cars->flatMap(fn (Car $c) => range($c->year_from, min($now, $c->year_to ?? $now)))->unique()->sortDesc()->values()->all();
    }

    // ───────────────────────────── الصفحات

    public function index(Request $request)
    {
        $this->guard();
        $s = Engine::settings();
        $view = ['makes' => self::makes(), 'credit' => $s->show_credit, 'tabs' => $s->tabs, 'result' => null, 'mode' => null];

        if ($size = TireMath::parseSize($request->query('size'))) {
            $view['result'] = Engine::forTireSize($size);
            $view['mode'] = 'tire';
            Engine::log('tire', null, "{$size[0]}/{$size[1]}R{$size[2]}", $size[2], Engine::available($view['result']['groups']));
        } elseif (($rd = (int) $request->query('rd')) >= 12 && $rd <= 26) {
            $view['result'] = Engine::forRim($rd, $request->query('pcd'));
            $view['mode'] = 'rim';
            Engine::log('rim', null, $rd . '|' . $request->query('pcd'), $rd, Engine::available($view['result']['groups']));
        }

        return view('site.fitment.index', $view);
    }

    public function result(Request $request, string $make, string $model, int $year)
    {
        $this->guard();
        $m = $this->makeBySlug($make);
        $cars = $this->carsOf($m, $model)
            ->filter(fn (Car $c) => $c->year_from <= $year && ($c->year_to === null || $c->year_to >= $year))->values();
        abort_if($cars->isEmpty(), 404);

        $s = Engine::settings();
        $base = ['make' => $m, 'modelSlug' => $model, 'year' => $year, 'cars' => $cars, 'credit' => $s->show_credit, 'makes' => self::makes(), 'tabs' => $s->tabs];

        // أكتر من فئة ومفيش اختيار ← نسأل (01 §9.1 الخطوة 4)
        $car = $cars->count() === 1 ? $cars->first() : $cars->firstWhere('id', $request->integer('car'));
        $unsure = $cars->count() > 1 && $request->boolean('unsure');
        if (! $car && ! $unsure) {
            return view('site.fitment.result', $base + ['chooseTrim' => true, 'r' => null]);
        }
        $rim = $request->integer('rim') ?: null;
        $r = $unsure ? Engine::forCars($cars, $rim) : Engine::forCar($car, $rim);
        Engine::log('car', $car ?? $cars->first(), null, $r['rim'], Engine::available($r['groups']));

        return view('site.fitment.result', $base + ['chooseTrim' => false, 'r' => $r, 'car' => $car, 'unsure' => $unsure,
            'wa' => Site::whatsapp(t('fit.result.wa', 'السلام عليكم، عربيتي :car وجنط :rim" — :summary محتاج مساعدة', ['car' => ($car ?? $cars->first())->label(), 'rim' => $r['rim'], 'summary' => $r['summary']]))]);
    }

    // ───────────────────────────── القوايم (JSON)

    public function models(Request $request): JsonResponse
    {
        $this->guard();
        $m = $this->makeBySlug((string) $request->query('make'));
        $list = $m->cars()->orderBy('model')->get(['model', 'model_ar'])
            ->unique(fn ($c) => Str::slug($c->model))
            ->map(fn ($c) => ['slug' => Str::slug($c->model), 'label' => $c->model_ar ?: $c->model])->values();

        return response()->json($list, 200, ['Cache-Control' => 'public, max-age=600']);
    }

    public function years(Request $request): JsonResponse
    {
        $this->guard();
        $cars = $this->carsOf($this->makeBySlug((string) $request->query('make')), (string) $request->query('model'));

        return response()->json($this->yearsOf($cars), 200, ['Cache-Control' => 'public, max-age=600']);
    }

    public function trims(Request $request): JsonResponse
    {
        $this->guard();
        $year = (int) $request->query('year');
        $cars = $this->carsOf($this->makeBySlug((string) $request->query('make')), (string) $request->query('model'))
            ->filter(fn (Car $c) => $c->year_from <= $year && ($c->year_to === null || $c->year_to >= $year))->values();

        return response()->json($cars->map(fn (Car $c) => ['id' => $c->id, 'label' => $c->trim ?: ($c->oeLabel() ? 'جنط ' . $c->oeLabel() : $c->years())])->all());
    }

    /** "هيركب على عربيتي؟" (STEP 26) */
    public function check(Request $request): JsonResponse
    {
        $this->guard();
        $item = Item::query()->whereKey($request->integer('item'))->firstOrFail();
        $car = Car::query()->with('make')->findOrFail($request->integer('car'));
        $res = Engine::check($item, $car);
        Engine::log('check', $car, $item->code, null, in_array($res['status'], ['direct', 'alt', 'addon'], true) ? 1 : 0);

        return response()->json([
            'status' => $res['status'], 'title' => $res['title'], 'notes' => array_values($res['notes'] ?? []),
            'car' => $car->label(),
            'url' => route('fitment.result', ['make' => $car->make->slug, 'model' => Str::slug($car->model), 'year' => max($car->year_from, min((int) date('Y'), $car->year_to ?? (int) date('Y'))), 'car' => $car->id]),
        ]);
    }

    public static function credit(): array
    {
        return ['text' => Ankusi::CREDIT, 'url' => Ankusi::CREDIT_URL];
    }
}
