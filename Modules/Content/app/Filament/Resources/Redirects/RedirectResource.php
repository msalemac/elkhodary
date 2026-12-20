<?php

namespace Modules\Content\Filament\Resources\Redirects;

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
use Modules\Content\Filament\Resources\Redirects\Pages\ManageRedirects;
use Modules\Content\Models\Redirect;
use Modules\System\Support\Nav;

/**
 * التحويلات: رابط قديم (مش موجود في الموقع) ← رابط جديد.
 * بتشتغل بس لو الرابط القديم مالوش صفحة فعلًا (أي صفحة حقيقية بتكسب).
 */
class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    public static function getNavigationLabel(): string
    {
        return 'التحويلات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('seo');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('arrows-left-right');
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }

    public static function getModelLabel(): string
    {
        return 'تحويل';
    }

    public static function getPluralModelLabel(): string
    {
        return 'التحويلات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('from_path')->label('من (الرابط القديم)')->required()->maxLength(500)
                ->placeholder('/old-page')
                ->helperText('من غير الدومين — ولو لزقت الرابط كامل بناخد الجزء اللي بعد الدومين لوحده')
                ->dehydrateStateUsing(fn (?string $state) => Redirect::normalizePath($state))
                ->rule(fn (?Redirect $record) => function (string $attribute, $value, \Closure $fail) use ($record) {
                    $path = Redirect::normalizePath($value);
                    if ($path === '/') {
                        $fail('ما ينفعش نحوّل الرئيسية.');
                    }
                    if (Redirect::where('from_path', $path)->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))->exists()) {
                        $fail('فيه تحويل متسجّل بالفعل من الرابط ده.');
                    }
                }),
            TextInput::make('to_url')->label('إلى (الرابط الجديد)')->required()->maxLength(500)
                ->placeholder('/new-page أو https://…')
                ->rule(fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                    if (! preg_match('~^(/|https?://)~i', (string) $value)) {
                        $fail('لازم يبدأ بـ / أو https://');
                    } elseif (Redirect::normalizePath($value) === Redirect::normalizePath($get('from_path'))
                        && ! preg_match('~^https?://~i', (string) $value)) {
                        $fail('الرابط الجديد هو نفس القديم.');
                    }
                }),
            Select::make('status_code')->label('النوع')->withHelp('seo.redirect_type')->native(false)->required()->default(301)
                ->options([301 => '301 — دايم (الأفضل للسيو)', 302 => '302 — مؤقت']),
            Toggle::make('is_active')->label('شغال')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('from_path')->label('من')->searchable()->copyable(),
                TextColumn::make('to_url')->label('إلى')->searchable()->limit(50),
                TextColumn::make('status_code')->label('النوع')->badge(),
                IconColumn::make('is_active')->label('شغال')->boolean(),
                TextColumn::make('hits')->label('مرات الاستخدام')->numeric()->sortable(),
                TextColumn::make('last_hit_at')->label('آخر مرة')->since()->placeholder('—')->sortable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRedirects::route('/'),
        ];
    }
}
