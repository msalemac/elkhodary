<?php

namespace Modules\Catalog\Support;

use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Condition;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\ItemInspection;
use Modules\Catalog\Settings\InspectionSettings;

/**
 * 📋 تقرير الفحص (STEP 13) — اختياري كله.
 *
 * بيظهر لما: الفحص مفعّل (الإعدادات ← الفحص) + حالة الصنف "تقرير فحص متاح" (الحالات).
 * DOT والمداس: للأقسام المختارة في الإعدادات (وكل اللي تحتها) — مفيش if ($category == 'tires').
 * باقي الأقسام: بنود حرة (الاستدارة، اللحام، الوش…) + التقييم + الإصلاحات + ملاحظات.
 * الخانات تحت مفتاح "insp" في الفورم، وبتتحفظ بعد الصنف (زي attrs و dv).
 */
final class Inspection
{
    private static ?InspectionSettings $settings = null;

    public static function settings(): ?InspectionSettings
    {
        return self::$settings ??= rescue(fn () => app(InspectionSettings::class), null, false);
    }

    /** الحالة دي فيها فحص؟ */
    public static function appliesTo(?int $conditionId): bool
    {
        if (! $conditionId || ! self::settings()?->enabled) {
            return false;
        }

        return (bool) Condition::query()->whereKey($conditionId)->value('inspection_enabled');
    }

    /** القسم ده (أو أي قسم فوقه) من أقسام DOT والمداس؟ */
    public static function hasTread(?int $categoryId): bool
    {
        $targets = array_map('intval', (array) (self::settings()?->tread_category_ids ?? []));
        if (! $categoryId || ! $targets) {
            return false;
        }

        $category = Category::find($categoryId);
        $chain = $category ? array_merge(array_map(fn ($c) => $c->id, $category->ancestors()), [$category->id]) : [];

        return (bool) array_intersect($chain, $targets);
    }

    /** "3523" ← [35, 2023] أو null */
    public static function parseDot(?string $code): ?array
    {
        $code = preg_replace('/\D/', '', strtr((string) $code, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']));
        if (strlen($code) !== 4) {
            return null;
        }
        $week = (int) substr($code, 0, 2);
        $year = 2000 + (int) substr($code, 2, 2);

        return ($week >= 1 && $week <= 53 && $year <= (int) now()->year) ? [$week, $year] : null;
    }

    public static function pct(?float $mm): ?int
    {
        $new = (float) (self::settings()?->new_tread_mm ?: 8);

        return $mm === null ? null : (int) max(0, min(100, round($mm / $new * 100)));
    }

    // ───────────────────────────── الفورم

    /** خانات الفحص (للـ Wizard والتعديل) — كلها جوه "insp" */
    public static function fields(): array
    {
        $s = self::settings();
        $tread = fn (Get $get) => self::hasTread($get('primary_category_id'));
        $on = fn (Get $get) => ! $get('insp.skipped');
        $options = fn (array $list) => array_combine($list, $list) ?: [];

        return [
            Toggle::make('insp.skipped')->label('من غير فحص (اتخطّى الخطوة دي)')->live()->inline(false)
                ->withHelp('catalog.inspection.skip'),

            Group::make()->visible(fn (Get $get) => $on($get) && $tread($get))->schema([
                Grid::make(2)->schema([
                    TextInput::make('insp.dot')->label('كود DOT (آخر 4 أرقام)')->placeholder('3523')
                        ->maxLength(4)->live(onBlur: true)
                        ->required(fn (Get $get) => (bool) $s?->dot_required && ! $get('insp.skipped'))
                        ->rule(fn () => function (string $attribute, $value, Closure $fail) {
                            if (filled($value) && ! self::parseDot($value)) {
                                $fail('اكتب آخر 4 أرقام من كود DOT: أول رقمين الأسبوع (01–53) وآخر رقمين السنة — مثال 3523');
                            }
                        })
                        ->helperText(fn (Get $get) => ($d = self::parseDot($get('insp.dot')))
                            ? "الأسبوع {$d[0]} من سنة {$d[1]} — عمره " . max(0, (int) now()->year - $d[1]) . ' سنة'
                            : 'مكتوب على جنب الكاوتش جوه مربع')
                        ->withHelp('catalog.inspection.dot'),
                    FileUpload::make('insp.dot_photo')->label('صورة كود DOT (اختياري)')->image()->disk('public')
                        ->directory('inspections/dot')->maxSize(4096)->imageResizeTargetWidth('1280'),
                ]),
                Repeater::make('insp.wheels')->label('المداس لكل فردة')
                    ->schema([
                        TextInput::make('tread_mm')->label('العمق')->numeric()->step(0.1)->minValue(0)->maxValue(20)->suffix('مم')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                if (! $get('tread_pct_is_manual')) {
                                    $set('tread_pct', self::pct(is_numeric($state) ? (float) $state : null));
                                }
                            }),
                        TextInput::make('tread_pct')->label('النسبة')->numeric()->minValue(0)->maxValue(100)->suffix('%')
                            ->disabled(fn (Get $get) => ! $get('tread_pct_is_manual'))->dehydrated(),
                        Toggle::make('tread_pct_is_manual')->label('النسبة يدوي')->live()->inline(false),
                    ])
                    ->columns(3)->itemNumbers()->reorderable(false)->defaultItems(0)
                    ->addActionLabel('ضيف فردة')
                    ->afterStateHydrated(function (Repeater $component, $state, Get $get) {
                        if (! $state) {
                            $n = (int) ($get('set_size') ?: 4);
                            $component->state(array_fill(0, max(1, min(8, $n)), ['tread_mm' => null, 'tread_pct' => null, 'tread_pct_is_manual' => false]));
                        }
                    })
                    ->helperText(fn () => 'النسبة بتتحسب لوحدها من العمق (الجديد = ' . ($s?->new_tread_mm ?: 8) . ' مم)')
                    ->withHelp('catalog.inspection.tread'),
            ]),

            Repeater::make('insp.checks')->label('بنود الفحص')
                ->visible(fn (Get $get) => $on($get) && ! $tread($get))
                ->schema([
                    TextInput::make('label')->label('البند')->required()->maxLength(60)->datalist((array) ($s?->check_labels ?? [])),
                    TextInput::make('value')->label('النتيجة')->maxLength(120)->placeholder('سليمة · من غير لحام · خدش خفيف…'),
                ])
                ->columns(2)->defaultItems(0)->addActionLabel('ضيف بند')
                ->afterStateHydrated(function (Repeater $component, $state) use ($s) {
                    if (! $state && $s?->check_labels) {
                        $component->state(array_map(fn ($l) => ['label' => $l, 'value' => null], (array) $s->check_labels));
                    }
                }),

            Grid::make(2)->visible($on)->schema([
                Select::make('insp.overall_grade')->label('التقييم العام')->native(false)
                    ->options($options((array) ($s?->grades ?? []))),
                CheckboxList::make('insp.repairs')->label('إصلاحات / ملاحظات سريعة')->columns(2)
                    ->options($options((array) ($s?->repairs ?? []))),
                Textarea::make('insp.notes')->label('ملاحظات الفحص (بتظهر للعميل)')->rows(2)->maxLength(500)->columnSpanFull(),
            ]),
        ];
    }

    // ───────────────────────────── تحميل وحفظ

    public static function load(Item $item): array
    {
        $insp = ItemInspection::with('wheels')->where('item_id', $item->id)->first();
        if (! $insp) {
            return [];
        }

        return [
            'skipped' => $insp->skipped,
            'dot' => $insp->dotCode(),
            'dot_photo' => $insp->dot_photo,
            'overall_grade' => $insp->overall_grade,
            'repairs' => (array) $insp->repairs,
            'checks' => (array) $insp->checks,
            'notes' => $insp->notes,
            'wheels' => $insp->wheels->map(fn ($w) => $w->only(['tread_mm', 'tread_pct', 'tread_pct_is_manual']))->all(),
        ];
    }

    public static function save(Item $item, array $data): void
    {
        if (! $data || ! self::appliesTo($item->condition_id)) {
            return;
        }

        $skipped = (bool) ($data['skipped'] ?? false);
        $tread = self::hasTread($item->primary_category_id);
        $dot = $tread ? self::parseDot($data['dot'] ?? null) : null;

        $checks = array_values(array_filter((array) ($data['checks'] ?? []), fn ($c) => filled($c['label'] ?? null) && filled($c['value'] ?? null)));

        $insp = ItemInspection::updateOrCreate(['item_id' => $item->id], [
            'skipped' => $skipped,
            'dot_week' => $skipped ? null : $dot[0] ?? null,
            'dot_year' => $skipped ? null : $dot[1] ?? null,
            'dot_photo' => $skipped || ! $tread ? null : ($data['dot_photo'] ?? null),
            'overall_grade' => $skipped ? null : ($data['overall_grade'] ?? null),
            'repairs' => $skipped ? null : array_values((array) ($data['repairs'] ?? [])),
            'checks' => $skipped || $tread ? null : $checks,
            'notes' => $skipped ? null : ($data['notes'] ?? null),
        ]);

        $insp->wheels()->delete();
        if (! $skipped && $tread) {
            $pos = 0;
            foreach ((array) ($data['wheels'] ?? []) as $w) {
                $mm = is_numeric($w['tread_mm'] ?? null) ? (float) $w['tread_mm'] : null;
                $manual = (bool) ($w['tread_pct_is_manual'] ?? false);
                $pct = $manual && is_numeric($w['tread_pct'] ?? null) ? (int) $w['tread_pct'] : self::pct($mm);
                if ($mm === null && $pct === null) {
                    continue;
                }
                $insp->wheels()->create(['position' => ++$pos, 'tread_mm' => $mm, 'tread_pct' => $pct, 'tread_pct_is_manual' => $manual]);
            }
        }
    }

    /** سطر الملخص (للمراجعة والكارت بعدين): "إنتاج 2023 · المداس من 75% · ممتاز" */
    public static function summary(?ItemInspection $insp): ?string
    {
        if (! $insp || $insp->skipped) {
            return null;
        }
        $parts = array_filter([
            $insp->dot_year ? 'إنتاج ' . $insp->dot_year : null,
            ($p = $insp->minTreadPct()) !== null ? 'المداس من ' . $p . '%' : null,
            $insp->overall_grade,
        ]);

        return $parts ? implode(' · ', $parts) : null;
    }
}
