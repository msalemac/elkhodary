<?php

namespace Modules\Catalog\Filament\Pages;

use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Modules\Catalog\Filament\Resources\Items\ItemResource;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Support\ItemAttributes;
use Modules\System\Support\Nav;

/**
 * 📱 الإضافة السريعة (للموبايل في المخزن): القسم والحالة ← سطر المقاس ← الإجباري بس ← صور ← الكود والكمية.
 * بيتحفظ مسودة (أو للمراجعة)، والباقي بيتكمّل بعدين من شاشة الصنف.
 * "احفظ وضيف غيره" بيسيب القسم والحالة زي ما هم.
 */
class QuickAddItem extends Page
{
    protected string $view = 'catalog::pages.quick-add';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return ItemResource::canCreate();
    }

    public static function getNavigationLabel(): string
    {
        return 'إضافة سريعة 📱';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('gallery');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('lightning');
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }

    public function getTitle(): string
    {
        return 'إضافة سريعة';
    }

    public function mount(): void
    {
        $this->form->fill(['status' => 'draft']);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->model(Item::class)
            ->components([
                Section::make()->schema(array_slice(ItemResource::basicsFields(), 0, 3)),
                Section::make('المقاس')
                    ->visible(fn (Get $get) => filled($get('primary_category_id')))
                    ->schema(fn (Get $get) => array_merge(
                        [ItemResource::smartField()],
                        ItemAttributes::fields($get('primary_category_id') ? (int) $get('primary_category_id') : null, requiredOnly: true),
                    )),
                Section::make('الصور')->schema([ItemResource::mediaFields()[0]]),
                Section::make('الكود والكمية')->schema(ItemResource::variantFields('dv')),
                Section::make()->schema([
                    Select::make('status')->label('احفظه كـ')->native(false)->required()
                        ->options(fn () => Item::userCanPublish()
                            ? ['draft' => 'مسودة', 'available' => 'متاح']
                            : ['draft' => 'مسودة (هكمّله بعدين)', 'in_review' => 'ابعته للمراجعة']),
                ]),
            ]);
    }

    public function save(bool $another = true): void
    {
        $data = $this->form->getState();
        $attrs = (array) ($data['attrs'] ?? []);
        $dv = (array) ($data['dv'] ?? []);

        $item = Item::create([
            'primary_category_id' => $data['primary_category_id'],
            'condition_id' => $data['condition_id'],
            'brand_id' => $data['brand_id'] ?? null,
            'title' => ItemAttributes::suggestTitle(
                (int) $data['primary_category_id'],
                isset($data['brand_id']) ? \Modules\Catalog\Models\Brand::find($data['brand_id'])?->name : null,
                $attrs,
            ) ?: 'صنف جديد',
            'status' => $data['status'] ?? 'draft',
            'sale_mode' => 'single',
        ]);

        ItemAttributes::save($item, $attrs);

        $fields = ['storage_location_id', 'stock_qty', 'low_stock_threshold'];
        if (ItemResource::canSeeSupplier()) {
            $fields = array_merge($fields, ['supplier_id', 'supplier_code']);
        }
        $variant = $item->ensureDefaultVariant();
        $variant->fill(array_intersect_key($dv, array_flip($fields)));
        $variant->stock_qty ??= 0;
        $variant->save();

        // الصور (بتتحفظ بعد ما الصنف يتعمل)
        $this->form->model($item)->saveRelationships();

        Notification::make()->success()
            ->title('اتحفظ ' . $item->code . ' ✓')
            ->body($item->title)
            ->actions([
                \Filament\Actions\Action::make('open')->label('افتحه')
                    ->url(ItemResource::getUrl('edit', ['record' => $item])),
            ])
            ->send();

        if ($another) {
            // صنف تاني من نفس النوع: القسم والحالة والماركة بيفضلوا
            $this->form->fill([
                'primary_category_id' => $data['primary_category_id'],
                'condition_id' => $data['condition_id'],
                'brand_id' => $data['brand_id'] ?? null,
                'status' => $data['status'] ?? 'draft',
            ]);
        } else {
            $this->redirect(ItemResource::getUrl('edit', ['record' => $item]));
        }
    }
}
