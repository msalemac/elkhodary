<?php

namespace Modules\System\Filament\Resources\ActivityLogs;

use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\System\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use Spatie\Activitylog\Models\Activity;
use Modules\System\Support\Nav;

/**
 * سجل العمليات — للقراءة بس (مفيش إضافة ولا تعديل ولا حذف من اللوحة).
 * الصلاحية: ViewAny:Activity (المطوّر بيعدّي تلقائيًا).
 */
class ActivityLogResource extends Resource
{
    protected static ?string $model = Activity::class;

    /** أنواع السجل — أي نوع جديد يتضاف هنا بالاسم العربي */
    public static function logNames(): array
    {
        return [
            'settings' => 'إعدادات',
            'users' => 'المستخدمين',
            'mail' => 'البريد',
            'texts' => 'النصوص',
            'pages' => 'الصفحات',
            'menus' => 'القوائم',
            'redirects' => 'التحويلات',
            'catalog' => 'الكتالوج',
            'help' => 'الشروحات',
            'default' => 'عام',
        ];
    }

    public static function getNavigationLabel(): string
    {
        return 'سجل العمليات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('system');
    }

    public static function getNavigationSort(): ?int
    {
        return 4;
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('clock-counter-clockwise');
    }

    public static function getModelLabel(): string
    {
        return 'عملية';
    }

    public static function getPluralModelLabel(): string
    {
        return 'سجل العمليات';
    }

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->can('ViewAny:Activity');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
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

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('الوقت')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
                TextColumn::make('log_name')
                    ->label('النوع')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => static::logNames()[$state] ?? (string) $state),
                TextColumn::make('description')
                    ->label('العملية')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('causer.name')
                    ->label('بواسطة')
                    ->placeholder('النظام'),
                TextColumn::make('changes_list')
                    ->label('اللي اتغيّر')
                    ->state(function (Activity $record): string {
                        $changes = $record->properties['changes'] ?? [];

                        return $changes ? implode('، ', array_keys((array) $changes)) : '—';
                    })
                    ->tooltip(function (Activity $record): ?string {
                        $changes = $record->properties['changes'] ?? null;
                        if (! $changes) {
                            return null;
                        }
                        $json = json_encode($changes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                        return mb_strlen($json) > 600 ? mb_substr($json, 0, 600) . '…' : $json;
                    })
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('log_name')
                    ->label('النوع')
                    ->options(static::logNames()),
            ])
            ->defaultSort('id', 'desc')
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivityLogs::route('/'),
        ];
    }
}
