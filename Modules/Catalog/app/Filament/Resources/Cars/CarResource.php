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
                Select::make('lug_type')->label('نوع التثبيت')->options(Car::LUG_TYPES)->native(false)->live()->withHelp('fit.car.lug_type'),
                TextInput::make('nut_thread')->label(fn ($get) => $get('lug_type') === 'bolt' ? 'سن المسمار' : 'سن الصواميل')->placeholder('M12x1.5')->maxLength(20)->withHelp('attr.thread'),
                Select::make('nut_seat')->label('شكل القاعدة')->options(Car::SEATS)->native(false)->withHelp('fit.car.seat'),
                TextInput::make('bolt_length')->label('طول المسمار (مم)')->numeric()->minValue(10)->maxValue(120)->step(0.5)
                    ->visible(fn ($get) => $get('lug_type') === 'bolt')->withHelp('fit.car.bolt_length'),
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
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->columns([
                // FIX-59: أعمدة مدمجة بدل السكرول بالعرض
                TextColumn::make('model')->label('العربية')->weight('bold')->wrap()
                    ->searchable(['model', 'model_ar'])->sortable()
                    ->state(fn (Car $r) => trim(($r->make?->label() ?? '') . ' ' . ($r->model_ar ?: $r->model)))
                    ->description(fn (Car $r) => $r->years() . ($r->trim ? ' · ' . $r->trim : '') . ($r->has_tpms ? ' · 📡 TPMS' : '')),
                TextColumn::make('bolt_pattern')->label('الجنط')->placeholder('—')->searchable()
                    ->state(fn (Car $r) => $r->bolt_pattern ? $r->bolt_pattern . ($r->center_bore ? ' · ' . rtrim(rtrim(number_format((float) $r->center_bore, 1, '.', ''), '0'), '.') : '') : null)
                    ->description(fn (Car $r) => $r->oeLabel()),
                // CLOSE-5: تكميل سريع من الجدول (أي تعديل بيقفل السطر 🔒 ضد تحديث ANKUSI)
                \Filament\Tables\Columns\TextInputColumn::make('tire_sizes')->label('الكاوتش الأصلي')->placeholder('اكتب المقاس…')
                    ->state(fn (Car $r) => implode(', ', (array) $r->tire_sizes))
                    ->rules(['nullable', 'regex:/^\s*(\d{3}\/\d{2}R\d{2}\s*(,\s*\d{3}\/\d{2}R\d{2}\s*)*)?$/i'])
                    ->updateStateUsing(function (Car $record, $state) {
                        $sizes = array_values(array_unique(array_filter(array_map(fn ($x) => strtoupper(str_replace(' ', '', $x)), preg_split('/[,،]+/u', (string) $state)))));
                        $record->update(['tire_sizes' => $sizes ?: null, 'is_locked' => true]);

                        return implode(', ', $sizes);
                    })
                    ->extraAttributes(['style' => 'min-width:11rem']),
                \Filament\Tables\Columns\TextInputColumn::make('nut_thread')->label('السن')->placeholder('M12x1.5')
                    ->rules(['nullable', 'max:20'])
                    ->updateStateUsing(function (Car $record, $state) {
                        $record->update(['nut_thread' => filled($state) ? trim($state) : null, 'is_locked' => true]);

                        return $state;
                    })
                    ->extraAttributes(['style' => 'width:6.5rem;max-width:6.5rem']),
                TextColumn::make('source')->label('المصدر')->badge()
                    ->formatStateUsing(fn ($state, Car $record) => ($record->is_locked ? '🔒 ' : '') . (Car::SOURCES[$state] ?? $state))
                    ->color(fn ($state) => ['ankusi' => 'info', 'manual' => 'success', 'visit' => 'warning'][$state] ?? 'gray'),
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
                // CLOSE-5: الأولوية = الموديلات اللي في "تغطية عربيات مصر"
                SelectFilter::make('watch')->label('موديل من تغطية مصر')->searchable()
                    ->options(fn () => \Modules\Catalog\Models\FitmentWatch::query()->where('is_active', true)->orderBy('sort_order')->get()->mapWithKeys(fn ($w) => [$w->id => $w->label()])->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null) && ($w = \Modules\Catalog\Models\FitmentWatch::find($data['value']))
                        ? $query->whereIn('cars.id', $w->carsQuery()->select('cars.id'))
                        : $query),
                Filter::make('priority')->label('كل موديلات تغطية مصر')
                    ->query(fn (Builder $query) => $query->whereIn('cars.id', \Illuminate\Support\Facades\Cache::remember('fitment:watch-car-ids', 600,
                        fn () => \Modules\Catalog\Models\FitmentWatch::query()->where('is_active', true)->get()->flatMap(fn ($w) => $w->carsQuery()->pluck('cars.id'))->unique()->values()->all()))),
                Filter::make('trims')->label('له أكتر من فئة')->query(fn (Builder $query) => $query->whereNotNull('trim')),
            ])
            ->recordActions([
                \Filament\Actions\ActionGroup::make([
                    Action::make('tpms')->label(fn (Car $r) => $r->has_tpms ? 'شيل TPMS' : 'فيها TPMS 📡')->icon('heroicon-o-signal')
                        ->action(function (Car $r) {
                            $r->update(['has_tpms' => ! $r->has_tpms, 'is_locked' => true]);
                        }),
                    Action::make('source')->label('المصدر')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                        ->visible(fn (Car $r) => filled($r->source_url))->url(fn (Car $r) => $r->source_url, true),
                    Action::make('copyFrom')->label('انسخ من…')->icon('heroicon-o-document-duplicate')->color('gray')
                        ->modalHeading(fn (Car $r) => 'كمّل ' . $r->label() . ' من عربية تانية')
                        ->modalDescription('بيكمّل الخانات الفاضية بس (الكاوتش الأصلي · السن · شكل الصامولة · TPMS · PCD · السنتر) من فئة أو سنة تانية لنفس الموديل — والسطر بيتقفل 🔒.')
                        ->schema([
                            Select::make('from')->label('من')->required()->native(false)->searchable()
                                ->options(fn (Car $record) => Car::query()->where('car_make_id', $record->car_make_id)->where('id', '!=', $record->id)
                                    ->where('model', $record->model)->orderByDesc('year_from')->get()
                                    ->mapWithKeys(fn (Car $c) => [$c->id => $c->years() . ($c->trim ? ' · ' . $c->trim : '') . ' — ' . (implode(', ', (array) $c->tire_sizes) ?: 'كاوتش ناقص') . ($c->nut_thread ? ' · ' . $c->nut_thread : '')])->all()),
                            Toggle::make('overwrite')->label('اكتب فوق الموجود كمان')->default(false),
                        ])
                        ->action(function (Car $record, array $data) {
                            $from = Car::find($data['from']);
                            if (! $from) {
                                return;
                            }
                            $n = self::copyFields($from, $record, (bool) ($data['overwrite'] ?? false));
                            \Filament\Notifications\Notification::make()->success()->title("اتكمّل {$n} خانة ✓")->send();
                        }),
                    EditAction::make(),
                    DeleteAction::make()->visible(fn (Car $r) => $r->source !== 'ankusi'),
                ])->tooltip('المزيد')->color('gray'),
            ])
            ->toolbarActions([
                \Filament\Actions\BulkAction::make('copyToSelected')->label('كمّل المختار من عربية')->icon('heroicon-o-document-duplicate')
                    ->schema([
                        Select::make('from')->label('من العربية')->required()->native(false)->searchable()
                            ->getSearchResultsUsing(fn (string $search) => Car::query()->with('make')->where(fn ($w) => $w->where('model', 'like', "%{$search}%")->orWhere('model_ar', 'like', "%{$search}%"))
                                ->limit(30)->get()->mapWithKeys(fn (Car $c) => [$c->id => $c->label() . ' — ' . (implode(', ', (array) $c->tire_sizes) ?: 'كاوتش ناقص')])->all())
                            ->getOptionLabelUsing(fn ($value) => Car::find($value)?->label()),
                    ])
                    ->action(function (\Illuminate\Support\Collection $records, array $data) {
                        $from = Car::find($data['from']);
                        $n = $from ? $records->sum(fn (Car $r) => $r->id === $from->id ? 0 : self::copyFields($from, $r, false)) : 0;
                        \Filament\Notifications\Notification::make()->success()->title("اتكمّل {$n} خانة في " . $records->count() . ' عربية ✓')->send();
                    }),
            ]);
    }

    /** تكميل الخانات من عربية لعربية (CLOSE-5) ← عدد الخانات اللي اتكتبت */
    public static function copyFields(Car $from, Car $to, bool $overwrite): int
    {
        $n = 0;
        foreach (['tire_sizes', 'nut_thread', 'nut_seat', 'lug_type', 'bolt_length', 'has_tpms', 'bolt_pattern', 'center_bore', 'lug_count'] as $f) {
            $src = $from->{$f};
            $empty = $to->{$f} === null || $to->{$f} === [] || $to->{$f} === '' || ($f === 'has_tpms' && ! $to->{$f});
            if ($src !== null && $src !== [] && $src !== '' && ($overwrite || $empty) && $to->{$f} !== $src) {
                $to->{$f} = $src;
                $n++;
            }
        }
        if ($n) {
            $to->is_locked = true;
            $to->save();
        }

        return $n;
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
