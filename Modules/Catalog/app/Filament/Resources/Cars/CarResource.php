<?php

namespace Modules\Catalog\Filament\Resources\Cars;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Catalog\Filament\Resources\Cars\Pages\CreateCar;
use Modules\Catalog\Filament\Resources\Cars\Pages\EditCar;
use Modules\Catalog\Filament\Resources\Cars\Pages\ListCars;
use Modules\Catalog\Models\Car;
use Modules\Catalog\Models\CarMake;
use Modules\System\Support\Nav;

/**
 * 🚗 بيانات العربيات (STEP 23 — 02 §28): الجدول · الفلاتر (ناقص مقاس كاوتش / سن صواميل / له أكتر من فئة) · 🔄 تحديث من ANKUSI.
 * أي حفظ يدوي ← السطر بيتقفل 🔒 لوحده (ما يتلمسش في التحديث الجاي).
 */
class CarResource extends Resource
{
    protected static ?string $model = Car::class;

    public static function getNavigationLabel(): string
    {
        return 'بيانات العربيات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('fitment');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('car-profile');
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    /** 🔄 شارة لما الفحص الأسبوعي يلاقي إصدار جديد (STEP 24) */
    public static function getNavigationBadge(): ?string
    {
        return rescue(fn () => app(\Modules\Catalog\Settings\FitmentSettings::class)->update_available ? '🔄' : null, null, false);
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'فيه تحديث لبيانات العربيات';
    }

    public static function getModelLabel(): string
    {
        return 'عربية';
    }

    public static function getPluralModelLabel(): string
    {
        return 'العربيات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('العربية')->columns(3)->columnSpanFull()->schema([
                Select::make('car_make_id')->label('الماركة')->relationship('make', 'name')
                    ->getOptionLabelFromRecordUsing(fn (CarMake $m) => $m->label() . ($m->name_ar ? " ({$m->name})" : ''))
                    ->searchable()->preload()->required()->native(false)
                    ->createOptionForm([TextInput::make('name')->label('الاسم (إنجليزي)')->required(), TextInput::make('name_ar')->label('بالعربي'),
                        TextInput::make('slug')->label('الرابط')->required()]),
                TextInput::make('model')->label('الموديل')->required()->maxLength(120),
                TextInput::make('model_ar')->label('الموديل بالعربي')->maxLength(120),
                TextInput::make('year_from')->label('من سنة')->numeric()->required()->minValue(1960)->maxValue(2100),
                TextInput::make('year_to')->label('لحد سنة')->numeric()->minValue(1960)->maxValue(2100)->gte('year_from')->placeholder('لحد دلوقتي'),
                TextInput::make('trim')->label('الفئة / الشكل')->maxLength(120)->withHelp('fit.car.trim')
                    ->helperText('بس لو نفس الموديل في نفس السنة ليه أكتر من نسخة بمقاسات مختلفة'),
            ]),
            Section::make('الجنط')->columns(4)->columnSpanFull()->schema([
                TextInput::make('bolt_pattern')->label('PCD')->placeholder('5x114.3')->maxLength(20)->withHelp('attr.pcd')
                    ->regex('/^\d{1,2}x\d{2,3}(\.\d+)?$/'),
                TextInput::make('center_bore')->label('السنتر (مم)')->numeric()->step(0.1)->withHelp('attr.center_bore'),
                TextInput::make('offset_min')->label('أقل أوفست')->numeric()->withHelp('attr.offset'),
                TextInput::make('offset_max')->label('أعلى أوفست')->numeric()->gte('offset_min'),
                TagsInput::make('rim_sizes')->label('أقطار الجنط المسموحة')->placeholder('16 ثم Enter')->columnSpan(2)
                    ->nestedRecursiveRules(['integer', 'between:12,26']),
                TextInput::make('flush_wheel')->label('جنط "فلاش" مرجعي')->maxLength(60)->placeholder('18x8J ET40'),
                TextInput::make('max_wheel')->label('أقصى جنط مرجعي')->maxLength(60),
            ]),
            Section::make('الكاوتش والصواميل والحساسات (يدوي — مش في ANKUSI)')->columns(4)->columnSpanFull()->schema([
                TagsInput::make('tire_sizes')->label('مقاسات الكاوتش الأصلية')->placeholder('205/55R16 ثم Enter')->columnSpan(2)
                    ->nestedRecursiveRules(['regex:/^\d{3}\/\d{2}R\d{2}$/'])->withHelp('fit.car.tires'),
                TextInput::make('nut_thread')->label('سن الصواميل')->placeholder('M12x1.5')->maxLength(20)->withHelp('attr.thread'),
                Select::make('nut_seat')->label('شكل الصامولة')->options(Car::SEATS)->native(false),
                Toggle::make('has_tpms')->label('فيها حساسات ضغط (TPMS)')->inline(false),
            ]),
            Section::make('المصدر')->columns(3)->columnSpanFull()->collapsed()->schema([
                Select::make('source')->label('المصدر')->options(Car::SOURCES)->default('manual')->native(false)->disabled()->dehydrated(),
                TextInput::make('chassis_code')->label('كود الشاسيه')->maxLength(40),
                Toggle::make('is_locked')->label('🔒 مقفول ضد التحديث')->inline(false)->default(true)->withHelp('fit.car.locked'),
                Textarea::make('notes')->label('ملاحظات')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('make'))
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('make.name')->label('الماركة')->sortable()->searchable()
                    ->formatStateUsing(fn ($state, Car $record) => $record->make?->label()),
                TextColumn::make('model')->label('الموديل')->searchable()->sortable()
                    ->description(fn (Car $r) => $r->trim),
                TextColumn::make('year_from')->label('السنين')->sortable()->state(fn (Car $r) => $r->years()),
                TextColumn::make('bolt_pattern')->label('PCD')->fontFamily('mono')->placeholder('—')->searchable(),
                TextColumn::make('center_bore')->label('السنتر')->placeholder('—'),
                TextColumn::make('oe')->label('الجنط الأصلي')->state(fn (Car $r) => $r->oeLabel())->placeholder('—')->fontFamily('mono'),
                TextColumn::make('tire_sizes')->label('الكاوتش')->badge()->placeholder('ناقص')->color('gray'),
                TextColumn::make('source')->label('المصدر')->badge()->formatStateUsing(fn ($state) => Car::SOURCES[$state] ?? $state)
                    ->color(fn ($state) => ['ankusi' => 'info', 'manual' => 'success', 'visit' => 'warning'][$state] ?? 'gray'),
                IconColumn::make('is_locked')->label('🔒')->boolean()->trueIcon('heroicon-o-lock-closed')->falseIcon('heroicon-o-lock-open'),
            ])
            ->filters([
                SelectFilter::make('car_make_id')->label('الماركة')->relationship('make', 'name')->searchable()->preload(),
                SelectFilter::make('source')->label('المصدر')->options(Car::SOURCES),
                TernaryFilter::make('is_locked')->label('🔒 مقفول'),
                Filter::make('popular')->label('ماركات مشهورة في مصر بس')
                    ->query(fn (Builder $query) => $query->whereHas('make', fn ($m) => $m->where('is_popular', true))),
                Filter::make('no_tires')->label('ناقص مقاس كاوتش')
                    ->query(fn (Builder $query) => $query->where(fn ($w) => $w->whereNull('tire_sizes')->orWhere('tire_sizes', '[]'))),
                Filter::make('no_thread')->label('ناقص سن صواميل')->query(fn (Builder $query) => $query->whereNull('nut_thread')),
                Filter::make('no_pcd')->label('ناقص PCD أو سنتر')->query(fn (Builder $query) => $query->where(fn ($w) => $w->whereNull('bolt_pattern')->orWhereNull('center_bore'))),
                Filter::make('trims')->label('له أكتر من فئة')->query(fn (Builder $query) => $query->whereNotNull('trim')),
            ])
            ->recordActions([
                Action::make('source')->label('المصدر')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->visible(fn (Car $r) => filled($r->source_url))->url(fn (Car $r) => $r->source_url, true),
                EditAction::make(),
                DeleteAction::make()->visible(fn (Car $r) => $r->source !== 'ankusi'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCars::route('/'),
            'create' => CreateCar::route('/create'),
            'edit' => EditCar::route('/{record}/edit'),
        ];
    }
}
