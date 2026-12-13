<?php

namespace Modules\Services\Support;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Modules\Content\Support\Blocks;

/**
 * 🧱 بلوكات إضافية (S-3): أرقام (بعدّاد تلقائي) · الفريق · طرق الدفع · الخريطة والمواعيد
 * بتتسجل من ServicesServiceProvider بـ Blocks::extend — وعرضها في resources/views/site/blocks/{type}.blade.php
 */
final class ExtraBlocks
{
    /** مصادر الأرقام التلقائية */
    public const SOURCES = [
        'manual' => 'رقم بإيدي',
        'years' => 'سنين من سنة البداية',
        'items' => 'أصناف معروضة',
        'sold' => 'أصناف اتباعت',
        'services' => 'عدد الخدمات',
        'team' => 'عدد الفريق',
        'jobs' => 'شغل ركّبناه',
    ];

    public static function register(): void
    {
        if (! class_exists(Blocks::class) || ! method_exists(Blocks::class, 'extend')) {
            return;
        }

        Blocks::extend('stats', 'أرقام', fn () => Block::make('stats')->label('أرقام')->icon('heroicon-o-chart-bar')->schema([
            TextInput::make('title')->label('عنوان (اختياري)')->maxLength(120),
            Repeater::make('items')->withHelp('content.blocks.extra')->label('الأرقام')->minItems(1)->maxItems(6)->defaultItems(3)->reorderable()->columns(4)->schema([
                Select::make('source')->label('المصدر')->options(self::SOURCES)->default('manual')->native(false)->live(),
                TextInput::make('value')->label(fn (Get $get) => $get('source') === 'years' ? 'سنة البداية' : 'الرقم')->numeric()
                    ->visible(fn (Get $get) => in_array($get('source'), ['manual', 'years', null], true)),
                TextInput::make('suffix')->label('بعد الرقم')->maxLength(10)->placeholder('+'),
                TextInput::make('label')->label('الوصف')->required()->maxLength(60)->placeholder('سنة خبرة'),
            ]),
        ]));

        Blocks::extend('team', 'فريق العمل', fn () => Block::make('team')->label('فريق العمل')->icon('heroicon-o-user-group')->schema([
            Grid::make(2)->schema([
                TextInput::make('title')->label('العنوان')->maxLength(120)->placeholder('فريقنا'),
                TextInput::make('limit')->withHelp('content.blocks.team')->label('العدد (فاضي = الكل)')->numeric()->minValue(1)->maxValue(24),
            ]),
        ]));

        Blocks::extend('payments', 'طرق الدفع', fn () => Block::make('payments')->label('طرق الدفع والتقسيط')->icon('heroicon-o-credit-card')->schema([
            TextInput::make('title')->withHelp('content.blocks.payments')->label('العنوان')->maxLength(120)->placeholder('ادفع وقسّط بسهولة')
                ->helperText('الطرق نفسها من بوكس "طرق الدفع" في الرئيسية (مكان واحد تعدّل فيه)'),
        ]));

        Blocks::extend('map', 'الخريطة والمواعيد', fn () => Block::make('map')->label('الخريطة والمواعيد')->icon('heroicon-o-map-pin')->schema([
            TextInput::make('title')->withHelp('content.blocks.map')->label('العنوان')->maxLength(120)->placeholder('زورنا'),
            Grid::make(2)->schema([
                Toggle::make('hours')->label('المواعيد')->default(true),
                Toggle::make('map')->label('الخريطة')->default(true),
            ]),
        ]));
    }

    /** قيمة رقم تلقائي (بتتحسب مرة كل 10 دقايق) */
    public static function value(array $i): ?int
    {
        $src = $i['source'] ?? 'manual';
        $v = $i['value'] ?? null;

        return match ($src) {
            'manual' => is_numeric($v) ? (int) $v : null,
            'years' => is_numeric($v) && $v > 1900 ? max(1, (int) now()->year - (int) $v) : null,
            default => (int) rescue(fn () => cache()->remember('blk.stat.' . $src, 600, fn () => self::count($src)), 0, false) ?: null,
        };
    }

    private static function count(string $src): int
    {
        $item = 'Modules\\Catalog\\Models\\Item';

        return match ($src) {
            'items' => class_exists($item) ? $item::query()->whereIn('status', ['available', 'reserved'])->count() : 0,
            'sold' => class_exists($item) ? $item::query()->where('status', 'sold')->count() : 0,
            'services' => \Modules\Services\Models\Service::query()->visible()->count(),
            'team' => \Modules\Services\Models\TeamMember::query()->where('is_visible', true)->count(),
            'jobs' => \Modules\Services\Models\InstalledJob::query()->where('is_visible', true)->where('consent', true)->count(),
            default => 0,
        };
    }
}
