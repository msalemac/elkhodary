<?php

namespace Modules\Catalog\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Catalog\Models\Car;
use Modules\Catalog\Models\CarMake;
use Modules\Catalog\Support\Fitment\Engine;
use Modules\Catalog\Support\Phone;
use Modules\Catalog\Support\TireMath;
use Modules\System\Support\Nav;

/**
 * 🧭 مستشار المقاسات (STEP 26 — 01 §9.7، 02 §28): نفس "اختار لعربيتك" للمبيعات والكاونتر،
 * ومعاها الكمية ومكان التخزين والحالة (محجوز) — وتعلّم الأطقم والإضافات ← "ابعت النتيجة واتساب" لرقم العميل.
 * (التكلفة بتتضاف هنا مع المرحلة 3 لمين مسموح له.)
 */
class FitmentAdvisor extends Page
{
    use HasPageShield;

    protected string $view = 'catalog::pages.fitment-advisor';

    public ?array $data = [];

    /** @var array<int> الأطقم المعلّمة للإرسال */
    public array $picked = [];

    public static function getNavigationLabel(): string
    {
        return 'مستشار المقاسات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('fitment');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('compass');
    }

    public static function getNavigationSort(): ?int
    {
        return 0;
    }

    public function getTitle(): string
    {
        return 'مستشار المقاسات';
    }

    public function getSubheading(): ?string
    {
        return 'اختار عربية العميل (أو اكتب المقاس) ← المتاح بالكمية والمكان ← علّم اللي يناسبه ← ابعتله النتيجة على واتساب.';
    }

    public function mount(): void
    {
        $this->form->fill(['mode' => 'car']);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make()->columns(['default' => 1, 'md' => 6])->schema([
                Select::make('mode')->label('بـ')->native(false)->live()->columnSpan(1)
                    ->options(['car' => 'العربية', 'size' => 'مقاس الكاوتش'])->default('car')
                    ->afterStateUpdated(fn (Set $set) => $this->picked = []),
                Select::make('make')->label('الماركة')->searchable()->live()->columnSpan(1)
                    ->visible(fn (Get $get) => $get('mode') === 'car')
                    ->options(fn () => CarMake::query()->where('is_visible', true)->whereHas('cars')->orderByDesc('is_popular')->orderBy('name')->get()
                        ->mapWithKeys(fn (CarMake $m) => [$m->id => $m->label() . ($m->name_ar ? " ({$m->name})" : '')])->all())
                    ->afterStateUpdated(function (Set $set) {
                        $set('model', null);
                        $set('year', null);
                        $set('car', null);
                    }),
                Select::make('model')->label('الموديل')->searchable()->live()->columnSpan(2)
                    ->visible(fn (Get $get) => $get('mode') === 'car')
                    ->options(fn (Get $get) => $get('make') ? Car::query()->where('car_make_id', $get('make'))->orderBy('model')->get(['model', 'model_ar'])
                        ->unique(fn ($c) => Str::slug($c->model))->mapWithKeys(fn ($c) => [Str::slug($c->model) => $c->model_ar ?: $c->model])->all() : [])
                    ->afterStateUpdated(function (Set $set) {
                        $set('year', null);
                        $set('car', null);
                    }),
                Select::make('year')->label('السنة')->live()->columnSpan(1)
                    ->visible(fn (Get $get) => $get('mode') === 'car')
                    ->options(fn (Get $get) => collect($this->cars($get('make'), $get('model')))->flatMap(fn (Car $c) => range($c->year_from, min((int) date('Y') + 1, $c->year_to ?? (int) date('Y') + 1)))
                        ->unique()->sortDesc()->mapWithKeys(fn ($y) => [$y => $y])->all())
                    ->afterStateUpdated(fn (Set $set) => $set('car', null)),
                Select::make('car')->label('الفئة')->live()->columnSpan(1)
                    ->visible(fn (Get $get) => $get('mode') === 'car' && count($this->trims($get)) > 1)
                    ->options(fn (Get $get) => collect($this->trims($get))->mapWithKeys(fn (Car $c) => [$c->id => $c->trim ?: ($c->oeLabel() ?: $c->years())])->all()),
                TextInput::make('size')->label('مقاس الكاوتش')->placeholder('205/55R16')->live(debounce: 600)->columnSpan(2)
                    ->visible(fn (Get $get) => $get('mode') === 'size'),
                Select::make('rim')->label('قطر الجنط')->live()->columnSpan(1)->placeholder('الأصلي')
                    ->visible(fn (Get $get) => $get('mode') === 'car')
                    ->options(fn (Get $get) => ($c = $this->selectedCar()) ? collect(Engine::rimOptions($c))->mapWithKeys(fn ($o, $d) => [$d => $d . '"' . ($o ? ' (الأصلي)' : '')])->all() : [])
                    ->helperText(fn () => ($c = $this->selectedCar()) && ! Engine::rimOptions($c) ? 'العربية دي مفيهاش مقاسات جنط متسجلة — كمّلها من "بيانات العربيات"' : null),
            ]),
            Section::make('ابعت النتيجة للعميل')->columns(['default' => 1, 'md' => 3])->compact()
                ->visible(fn () => $this->result() !== null)
                ->schema([
                    TextInput::make('phone')->label('موبايل العميل')->tel()->placeholder('01xxxxxxxxx')->columnSpan(1),
                    TextInput::make('name')->label('الاسم (اختياري)')->columnSpan(1),
                ]),
        ]);
    }

    /** @return \Illuminate\Support\Collection<int, Car> */
    private function cars(?string $makeId, ?string $modelSlug)
    {
        if (! $makeId || ! $modelSlug) {
            return collect();
        }

        return Car::query()->where('car_make_id', $makeId)->get()->filter(fn (Car $c) => Str::slug($c->model) === $modelSlug)->values();
    }

    private function trims(Get $get): array
    {
        $y = (int) $get('year');

        return $y ? $this->cars($get('make'), $get('model'))->filter(fn (Car $c) => $c->year_from <= $y && ($c->year_to === null || $c->year_to >= $y))->values()->all() : [];
    }

    public function selectedCar(): ?Car
    {
        $d = $this->data ?? [];
        if (($d['mode'] ?? 'car') !== 'car' || empty($d['year'])) {
            return null;
        }
        $y = (int) $d['year'];
        $trims = $this->cars($d['make'] ?? null, $d['model'] ?? null)->filter(fn (Car $c) => $c->year_from <= $y && ($c->year_to === null || $c->year_to >= $y))->values();
        $car = $trims->count() === 1 ? $trims->first() : $trims->firstWhere('id', (int) ($d['car'] ?? 0));

        return $car?->load('make');
    }

    /** النتيجة + الكمية والمكان والحالة لكل صنف */
    public function result(): ?array
    {
        $d = $this->data ?? [];
        if (($d['mode'] ?? 'car') === 'size') {
            $size = TireMath::parseSize($d['size'] ?? null);

            return $size ? $this->withStock(Engine::forTireSize($size)) : null;
        }
        $car = $this->selectedCar();

        return $car ? $this->withStock(Engine::forCar($car, ! empty($d['rim']) ? (int) $d['rim'] : null)) : null;
    }

    private function withStock(array $r): array
    {
        $ids = collect($r['items'] ?? [])->flatMap(fn ($rows) => array_keys($rows))->unique()->all();
        $stock = $ids ? DB::table('item_variants as v')->leftJoin('storage_locations as l', 'l.id', '=', 'v.storage_location_id')
            ->whereIn('v.item_id', $ids)->whereNull('v.deleted_at')
            ->groupBy('v.item_id')->selectRaw('v.item_id, SUM(v.stock_qty) as qty, GROUP_CONCAT(DISTINCT l.name SEPARATOR "، ") as places')
            ->get()->keyBy('item_id') : collect();
        $status = $ids ? DB::table('items')->whereIn('id', $ids)->pluck('status', 'id') : collect();
        $r['stock'] = $stock->map(fn ($s) => ['qty' => rtrim(rtrim(number_format((float) $s->qty, 3, '.', ''), '0'), '.'), 'places' => $s->places])->all();
        $r['status'] = $status->all();

        return $r;
    }

    /** "ابعت النتيجة واتساب" — الأطقم المعلّمة بأكوادها ولينكاتها */
    public function sendWhatsApp(): void
    {
        $d = $this->data ?? [];
        $r = $this->result();
        if (! $r || ! $this->picked || blank($d['phone'] ?? null) || ! Phone::valid((string) $d['phone'])) {
            \Filament\Notifications\Notification::make()->warning()->title('علّم طقم واحد على الأقل واكتب رقم موبايل صحيح')->send();

            return;
        }
        $cards = collect($r['items'])->flatMap(fn ($rows) => array_values($rows))->filter(fn ($row) => in_array($row['id'], $this->picked))->unique('id')
            ->map(fn ($row) => '• ' . $row['card']['title'] . ' (' . $row['card']['code'] . ")\n" . $row['card']['url']);
        $car = $this->selectedCar();
        $text = 'أهلًا' . (filled($d['name'] ?? null) ? ' ' . $d['name'] : '') . '، معاك مركز الخضري'
            . ($car ? ' — المناسب لعربيتك ' . $car->label() : '') . ":\n" . $cards->implode("\n");
        $url = Phone::whatsapp((string) $d['phone'], $text);
        $this->js('window.open(' . json_encode($url) . ', "_blank")');
    }
}
