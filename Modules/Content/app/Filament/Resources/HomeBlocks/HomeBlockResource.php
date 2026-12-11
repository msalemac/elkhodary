<?php

namespace Modules\Content\Filament\Resources\HomeBlocks;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Modules\Content\Filament\Resources\HomeBlocks\Pages\ManageHomeBlocks;
use Modules\Content\Models\HomeBlock;
use Modules\Content\Support\HomeBlocks;
use Modules\System\Support\Icons;
use Modules\System\Support\Nav;

/**
 * 🧱 الرئيسية = بلوكات: اسحب للترتيب · اقفل/افتح · عدّل عنوان وإعدادات كل بلوك.
 * أي نوع بلوك تقدر تضيفه أكتر من مرة (مثلًا بانرين في أماكن مختلفة).
 */
class HomeBlockResource extends Resource
{
    protected static ?string $model = HomeBlock::class;

    public static function getNavigationLabel(): string
    {
        return 'الرئيسية';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('content');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('house-line');
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public static function getModelLabel(): string
    {
        return 'بلوك';
    }

    public static function getPluralModelLabel(): string
    {
        return 'بلوكات الرئيسية';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make()->columns(2)->columnSpanFull()->schema([
                Select::make('type')->label('نوع البلوك')->required()->native(false)->live()
                    ->options(collect(HomeBlocks::TYPES)->map(fn ($t) => $t['label'])->all())
                    ->withHelp('content.home.type'),
                Select::make('background')->label('الخلفية')->options(HomeBlocks::BACKGROUNDS)->default('default')->required()->native(false),
                TextInput::make('eyebrow')->label('سطر صغير فوق العنوان')->maxLength(120)->placeholder('مثال: وصل حديثًا'),
                TextInput::make('title')->label('العنوان')->maxLength(200)->placeholder('فاضي ← من غير عنوان'),
                TextInput::make('subtitle')->label('وصف تحت العنوان')->maxLength(500)->columnSpanFull(),
                Toggle::make('is_active')->label('ظاهر في الموقع')->default(true)->inline(false),
            ]),
            ...array_map(fn ($c) => $c->columnSpanFull(), HomeBlocks::fields()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')->label('البلوك')->weight('bold')
                    ->formatStateUsing(fn (HomeBlock $record) => $record->typeLabel())
                    ->icon(fn (HomeBlock $record) => Icons::component(HomeBlocks::TYPES[$record->type]['icon'] ?? 'square')),
                TextColumn::make('title')->label('العنوان')->placeholder('—')->limit(50),
                TextColumn::make('background')->label('الخلفية')->badge()->color('gray')
                    ->formatStateUsing(fn (?string $state) => HomeBlocks::BACKGROUNDS[$state] ?? $state),
                ToggleColumn::make('is_active')->label('ظاهر'),
            ])
            ->reorderable('sort')
            ->defaultSort('sort')
            ->paginated(false)
            ->recordActions([
                EditAction::make()->modalWidth(Width::FourExtraLarge),
                Action::make('duplicate')->label('نسخة')->icon('heroicon-o-document-duplicate')->color('gray')
                    ->action(function (HomeBlock $record): void {
                        $copy = $record->replicate();
                        $copy->is_active = false;
                        $copy->sort = (int) HomeBlock::max('sort') + 1;
                        $copy->save();
                    }),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageHomeBlocks::route('/'),
        ];
    }
}
