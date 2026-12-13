<?php

namespace Modules\Catalog\Filament\Resources\CarSuggestions;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;
use Modules\Catalog\Filament\Resources\CarSuggestions\Pages\ManageCarSuggestions;
use Modules\Catalog\Models\CarSuggestion;
use Modules\Catalog\Support\TireMath;
use Modules\System\Support\Nav;

/**
 * 📋 جدول المقترحات (CARS-1): بيانات كل جيل من موديلات "تغطية مصر" مع مصدرها —
 * تراجعها وتعدّلها من خبرتك ← "طبّق" ← بتتكتب في عربيات الجيل (الفاضي بس، إلا لو اخترت تكتب فوق الموجود).
 */
class CarSuggestionResource extends Resource
{
    protected static ?string $model = CarSuggestion::class;

    public static function getNavigationLabel(): string
    {
        return 'جدول المقترحات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('fitment');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('list-checks');
    }

    public static function getNavigationSort(): ?int
    {
        return 24;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = rescue(fn () => CarSuggestion::query()->whereIn('status', ['new', 'edited'])->count(), 0, false);

        return $n ? (string) $n : null;
    }

    public static function getModelLabel(): string
    {
        return 'سطر مقترح';
    }

    public static function getPluralModelLabel(): string
    {
        return 'جدول المقترحات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('الموديل والجيل')->columns(4)->schema([
                TextInput::make('make')->label('الماركة')->required()->maxLength(80),
                TextInput::make('model')->label('كلمة الموديل')->required()->maxLength(120)->withHelp('fit.sug.model'),
                TextInput::make('gen')->label('الجيل / الشاسيه')->maxLength(60)->withHelp('fit.sug.gen'),
                TextInput::make('label_ar')->label('الاسم بالعربي')->maxLength(120),
                TextInput::make('year_from')->label('من سنة')->numeric()->required()->minValue(1960)->maxValue(2100)->withHelp('fit.sug.years'),
                TextInput::make('year_to')->label('لحد سنة')->numeric()->minValue(1960)->maxValue(2100)->gte('year_from')->placeholder('لحد دلوقتي'),
            ]),
            Section::make('الجنط والكاوتش')->columns(4)->schema([
                TextInput::make('bolt_pattern')->label('PCD')->placeholder('5x114.3')->maxLength(20)
                    ->rule('regex:/^\d{1,2}\s*[xX×]\s*\d{2,3}(\.\d)?$/')->withHelp('attr.pcd'),
                TextInput::make('center_bore')->label('السنتر (مم)')->numeric()->step(0.1)->minValue(40)->maxValue(130)->withHelp('attr.center_bore'),
                TextInput::make('nut_thread')->label('الصامولة')->placeholder('M12x1.5')->maxLength(20)
                    ->rule('regex:/^M1[0-6]\s*[xX×]\s*1\.\d{1,2}$/')->withHelp('attr.thread'),
                TextInput::make('offset_min')->label('ET من')->numeric()->minValue(-50)->maxValue(80)->withHelp('attr.offset'),
                TextInput::make('offset_max')->label('ET لحد')->numeric()->minValue(-50)->maxValue(80)->gte('offset_min'),
                TagsInput::make('tire_sizes')->label('المقاسات الأصلية')->placeholder('205/55R16 + Enter')->splitKeys([',', '،', ' '])
                    ->columnSpan(3)->withHelp('fit.car.tires')
                    ->rules([fn (): \Closure => function (string $attribute, $value, \Closure $fail) {
                        foreach ((array) $value as $s) {
                            if (! TireMath::parseSize((string) $s)) {
                                $fail("مقاس مش مفهوم: {$s} — اكتبه زي 205/55R16");
                            }
                        }
                    }]),
            ]),
            Section::make('المصدر')->columns(2)->schema([
                TextInput::make('source_url')->label('رابط المصدر')->url()->maxLength(300)->withHelp('fit.sug.source'),
                Toggle::make('needs_check')->label('⚠️ محتاج مراجعة')->inline(false)->withHelp('fit.sug.check'),
                Textarea::make('note')->label('ملاحظة')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(fn (\Illuminate\Database\Eloquent\Builder $query) => $query->orderBy('make')->orderBy('model')->orderBy('year_from'))
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(50)
            ->columns([
                TextColumn::make('label_ar')->label('الموديل')->weight('bold')->searchable(['label_ar', 'make', 'model', 'gen'])
                    ->state(fn (CarSuggestion $r) => ($r->needs_check ? '⚠️ ' : '') . ($r->label_ar ?: "{$r->make} {$r->model}"))
                    ->description(fn (CarSuggestion $r) => trim(($r->gen ?: '') . ' · ' . $r->years(), ' ·')),
                TextColumn::make('bolt_pattern')->label('الجنط')->placeholder('—')->wrap()
                    ->state(fn (CarSuggestion $r) => $r->bolt_pattern ? $r->bolt_pattern . ($r->center_bore ? ' · ' . $r->center_bore : '') : null)
                    ->description(fn (CarSuggestion $r) => trim(($r->nut_thread ?: '') . ($r->offset_min !== null ? ' · ET ' . $r->offset_min . ($r->offset_max && $r->offset_max !== $r->offset_min ? '–' . $r->offset_max : '') : ''), ' ·') ?: null),
                TextColumn::make('tire_sizes')->label('المقاسات')->badge()->placeholder('— فاضي')->wrap()->listWithLineBreaks()->limitList(3)->expandableLimitedList(),
                TextColumn::make('cars')->label('عربيات')->state(fn (CarSuggestion $r) => $r->carsQuery()->count())
                    ->color(fn ($state) => $state ? null : 'danger'),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->formatStateUsing(fn ($state, CarSuggestion $r) => CarSuggestion::STATUS[$state] . ($state === 'applied' ? " ({$r->applied_cars})" : ''))
                    ->color(fn ($state) => ['new' => 'warning', 'edited' => 'info', 'applied' => 'success', 'skipped' => 'gray'][$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->label('الحالة')->options(CarSuggestion::STATUS),
                SelectFilter::make('make')->label('الماركة')->options(fn () => CarSuggestion::query()->orderBy('make')->distinct()->pluck('make', 'make')->all()),
                TernaryFilter::make('needs_check')->label('⚠️ محتاج مراجعة'),
            ])
            ->recordActions([
                Action::make('apply')->label('طبّق')->icon('heroicon-o-check')->color('success')
                    ->visible(fn (CarSuggestion $r) => $r->status !== 'skipped' && (bool) $r->carValues() && $r->carsQuery()->exists())
                    ->modalHeading(fn (CarSuggestion $r) => 'طبّق: ' . $r->label())
                    ->modalDescription(fn (CarSuggestion $r) => self::preview($r))
                    ->schema([
                        Toggle::make('over_sizes')->label('اكتب المقاسات فوق الموجود')->default(false)->withHelp('fit.sug.overwrite'),
                        Toggle::make('over_wheel')->label('اكتب PCD/السنتر/الصامولة/ET فوق الموجود (بيانات ANKUSI)')->default(false)
                            ->helperText('سيبها مقفولة: الفاضي بس هو اللي بيتملا.')->withHelp('fit.sug.overwrite'),
                    ])
                    ->action(function (CarSuggestion $r, array $data) {
                        $n = $r->applyToCars((bool) $data['over_sizes'], (bool) $data['over_wheel']);
                        Notification::make()->success()->title("اتطبّق على {$n} عربية ✓")->body($r->label())->send();
                    }),
                Action::make('create_car')->label('أنشئ')->tooltip('أنشئ عربية من السطر')->icon('heroicon-o-plus')->color('warning')
                    ->visible(fn (CarSuggestion $r) => $r->status !== 'skipped' && (bool) $r->carValues() && ! $r->carsQuery()->exists())
                    ->requiresConfirmation()
                    ->modalHeading(fn (CarSuggestion $r) => 'موديل مش موجود: ' . $r->label())
                    ->modalDescription('هتتعمل عربية يدوي (مقفولة 🔒) بالقيم اللي في السطر — راجعها الأول.')
                    ->action(function (CarSuggestion $r) {
                        $car = $r->createCar();
                        Notification::make()->success()->title('اتعملت العربية ✓')->body($car->label())->send();
                    }),
                ActionGroup::make([
                    EditAction::make()->label('عدّل')
                        ->after(fn (CarSuggestion $record) => $record->wasChanged() ? $record->forceFill(['status' => 'edited'])->save() : null),
                    Action::make('source')->label('افتح المصدر')->icon('heroicon-o-arrow-top-right-on-square')
                        ->visible(fn (CarSuggestion $r) => (bool) $r->source_url)->url(fn (CarSuggestion $r) => $r->source_url, true),
                    Action::make('skip')->label(fn (CarSuggestion $r) => $r->status === 'skipped' ? 'رجّعه' : 'تخطّى')->icon('heroicon-o-forward')
                        ->action(fn (CarSuggestion $r) => $r->forceFill(['status' => $r->status === 'skipped' ? 'new' : 'skipped'])->save()),
                ])->tooltip('المزيد')->color('gray'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('apply_many')->label('طبّق المختار (الفاضي بس)')->icon('heroicon-o-check')->color('success')
                        ->requiresConfirmation()
                        ->modalDescription('بيملا الفاضي بس في عربيات كل سطر — مش بيكتب فوق حاجة. السطور المتخطّاة بتتساب.')
                        ->action(function (Collection $records) {
                            $n = 0;
                            $rows = 0;
                            foreach ($records as $r) {
                                if ($r->status === 'skipped' || ! $r->carValues()) {
                                    continue;
                                }
                                $n += $r->applyToCars();
                                $rows++;
                            }
                            Notification::make()->success()->title("اتطبّق {$rows} سطر على {$n} عربية ✓")->send();
                        }),
                ]),
            ]);
    }

    /** العربيات اللي هتتأثر (قبل التطبيق) */
    public static function preview(CarSuggestion $r): HtmlString
    {
        $cars = $r->carsQuery()->with('make')->orderBy('model')->orderBy('year_from')->limit(25)->get();
        $total = $r->carsQuery()->count();
        $list = $cars->map(fn ($c) => '• ' . e($c->label()) . ($c->tire_sizes ? ' <span dir="ltr" style="opacity:.7">[' . e(implode(', ', (array) $c->tire_sizes)) . ']</span>' : ''))->implode('<br>');

        return new HtmlString("<b>{$total} عربية</b> سنة بدايتها جوه {$r->years()}:<br>{$list}" . ($total > 25 ? '<br>…' : '')
            . ($r->note ? '<br><br>📝 ' . e($r->note) : ''));
    }

    public static function getPages(): array
    {
        return ['index' => ManageCarSuggestions::route('/')];
    }
}
