<?php

namespace Modules\Content\Filament\Resources\NotFoundLogs;

use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Modules\Content\Filament\Resources\NotFoundLogs\Pages\ListNotFoundLogs;
use Modules\Content\Models\NotFoundLog;
use Modules\Content\Models\Redirect;
use Modules\System\Support\Nav;

/** SEO-1: الروابط اللي مش موجودة (404) — الأكتر طلبًا فوق، وتحويل بضغطة */
class NotFoundLogResource extends Resource
{
    protected static ?string $model = NotFoundLog::class;

    public const STATUSES = ['new' => 'جديد', 'redirected' => 'اتحوّل', 'ignored' => 'متجاهل'];

    public static function getNavigationLabel(): string
    {
        return 'روابط مش موجودة (404)';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('seo');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('link-break');
    }

    public static function getNavigationSort(): ?int
    {
        return 20;
    }

    public static function getModelLabel(): string
    {
        return 'رابط';
    }

    public static function getPluralModelLabel(): string
    {
        return 'روابط مش موجودة (404)';
    }

    public static function getNavigationBadge(): ?string
    {
        return ($n = rescue(fn () => NotFoundLog::query()->where('status', 'new')->count(), 0, false)) ? (string) $n : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('path')->label('الرابط')->searchable()->copyable()->wrap()->extraAttributes(['dir' => 'ltr'])
                    ->url(fn (NotFoundLog $r) => url($r->path), true),
                TextColumn::make('hits')->label('اتطلب')->sortable()->badge()->color(fn ($state) => $state >= 20 ? 'danger' : ($state >= 5 ? 'warning' : 'gray')),
                TextColumn::make('referer')->label('جاي من')->placeholder('—')->limit(40)->tooltip(fn ($state) => $state)->toggleable(),
                TextColumn::make('last_seen_at')->label('آخر مرة')->since()->sortable(),
                TextColumn::make('status')->label('الحالة')->badge()->formatStateUsing(fn ($state) => self::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['new' => 'warning', 'redirected' => 'success'][$state] ?? 'gray'),
            ])
            ->defaultSort('hits', 'desc')
            ->filters([SelectFilter::make('status')->label('الحالة')->options(self::STATUSES)->default('new')])
            ->recordActions([
                Action::make('redirect')->label('تحويل')->icon('heroicon-o-arrows-right-left')->color('primary')
                    ->visible(fn (NotFoundLog $r) => $r->status !== 'redirected')
                    ->schema([
                        TextInput::make('to_url')->label('يروح على')->required()->maxLength(500)->placeholder('/rims أو https://…')->withHelp('seo.404'),
                        Select::make('status_code')->label('النوع')->withHelp('seo.redirect_type')->options([301 => '301 دايم (الأحسن لجوجل)', 302 => '302 مؤقت'])->default(301)->required()->native(false),
                    ])
                    ->action(function (NotFoundLog $r, array $data) {
                        Redirect::updateOrCreate(['from_path' => Redirect::normalizePath($r->path)], ['to_url' => trim($data['to_url']), 'status_code' => (int) $data['status_code'], 'is_active' => true]);
                        $r->update(['status' => 'redirected']);
                        Notification::make()->success()->title('اتعمل التحويل ✓')->body($r->path . ' ← ' . $data['to_url'])->send();
                    }),
                Action::make('ignore')->label('تجاهل')->icon('heroicon-o-eye-slash')->color('gray')
                    ->visible(fn (NotFoundLog $r) => $r->status === 'new')->action(fn (NotFoundLog $r) => $r->update(['status' => 'ignored'])),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkAction::make('ignoreMany')->label('تجاهل')->icon('heroicon-o-eye-slash')->color('gray')
                    ->action(fn (Collection $records) => NotFoundLog::query()->whereKey($records->modelKeys())->update(['status' => 'ignored'])),
                DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListNotFoundLogs::route('/')];
    }
}
