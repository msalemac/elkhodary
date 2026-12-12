<?php

namespace Modules\Content\Filament\Resources\HomeLayouts;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Content\Filament\Resources\HomeLayouts\Pages\EditHomeLayout;
use Modules\Content\Filament\Resources\HomeLayouts\Pages\ListHomeLayouts;
use Modules\Content\Models\HomeBox;
use Modules\Content\Models\HomeLayout;
use Modules\Content\Models\HomeRow;
use Modules\Content\Support\HomeGrid;
use Modules\System\Support\Nav;

/**
 * 🧱 الرئيسية = شبكة (STEP 15): نسخ ← صفوف (تقسيمة) ← بوكسات.
 * نسخة واحدة بس منشورة · "معاينة" بتفتح الموقع بالنسخة دي قبل النشر · "نسخة" و"قالب" للتجربة من غير ما تبوّظ المنشور.
 */
class HomeLayoutResource extends Resource
{
    protected static ?string $model = HomeLayout::class;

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
        return 'نسخة الرئيسية';
    }

    public static function getPluralModelLabel(): string
    {
        return 'نسخ الرئيسية';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('اسم النسخة')->required()->maxLength(120),
                Toggle::make('is_template')->label('قالب (للنسخ منه بس)')->inline(false),
            ]),

            Repeater::make('rows')->label('الصفوف')->relationship('rows')->orderColumn('sort_order')
                ->columnSpanFull()->collapsible()->cloneable()
                ->itemLabel(fn (array $state) => (HomeRow::PRESETS[$state['preset'] ?? 'full'] ?? '') . ' · '
                    . collect($state['boxes'] ?? [])->map(fn ($b) => HomeGrid::TYPES[$b['type'] ?? '']['label'] ?? '—')->implode(' + '))
                ->addActionLabel('إضافة صف')
                ->schema([
                    Grid::make(2)->schema([
                        Select::make('preset')->label('التقسيمة')->options(HomeRow::PRESETS)->default('full')->required()->native(false)->live()
                            ->withHelp('content.home.preset'),
                        Select::make('background')->label('خلفية الصف')->options(HomeRow::BACKGROUNDS)->default('default')->required()->native(false),
                    ]),
                    Repeater::make('boxes')->label('البوكسات')->relationship('boxes')->orderColumn('slot')
                        ->maxItems(fn (Get $get) => HomeRow::SLOTS[$get('preset') ?? 'full'] ?? 1)
                        ->collapsible()->addActionLabel('إضافة بوكس')
                        ->itemLabel(fn (array $state) => (HomeGrid::TYPES[$state['type'] ?? '']['label'] ?? 'بوكس')
                            . (($state['is_visible'] ?? true) ? '' : ' (مخفي)'))
                        ->schema([
                            Grid::make(4)->schema([
                                Select::make('type')->label('النوع')->options(collect(HomeGrid::TYPES)->map(fn ($t) => $t['label'])->all())
                                    ->required()->native(false)->live()->columnSpan(2)->withHelp('content.home.box_type'),
                                Select::make('devices')->label('يظهر على')->options(HomeBox::DEVICES)->default('both')->required()->native(false),
                                Toggle::make('is_visible')->label('ظاهر')->default(true)->inline(false),
                                DateTimePicker::make('starts_at')->label('يبدأ (اختياري)')->native(false)->seconds(false),
                                DateTimePicker::make('ends_at')->label('ينتهي (اختياري)')->native(false)->seconds(false)->after('starts_at'),
                                TextInput::make('mobile_sort')->label('ترتيبه على الموبايل')->numeric()->default(0)
                                    ->helperText('في الصفوف المتقسمة: الأصغر فوق'),
                            ]),
                            ...HomeGrid::fields(),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('النسخة')->weight('bold')->searchable(),
                IconColumn::make('is_published')->label('منشورة')->boolean(),
                IconColumn::make('is_template')->label('قالب')->boolean(),
                TextColumn::make('rows_count')->label('صفوف')->counts('rows'),
                TextColumn::make('published_at')->label('اتنشرت')->since()->placeholder('—'),
                TextColumn::make('updated_at')->label('آخر تعديل')->since(),
            ])
            ->defaultSort('is_published', 'desc')
            ->recordActions([
                static::publishAction(),
                Action::make('preview')->label('معاينة')->icon('heroicon-o-eye')->color('gray')
                    ->url(fn (HomeLayout $record) => route('home', ['preview' => $record->id]), shouldOpenInNewTab: true),
                static::duplicateAction(),
                EditAction::make(),
                DeleteAction::make()->hidden(fn (HomeLayout $record) => $record->is_published),
            ]);
    }

    public static function publishAction(): Action
    {
        return Action::make('publish')->label('انشر')->icon('heroicon-o-rocket-launch')->color('success')
            ->hidden(fn (HomeLayout $record) => $record->is_published || $record->is_template)
            ->requiresConfirmation()->modalDescription('النسخة دي هتبقى الرئيسية اللي العملاء بيشوفوها. النسخة المنشورة دلوقتي بتفضل محفوظة وتقدر ترجعلها.')
            ->action(function (HomeLayout $record) {
                $record->publish();
                Notification::make()->success()->title('اتنشرت ✅')->send();
            });
    }

    public static function duplicateAction(): Action
    {
        return Action::make('duplicate')->label('نسخة')->icon('heroicon-o-document-duplicate')->color('gray')
            ->schema([
                TextInput::make('name')->label('اسم النسخة الجديدة')->required()->default(fn (HomeLayout $record) => $record->name . ' (نسخة)'),
                Toggle::make('template')->label('احفظها كقالب'),
            ])
            ->action(function (HomeLayout $record, array $data) {
                $copy = $record->duplicate($data['name'], (bool) $data['template']);
                Notification::make()->success()->title('اتعملت نسخة')->send();

                return redirect(static::getUrl('edit', ['record' => $copy]));
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHomeLayouts::route('/'),
            'edit' => EditHomeLayout::route('/{record}/edit'),
        ];
    }
}
