<?php

namespace Modules\Catalog\Filament\Resources\Items\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Filament\Resources\Items\ItemResource;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\ItemVariant;
use Modules\Catalog\Support\ItemAttributes;
use Modules\Catalog\Support\VariantGenerator;

/**
 * النسخ: كل نسخة ليها كودها وتاجرها وكود التاجر ومكانها وكميتها.
 * "توليد النسخ": اختار قيم كل خاصية "بتعمل نسخ" ← كل التركيبات بتتعمل (الموجود ما يتكررش).
 */
class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return 'النسخ';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components(array_merge(
            ItemResource::variantFields(),
            [Toggle::make('is_visible')->label('ظاهرة في الموقع')->inline(false)],
        ));
    }

    public function table(Table $table): Table
    {
        /** @var Item $item */
        $item = $this->getOwnerRecord();
        $axes = ItemAttributes::forCategory($item->primary_category_id, true);
        $canSupplier = ItemResource::canSeeSupplier();

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['axisValues.attribute', 'axisValues.option', 'supplier', 'storageLocation']))
            ->description($axes->isEmpty()
                ? 'القسم ده مالوش خصائص "بتعمل نسخ" — الصنف ليه نسخة واحدة (بياناتها في الفورم فوق).'
                : 'خصائص النسخ: ' . $axes->pluck('name')->implode(' · ') . ' — اضغط "توليد النسخ".')
            ->columns([
                TextColumn::make('sku')->label('الكود')->weight('bold')->copyable(),
                TextColumn::make('label')->label('النسخة')->state(fn (ItemVariant $record) => $record->label()),
                TextColumn::make('supplier.name')->label('التاجر 🔒')->placeholder('—')->visible($canSupplier),
                TextColumn::make('supplier_code')->label('كود التاجر 🔒')->placeholder('—')->copyable()->visible($canSupplier),
                TextColumn::make('storageLocation.code')->label('المكان')->placeholder('—'),
                TextColumn::make('stock_qty')->label('الكمية')->numeric(decimalPlaces: 0)
                    ->color(fn (ItemVariant $record) => $record->isLowStock() ? 'danger' : null),
                IconColumn::make('is_default')->label('أساسية')->boolean()->trueIcon('heroicon-o-star')->falseIcon('heroicon-o-minus')->falseColor('gray'),
                IconColumn::make('is_visible')->label('ظاهرة')->boolean(),
            ])
            ->headerActions([
                Action::make('generate')->label('توليد النسخ')->icon('heroicon-o-squares-plus')
                    ->visible(fn () => $axes->isNotEmpty())
                    ->modalDescription('اختار القيم لكل خاصية — هتتعمل نسخة لكل تركيبة (الموجود ما بيتكررش).')
                    ->schema(fn () => $axes->map(fn ($attr) => in_array($attr->type, ['select', 'multiselect'], true)
                        ? Select::make('axes.' . $attr->key)->label($attr->name)->multiple()->native(false)
                            ->options($attr->options->mapWithKeys(fn ($o) => [$o->id => $o->display()])->all())
                        : TagsInput::make('axes.' . $attr->key)->label($attr->name . ($attr->unit ? " ({$attr->unit})" : ''))
                            ->placeholder('اكتب القيمة واضغط Enter')
                            ->nestedRecursiveRules($attr->type === 'number' ? ['numeric'] : ['max:200'])
                    )->all())
                    ->action(function (array $data) use ($item) {
                        $n = VariantGenerator::generate($item->fresh(), (array) ($data['axes'] ?? []));
                        Notification::make()->success()->title($n ? "اتعمل {$n} نسخة جديدة" : 'مفيش تركيبات جديدة')->send();
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (ItemVariant $record) => ! $record->is_default),
            ])
            ->defaultSort('sort_order')
            ->paginated(false);
    }
}
