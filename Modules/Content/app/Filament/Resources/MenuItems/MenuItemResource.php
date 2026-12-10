<?php

namespace Modules\Content\Filament\Resources\MenuItems;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Content\Filament\Resources\MenuItems\Pages\ManageMenuItems;
use Modules\Content\Models\MenuItem;

/**
 * القوائم: الهيدر والفوتر — عناصر بالترتيب (اسحب للترتيب).
 * لو قائمة الهيدر فاضية، الموقع بيعرض الروابط الافتراضية.
 */
class MenuItemResource extends Resource
{
    protected static ?string $model = MenuItem::class;

    protected static ?string $slug = 'menus';

    public static function getNavigationLabel(): string
    {
        return 'القوائم';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'المحتوى';
    }

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-bars-3';
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }

    public static function getModelLabel(): string
    {
        return 'عنصر قائمة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'القوائم';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('menu')->label('القائمة')->options(MenuItem::menus())->required()->native(false)
                ->default(fn ($livewire) => $livewire->activeTab ?? 'header'),
            TextInput::make('label')->label('الاسم الظاهر')->required()->maxLength(100),
            Select::make('icon')->label('الأيقونة')->native(false)->searchable()->allowHtml()
                ->options(fn () => collect(MenuItem::icons())->mapWithKeys(fn (string $label, string $icon) => [
                    $icon => '<span style="display:inline-flex;align-items:center;gap:.5rem">'
                        . svg($icon, 'h-5 w-5', ['style' => 'width:1.25rem;height:1.25rem'])->toHtml()
                        . e($label) . '</span>',
                ])->all())
                ->placeholder('من غير أيقونة')
                ->helperText('بتظهر في الفوتر وقائمة الموبايل'),
            Select::make('type')->label('النوع')->options(MenuItem::types())->required()->native(false)
                ->default('page')->live(),
            Select::make('page_id')->label('الصفحة')
                ->relationship('page', 'title')->searchable()->preload()
                ->required(fn (Get $get) => $get('type') === 'page')
                ->visible(fn (Get $get) => $get('type') === 'page'),
            TextInput::make('url')->label('الرابط')->maxLength(500)
                ->placeholder('/صفحة · #contact · https://…')
                ->required(fn (Get $get) => $get('type') === 'url')
                ->visible(fn (Get $get) => $get('type') === 'url')
                ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                    if ($value && ! preg_match('~^(/|#|https?://|tel:|mailto:)~i', $value)) {
                        $fail('الرابط لازم يبدأ بـ / أو # أو https:// أو tel: أو mailto:');
                    }
                }),
            Toggle::make('new_tab')->label('يفتح في تاب جديد')->inline(false),
            Toggle::make('is_visible')->label('ظاهر')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->label('الاسم')->weight('bold')
                    ->icon(fn (MenuItem $record) => $record->icon),
                TextColumn::make('type')->label('النوع')->badge()
                    ->formatStateUsing(fn (string $state) => MenuItem::types()[$state] ?? $state),
                TextColumn::make('target')->label('بيروح على')->color('gray')
                    ->state(fn (MenuItem $record) => match ($record->type) {
                        'home' => '/',
                        'page' => $record->page ? '/' . $record->page->slug . ($record->page->is_published ? '' : ' (مش منشورة)') : '— الصفحة اتمسحت',
                        default => $record->url,
                    }),
                IconColumn::make('is_visible')->label('ظاهر')->boolean(),
            ])
            ->reorderable('sort')
            ->defaultSort('sort')
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMenuItems::route('/'),
        ];
    }
}
