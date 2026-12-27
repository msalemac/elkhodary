<?php

namespace Modules\Services\Filament\Resources\Services;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Services\Filament\Resources\Services\Pages\CreateService;
use Modules\Services\Filament\Resources\Services\Pages\EditService;
use Modules\Services\Filament\Resources\Services\Pages\ListServices;
use Modules\Services\Models\Service;
use Modules\System\Filament\Forms\IconPicker;
use Modules\System\Support\Nav;

/** 🔧 الخدمات (S-1 — 01 §8 · 02 §11): البيانات + مجموعات الاختيارات بأسعار داخلية · البلوكات (S-2) */
class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return 'الخدمات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('services');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('wrench');
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public static function getModelLabel(): string
    {
        return 'خدمة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الخدمات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Tabs::make()->persistTabInQueryString()->tabs([
                Tab::make('الأساسي')->columns(2)->schema([
                    Select::make('service_category_id')->withHelp('svc.category')->label('القسم')->relationship('category', 'name')->required()->preload()->native(false),
                    TextInput::make('name')->label('اسم الخدمة')->required()->maxLength(150),
                    TextInput::make('slug')->withHelp('svc.slug')->label('الرابط')->maxLength(180)->unique(ignoreRecord: true)->prefix(fn () => url('services') . '/')
                        ->helperText('فاضي = من الاسم'),
                    TextInput::make('duration')->label('المدة')->maxLength(60)->placeholder('~30 دقيقة')->withHelp('svc.duration'),
                    Textarea::make('summary')->withHelp('svc.summary')->label('وصف قصير')->rows(2)->maxLength(400)->columnSpanFull(),
                    IconPicker::make('icon'),
                    FileUpload::make('image')->withHelp('svc.image')->label('صورة')->image()->disk('public')->directory('services')->visibility('public')
                        ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(4096)->slim(1600, 1200),   // FIX-91
                    Toggle::make('is_visible')->withHelp('svc.visible')->label('ظاهرة في الموقع')->default(true),
                    Toggle::make('is_featured')->withHelp('svc.featured')->label('مميزة (في الرئيسية)'),
                ]),
                Tab::make('الاختيارات والأسعار')->schema([
                    Toggle::make('show_prices')->label('اعرض الأسعار للعميل')->withHelp('svc.prices')
                        ->helperText('مقفولة = الأسعار للموظف بس (في اللوحة والكاونتر)'),
                    Repeater::make('optionGroups')->label('مجموعات الاختيارات')->relationship()->orderColumn('sort_order')
                        ->addActionLabel('+ مجموعة')->collapsible()->itemLabel(fn (array $state) => $state['name'] ?? null)->defaultItems(0)
                        ->schema([
                            TextInput::make('name')->withHelp('svc.option_group')->label('اسم المجموعة')->required()->maxLength(100)->placeholder('النوع · المكان'),
                            Toggle::make('multiple')->withHelp('svc.multiple')->label('يختار أكتر من واحد')->inline(false),
                            Repeater::make('options')->label('الاختيارات')->relationship()->orderColumn('sort_order')->columns(2)
                                ->addActionLabel('+ اختيار')->defaultItems(1)->columnSpanFull()
                                ->schema([
                                    TextInput::make('name')->label('الاختيار')->required()->maxLength(100),
                                    TextInput::make('price')->withHelp('svc.option_price')->label('السعر (داخلي)')->numeric()->minValue(0)->suffix('ج'),
                                ]),
                        ])->columns(2)->withHelp('svc.options'),
                ]),
                Tab::make('البلوكات (الصفحة)')->schema([
                    \Modules\Content\Support\Blocks::builder('blocks')->withHelp('content.blocks'),
                ]),
                Tab::make('السيو')->columns(1)->schema([
                    TextInput::make('meta_title')->withHelp('seo.title')->label('عنوان جوجل')->maxLength(70)->placeholder('لو فاضي ← اسم الخدمة'),
                    Textarea::make('meta_description')->withHelp('seo.description')->label('وصف جوجل')->rows(2)->maxLength(300)->placeholder('لو فاضي ← الوصف القصير'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')->defaultSort('sort_order')
            ->modifyQueryUsing(fn ($query) => $query->with('category')->withCount('optionGroups'))
            ->columns([
                TextColumn::make('name')->label('الخدمة')->weight('bold')->searchable()->description(fn (Service $r) => $r->duration),
                TextColumn::make('category.name')->label('القسم')->badge()->color('gray'),
                TextColumn::make('option_groups_count')->label('اختيارات')->badge()->color('info'),
                // F-82: لينك ثابت للخدمة — اضغط عليه يتنسخ
                TextColumn::make('link')->label('اللينك')->state(fn (Service $r) => '/services/' . $r->slug)
                    ->icon('heroicon-o-link')->color('gray')->copyable()->copyableState(fn (Service $r) => $r->url())
                    ->copyMessage('اللينك اتنسخ ✓')->extraAttributes(['dir' => 'ltr'])->tooltip('اضغط عشان تنسخ اللينك كامل')->toggleable(),
                IconColumn::make('is_featured')->label('مميزة')->boolean(),
                IconColumn::make('is_visible')->label('ظاهرة')->boolean(),
            ])
            ->filters([SelectFilter::make('service_category_id')->label('القسم')->relationship('category', 'name')])
            ->recordActions([
                EditAction::make(),
                \Filament\Actions\ActionGroup::make([
                    Action::make('view')->label('افتح')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (Service $r) => $r->url(), true)->visible(fn (Service $r) => $r->is_visible),
                    DeleteAction::make(),
                ])->tooltip('المزيد')->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
