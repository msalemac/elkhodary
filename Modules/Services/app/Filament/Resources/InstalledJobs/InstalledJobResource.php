<?php

namespace Modules\Services\Filament\Resources\InstalledJobs;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Services\Filament\Resources\InstalledJobs\Pages\ManageInstalledJobs;
use Modules\Services\Models\InstalledJob;
use Modules\Services\Models\Service;
use Modules\Services\Support\YouTube;
use Modules\System\Support\Nav;

/** 📸 شغل ركّبناه (S-5) — /our-work + بوكس الرئيسية + "شوفه على عربية" في صفحة الصنف */
class InstalledJobResource extends Resource
{
    protected static ?string $model = InstalledJob::class;

    public static function getNavigationLabel(): string
    {
        return 'شغل ركّبناه';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('services');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('images');
    }

    public static function getNavigationSort(): ?int
    {
        return 15;
    }

    public static function getModelLabel(): string
    {
        return 'شغلانة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'شغل ركّبناه';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('youtube_url')->label('فيديو يوتيوب (اختياري)')->url()->maxLength(300)->columnSpanFull()
                ->live(onBlur: true)->withHelp('services.jobs')
                ->helperText('حط الرابط والعنوان بيتكتب لوحده لو فاضي')
                ->afterStateUpdated(function (?string $state, Get $get, Set $set) {
                    if ($state && blank($get('title')) && ($t = YouTube::title($state))) {
                        $set('title', mb_substr($t, 0, 150));
                    }
                }),
            TextInput::make('title')->withHelp('services.jobs.title')->label('العنوان')->required()->maxLength(150)->placeholder('طقم جنوط 18 على توسان'),
            TextInput::make('car_label')->withHelp('services.jobs.car')->label('العربية')->maxLength(120)->placeholder('هيونداي توسان 2020'),
            FileUpload::make('images')->withHelp('services.jobs.images')->label('الصور (الأولى = الغلاف)')->multiple()->reorderable()->maxFiles(12)->image()
                ->disk('public')->directory('jobs')->visibility('public')->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                ->maxSize(4096)->panelLayout('grid')->columnSpanFull(),
            Textarea::make('summary')->label('سطرين عن الشغلانة')->rows(2)->maxLength(400)->columnSpanFull(),
            Grid::make(3)->columnSpanFull()->schema([
                Select::make('service_id')->withHelp('services.jobs.service')->label('الخدمة')->options(fn () => Service::query()->orderBy('name')->pluck('name', 'id')->all())->searchable()->native(false),
                Select::make('item_id')->withHelp('services.jobs.item')->label('الصنف اللي اتركّب (بالكود)')->searchable()->native(false)
                    ->getSearchResultsUsing(fn (string $search) => \Modules\Catalog\Models\Item::query()
                        ->where(fn ($q) => $q->where('code', 'like', "%{$search}%")->orWhere('title', 'like', "%{$search}%"))
                        ->limit(20)->get()->mapWithKeys(fn ($i) => [$i->id => $i->code . ' — ' . $i->title])->all())
                    ->getOptionLabelUsing(fn ($value) => ($i = \Modules\Catalog\Models\Item::find($value)) ? $i->code . ' — ' . $i->title : null)
                    ->helperText('بيظهر في صفحة الصنف تحت "شوفه على عربية"'),
                DatePicker::make('done_at')->label('التاريخ')->default(now())->native(false),
            ]),
            // H-2: العربية من بيانات العربيات ← تظهر في نتيجة "اختار لعربيتك" لنفس العربية
            Select::make('car_id')->label('العربية من "اختار لعربيتك" (اختياري)')->searchable()->native(false)->columnSpanFull()->withHelp('services.jobs.car_link')
                ->getSearchResultsUsing(fn (string $search) => \Modules\Catalog\Models\Car::query()->with('make')
                    ->where(fn ($q) => $q->where('model', 'like', "%{$search}%")->orWhere('model_ar', 'like', "%{$search}%")
                        ->orWhereHas('make', fn ($m) => $m->where('name', 'like', "%{$search}%")->orWhere('name_ar', 'like', "%{$search}%")))
                    ->limit(30)->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()])->all())
                ->getOptionLabelUsing(fn ($value) => \Modules\Catalog\Models\Car::with('make')->find($value)?->label()),
            // H-2: موافقة العميل (إجباري عشان تظهر)
            Toggle::make('consent')->label('العميل موافق على نشر الصور')->inline(false)->live()->withHelp('services.jobs.consent'),
            TextInput::make('consent_note')->label('إزاي وافق؟')->maxLength(150)->placeholder('واتساب 12/12 · شفهي في المركز')
                ->visible(fn (Get $get) => (bool) $get('consent')),
            Toggle::make('is_visible')->label('ظاهر في الموقع')->default(true)->helperText(fn (Get $get) => $get('consent') ? null : '⚠ مش هتظهر غير لما العميل يوافق'),
            Toggle::make('is_featured')->withHelp('services.jobs.featured')->label('في بوكس الرئيسية')->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('done_at', 'desc')
            ->columns([
                ImageColumn::make('images')->label('')->disk('public')->stacked()->limit(3)->imageSize(44),
                TextColumn::make('title')->label('الشغلانة')->weight('bold')->searchable()->description(fn (InstalledJob $r) => $r->car_label),
                TextColumn::make('service.name')->label('الخدمة')->badge()->color('gray'),
                TextColumn::make('item.code')->label('الصنف')->badge()->color('info'),
                TextColumn::make('done_at')->label('التاريخ')->date('d/m/Y')->sortable(),
                ToggleColumn::make('is_featured')->label('الرئيسية'),
                \Filament\Tables\Columns\IconColumn::make('consent')->label('موافقة')->boolean()->tooltip(fn (InstalledJob $r) => $r->consent_note),
                ToggleColumn::make('is_visible')->label('ظاهر'),
            ])
            ->filters([SelectFilter::make('service_id')->label('الخدمة')->relationship('service', 'name')])
            ->recordActions([
                EditAction::make()->modalWidth('4xl'),
                \Filament\Actions\ActionGroup::make([
                    Action::make('view')->label('افتح')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (InstalledJob $r) => route('jobs.index') . '#job' . $r->id, true)->visible(fn (InstalledJob $r) => $r->is_visible),
                    DeleteAction::make(),
                ])->tooltip('المزيد')->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageInstalledJobs::route('/')];
    }
}
