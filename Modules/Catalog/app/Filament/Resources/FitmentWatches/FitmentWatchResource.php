<?php

namespace Modules\Catalog\Filament\Resources\FitmentWatches;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Catalog\Filament\Resources\Cars\CarResource;
use Modules\Catalog\Filament\Resources\FitmentWatches\Pages\ManageFitmentWatches;
use Modules\Catalog\Models\FitmentWatch;
use Modules\Catalog\Support\Fitment\Coverage;
use Modules\System\Support\Nav;

/** 📊 تقرير تغطية عربيات مصر (STEP 24 — 02 §28): شاشة ثابتة بتتحدّث مع كل تحديث للبيانات */
class FitmentWatchResource extends Resource
{
    protected static ?string $model = FitmentWatch::class;

    public static function getNavigationLabel(): string
    {
        return 'تغطية عربيات مصر';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('fitment');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('chart-bar');
    }

    public static function getNavigationSort(): ?int
    {
        return 3;
    }

    public static function getModelLabel(): string
    {
        return 'موديل متابَع';
    }

    public static function getPluralModelLabel(): string
    {
        return 'تغطية عربيات مصر';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('make')->label('الماركة (زي ما هي في بيانات العربيات)')->required()->maxLength(80)->placeholder('Toyota')
                ->datalist(fn () => \Modules\Catalog\Models\CarMake::query()->orderBy('name')->pluck('name')->all()),
            TextInput::make('model')->label('كلمة الموديل')->required()->maxLength(120)->placeholder('Corolla')
                ->helperText('بيدوّر عليها جوه اسم الموديل — "Corolla" بتلاقي "Corolla E210" و"Corolla Cross"'),
            TextInput::make('label_ar')->label('الاسم بالعربي')->maxLength(120),
            TextInput::make('sort_order')->label('الترتيب')->numeric()->default(0),
            TextInput::make('year_from')->label('من سنة')->numeric()->required()->minValue(1960)->maxValue(2100),
            TextInput::make('year_to')->label('لحد سنة')->numeric()->minValue(1960)->maxValue(2100)->placeholder('لحد دلوقتي'),
            Toggle::make('is_active')->label('بنتابعه')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated([25, 50, 100])
            ->columns([
                TextColumn::make('label_ar')->label('الموديل')->searchable(['label_ar', 'make', 'model'])->weight('bold')
                    ->state(fn (FitmentWatch $r) => $r->label_ar ?: "{$r->make} {$r->model}")
                    ->description(fn (FitmentWatch $r) => "{$r->make} · \"{$r->model}\""),
                TextColumn::make('year_from')->label('السنين')->state(fn (FitmentWatch $r) => $r->year_from . '–' . ($r->year_to ?? 'الآن')),
                TextColumn::make('status')->label('التغطية')->badge()
                    ->state(fn (FitmentWatch $r) => Coverage::STATUS[Coverage::forWatch($r)['status']])
                    ->color(fn (FitmentWatch $r) => ['full' => 'success', 'partial' => 'warning', 'missing' => 'danger'][Coverage::forWatch($r)['status']]),
                TextColumn::make('cars')->label('سطور')->state(fn (FitmentWatch $r) => Coverage::forWatch($r)['cars']),
                TextColumn::make('missing')->label('الناقص')->placeholder('—')
                    ->state(fn (FitmentWatch $r) => Coverage::missingLabel(Coverage::forWatch($r)['missing']) ?: null),
            ])
            ->recordActions([
                Action::make('cars')->label('العربيات')->icon('heroicon-o-list-bullet')->color('gray')
                    ->modalHeading(fn (FitmentWatch $r) => $r->label())
                    ->modalSubmitAction(false)->modalCancelActionLabel('قفل')
                    ->modalContent(fn (FitmentWatch $r) => view('catalog::filament.coverage-cars', [
                        'cars' => $r->carsQuery()->with('make')->orderBy('model')->orderBy('year_from')->limit(60)->get(),
                        'editUrl' => fn ($car) => CarResource::getUrl('edit', ['record' => $car]),
                        'createUrl' => CarResource::getUrl('create'),
                    ])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageFitmentWatches::route('/')];
    }
}
