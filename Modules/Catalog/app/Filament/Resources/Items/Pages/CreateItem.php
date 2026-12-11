<?php

namespace Modules\Catalog\Filament\Resources\Items\Pages;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\CreateRecord\Concerns\HasWizard;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard\Step;
use Illuminate\Support\HtmlString;
use Modules\Catalog\Filament\Resources\Items\ItemResource;
use Modules\Catalog\Models\Brand;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Condition;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Support\Inspection;
use Modules\Catalog\Support\ItemAttributes;
use Modules\Catalog\Support\ItemCode;

/**
 * إضافة صنف = Wizard من 6 خطوات (docs/01 · 04 المرحلة 2):
 * 1 القسم والحالة · 2 المواصفات (+ الكتابة الذكية) · 3 الصور · 4 الاسم والوصف (مقترح لوحده)
 * · 5 التاجر والمخزون والبيع · 6 المراجعة والحفظ.
 * التعديل بعدين من شاشة الصنف الكاملة (نفس الخانات).
 */
class CreateItem extends CreateRecord
{
    use HasWizard;
    use SavesItemExtras;

    protected static string $resource = ItemResource::class;

    protected function getSteps(): array
    {
        return [
            Step::make('القسم والحالة')
                ->icon('heroicon-o-squares-2x2')
                ->description('النوع والكود')
                ->columns(2)
                ->schema(ItemResource::basicsFields()),

            Step::make('المواصفات')
                ->icon('heroicon-o-adjustments-horizontal')
                ->description('المقاسات والتفاصيل')
                ->columns(2)
                ->schema(fn (Get $get) => ItemResource::specsSchema($get))
                // الاسم بيتقترح لوحده أول ما المواصفات تخلص (لو لسه فاضي)
                ->afterValidation(function (Get $get, Set $set) {
                    if (blank($get('title'))) {
                        $set('title', ItemResource::suggestedTitle($get));
                    }
                }),

            // 📋 الفحص (STEP 13): بيظهر بس لو حالة الصنف فيها "تقرير فحص" — وممكن يتخطّى
            Step::make('الفحص')
                ->icon('heroicon-o-clipboard-document-check')
                ->description('اختياري')
                ->visible(fn (Get $get) => Inspection::appliesTo($get('condition_id')))
                ->schema(Inspection::fields()),

            Step::make('الصور')
                ->icon('heroicon-o-photo')
                ->description('اختياري')
                ->schema(ItemResource::mediaFields()),

            Step::make('الاسم والوصف')
                ->icon('heroicon-o-pencil-square')
                ->description('اللي العميل بيشوفه')
                ->schema(ItemResource::nameFields()),

            Step::make('التاجر والمخزون')
                ->icon('heroicon-o-archive-box')
                ->description('الكود والكمية والمكان')
                ->columns(2)
                ->schema(array_merge(
                    ItemResource::variantFields('dv'),
                    ItemResource::saleFields(),
                )),

            Step::make('المراجعة')
                ->icon('heroicon-o-check-badge')
                ->description('راجع واحفظ')
                ->schema([
                    TextEntry::make('review')->hiddenLabel()
                        ->state(fn (Get $get) => new HtmlString(view('catalog::wizard.review', ['rows' => static::reviewRows($get)])->render())),
                    Section::make()->columns(2)->schema([
                        Select::make('status')->label('احفظه كـ')->native(false)->required()->default('draft')
                            ->options(fn () => Item::userCanPublish()
                                ? array_intersect_key(Item::statuses(), array_flip(['draft', 'available', 'hidden']))
                                : ['draft' => 'مسودة (هكمّله بعدين)', 'in_review' => 'ابعته للمراجعة'])
                            ->withHelp('catalog.item.status'),
                        Toggle::make('is_featured')->label('مميز (يظهر في الرئيسية)')->inline(false),
                        Textarea::make('internal_notes')->label('ملاحظات داخلية (ما بتظهرش للعميل)')->rows(2)->columnSpanFull(),
                    ]),
                ]),
        ];
    }

    /** ملخص كل اللي اتكتب (للخطوة الأخيرة) */
    public static function reviewRows(Get $get): array
    {
        $category = $get('primary_category_id') ? Category::find($get('primary_category_id')) : null;
        $condition = $get('condition_id') ? Condition::find($get('condition_id')) : null;
        $rows = [
            'القسم' => $category?->fullName(),
            'الحالة' => $condition?->name,
            'الكود' => ($category && $condition) ? ItemCode::prefixFor($category->id, $condition->id) . '-… (بيتحدد عند الحفظ)' : null,
            'الماركة' => $get('brand_id') ? Brand::find($get('brand_id'))?->name : null,
            'الاسم' => $get('title'),
        ];

        $values = (array) $get('attrs');
        foreach (ItemAttributes::forCategory($category?->id, false) as $attr) {
            $v = $values[$attr->key] ?? null;
            if ($v === null || $v === '' || $v === []) {
                $rows[$attr->name] = $attr->pivot->is_required ? '⚠ ناقصة' : null;

                continue;
            }
            $rows[$attr->name] = match ($attr->type) {
                'select' => optional($attr->options->firstWhere('id', (int) $v))->display(),
                'multiselect' => $attr->options->whereIn('id', (array) $v)->map->display()->implode('، '),
                'boolean' => $v ? 'نعم' : 'لا',
                'number' => ItemAttributes::formatNumber($v, $attr) . ($attr->unit ? ' ' . $attr->unit : ''),
                default => (string) $v,
            };
        }

        $dv = (array) $get('dv');
        $rows['الكمية'] = isset($dv['stock_qty']) && $dv['stock_qty'] !== '' ? $dv['stock_qty'] . ' قطعة' : null;
        $rows['طريقة البيع'] = Item::saleModes()[$get('sale_mode')] ?? null;
        if ($get('sale_mode') === 'set_only') {
            $rows['عدد القطع في الطقم'] = $get('set_size');
        }
        if (Inspection::appliesTo($get('condition_id'))) {
            $insp = (array) $get('insp');
            if (! empty($insp['skipped'])) {
                $rows['الفحص'] = 'من غير فحص';
            } else {
                $dot = Inspection::parseDot($insp['dot'] ?? null);
                $pcts = array_filter(array_map(fn ($w) => $w['tread_pct'] ?? null, (array) ($insp['wheels'] ?? [])), fn ($v) => $v !== null && $v !== '');
                $rows['الفحص'] = implode(' · ', array_filter([
                    $dot ? 'إنتاج ' . $dot[1] : null,
                    $pcts ? 'المداس من ' . min($pcts) . '%' : null,
                    $insp['overall_grade'] ?? null,
                ])) ?: '⚠ لسه ما اتكتبش';
            }
        }
        $images = (array) $get('images');
        $rows['الصور'] = $images ? count($images) . ' صورة' : 'من غير صور';

        return array_filter($rows, fn ($v) => $v !== null && $v !== '');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->pullExtras($data);
    }

    protected function afterCreate(): void
    {
        $this->saveExtras($this->record);
    }

    /** بعد الإضافة ← التعديل (النسخ لو القسم فيه نسخ) */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
