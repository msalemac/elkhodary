<?php

namespace Modules\Stock\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Modules\Stock\Settings\FinanceSettings;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Support\Nav;

/** 💰 الإعدادات ← المالية (P-1 — 01 §18.2 و§18.4 · 02 §24) — سري */
class ManageFinance extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = FinanceSettings::class;

    public const COST_METHODS = ['avg' => 'المتوسط المرجّح', 'fifo' => 'الأقدم يطلع الأول (FIFO)', 'last' => 'آخر سعر شراء'];

    public static function getNavigationLabel(): string
    {
        return 'المالية';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('settings');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('calculator');
    }

    public static function getNavigationSort(): ?int
    {
        return 7;
    }

    public function getTitle(): string
    {
        return 'المالية (التكلفة والضريبة والمخزون)';
    }

    public function getSubheading(): ?string
    {
        return 'سري: ولا حاجة من هنا بتظهر في الموقع. التغيير بيتسجّل في سجل العمليات.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('التكلفة')->columns(2)->schema([
                Select::make('cost_method')->label('طريقة حساب التكلفة في التقارير')->options(self::COST_METHODS)->required()->native(false)
                    ->withHelp('stock.cost_method'),
                TextInput::make('cost_alert_pct')->label('نبّهني لو التكلفة وصلت')->numeric()->minValue(50)->maxValue(100)->suffix('% من سعر البيع')->required()
                    ->withHelp('stock.cost_alert'),
            ]),
            Section::make('ضريبة القيمة المضافة')->columns(3)->schema([
                Toggle::make('vat_enabled')->label('الضريبة شغالة في النظام')->inline(false)->live()->withHelp('stock.vat'),
                TextInput::make('vat_rate')->withHelp('stock.vat_rate')->label('النسبة')->numeric()->minValue(0)->maxValue(50)->step(0.5)->suffix('%')->required()
                    ->visible(fn (Get $get) => $get('vat_enabled')),
                Toggle::make('vat_in_cost')->label('الضريبة بتدخل في تكلفة الفردة')->inline(false)
                    ->visible(fn (Get $get) => $get('vat_enabled'))->withHelp('stock.vat_in_cost'),
            ]),
            Section::make('المخزون والبيع')->columns(2)->schema([
                TextInput::make('reservation_hours')->label('مدة الحجز')->numeric()->minValue(1)->maxValue(720)->suffix('ساعة')->required()
                    ->withHelp('stock.reservation'),
                Toggle::make('allow_negative')->label('يتباع بأكتر من الرصيد (رصيد بالسالب)')->inline(false)->withHelp('stock.negative'),
            ]),
        ]);
    }
}
