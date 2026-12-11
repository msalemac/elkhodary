<?php

namespace Modules\System\Filament\Resources\Texts;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\System\Filament\Resources\Texts\Pages\EditText;
use Modules\System\Filament\Resources\Texts\Pages\ListTexts;
use Modules\System\Models\Text;
use Modules\System\Support\Texts;
use Modules\System\Support\Nav;

/**
 * النصوص: أي نص في الموقع أو الإيميلات (t()) يتعدّل من هنا ويظهر فورًا.
 * المفاتيح بتيجي من الكود (php artisan texts:sync) — مفيش إضافة ولا حذف من اللوحة.
 */
class TextResource extends Resource
{
    protected static ?string $model = Text::class;

    protected static ?string $recordTitleAttribute = 'key';

    public static function getNavigationLabel(): string
    {
        return 'النصوص';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('appearance');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('text-aa');
    }

    public static function getNavigationSort(): ?int
    {
        return 3;
    }

    public static function getModelLabel(): string
    {
        return 'نص';
    }

    public static function getPluralModelLabel(): string
    {
        return 'النصوص';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->schema([
                    TextInput::make('key')->label('المفتاح')->disabled()->dehydrated(false),
                    Textarea::make('default')->label('النص الافتراضي (من الكود)')->disabled()->dehydrated(false)
                        ->rows(2)->autosize(),
                    Textarea::make('value')->label('النص اللي يظهر')
                        ->rows(3)->autosize()->maxLength(5000)
                        ->placeholder(fn (?Text $record) => $record?->default)
                        ->helperText('سيبه فاضي = الافتراضي · لو النص فيه :name أو أي :كلمة سيبها زي ما هي (بتتبدل تلقائي)'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('group')->label('المجموعة')->badge()
                    ->formatStateUsing(fn (string $state) => Texts::groups()[$state] ?? $state)->sortable(),
                TextColumn::make('key')->label('المفتاح')->searchable()->sortable()
                    ->fontFamily('mono')->size('xs')->copyable(),
                TextColumn::make('effective')->label('النص')
                    ->state(fn (Text $record) => $record->effective())
                    ->limit(80)->wrap()
                    ->searchable(query: fn (Builder $query, string $search) => $query
                        ->where(fn (Builder $query) => $query->where('value', 'like', "%{$search}%")->orWhere('default', 'like', "%{$search}%"))),
                IconColumn::make('modified')->label('معدّل')
                    ->state(fn (Text $record) => filled($record->value))->boolean()
                    ->trueIcon('heroicon-o-pencil-square')->falseIcon('heroicon-o-minus')
                    ->trueColor('warning')->falseColor('gray'),
                IconColumn::make('in_code')->label('مستخدم')->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('group')->label('المجموعة')
                    ->options(fn () => Text::query()->distinct()->orderBy('group')->pluck('group', 'group')
                        ->map(fn ($g) => Texts::groups()[$g] ?? $g)->all()),
                TernaryFilter::make('modified')->label('معدّل')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('value')->where('value', '!=', ''),
                        false: fn (Builder $query) => $query->where(fn ($w) => $w->whereNull('value')->orWhere('value', '')),
                    ),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('reset')->label('رجوع للافتراضي')->icon('heroicon-o-arrow-uturn-right')->color('gray')
                    ->visible(fn (Text $record) => filled($record->value) && static::canEdit($record))
                    ->requiresConfirmation()
                    ->action(function (Text $record): void {
                        $old = $record->value;
                        $record->update(['value' => null]);
                        activity('texts')->performedOn($record)->causedBy(auth()->user())
                            ->withProperties(['changes' => ['value' => ['old' => $old, 'new' => null]]])
                            ->log('رجوع نص للافتراضي: ' . $record->key);
                        Notification::make()->success()->title('رجع للافتراضي')->send();
                    }),
            ])
            ->defaultSort('key')
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTexts::route('/'),
            'edit' => EditText::route('/{record}/edit'),
        ];
    }
}
