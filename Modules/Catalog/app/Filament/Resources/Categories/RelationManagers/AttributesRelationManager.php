<?php

namespace Modules\Catalog\Filament\Resources\Categories\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Models\Attribute;
use Modules\Catalog\Models\Category;

/**
 * خصائص القسم: إجبارية؟ بتعمل نسخ؟ — والأقسام اللي تحته بتورثها.
 * الخصائص نفسها (الاسم، النوع، الاختيارات) من: الكتالوج ← الخصائص.
 */
class AttributesRelationManager extends RelationManager
{
    protected static string $relationship = 'catalogAttributes';

    protected static ?string $modelLabel = 'خاصية';   // FIX-130: كان "تعديل attribute"


    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return 'الخصائص';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->pivotFields());
    }

    protected function pivotFields(): array
    {
        return [
            Toggle::make('is_required')->label('إجبارية')->withHelp('catalog.category_attribute.required')
                ->helperText('الصنف ما يتحفظش من غيرها'),
            Toggle::make('is_variant_axis')->label('بتعمل نسخ')->withHelp('catalog.category_attribute.variant_axis')
                ->helperText('كل قيمة = نسخة (مثلًا السُمك 15 · 20 · 25 مم) بسعرها وكميتها'),
            TextInput::make('sort_order')->label('الترتيب')->numeric()->default(0),
        ];
    }

    public function table(Table $table): Table
    {
        /** @var Category $category */
        $category = $this->getOwnerRecord();
        $inherited = collect($category->ancestors())
            ->flatMap(fn (Category $c) => $c->catalogAttributes->map(fn ($a) => $a->name . ' (من ' . $c->name . ')'))
            ->implode(' · ');

        return $table
            ->description($inherited ? 'بيورث كمان: ' . $inherited : 'الأقسام اللي تحت القسم ده هتورث الخصائص دي')
            ->columns([
                TextColumn::make('name')->label('الخاصية')->weight('bold'),
                TextColumn::make('type')->label('النوع')->badge()->formatStateUsing(fn (string $state) => Attribute::types()[$state] ?? $state),
                TextColumn::make('unit')->label('الوحدة')->placeholder('—'),
                IconColumn::make('is_required')->label('إجبارية')->boolean(),
                IconColumn::make('is_variant_axis')->label('بتعمل نسخ')->boolean(),
            ])
            ->headerActions([
                AttachAction::make()->label('إضافة خاصية')->preloadRecordSelect()
                    ->recordSelectSearchColumns(['name', 'key'])
                    ->schema(fn (AttachAction $action): array => array_merge([$action->getRecordSelect()->label('الخاصية')], $this->pivotFields())),
            ])
            ->recordActions([
                EditAction::make(),
                DetachAction::make()->label('شيل من القسم'),
            ]);
    }
}
