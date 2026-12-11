<?php

namespace Modules\Catalog\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Settings\InspectionSettings;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Support\Nav;

/** المعرض ← إعدادات الفحص (STEP 13) */
class ManageInspection extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = InspectionSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'إعدادات الفحص';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('gallery');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('clipboard-text');
    }

    public static function getNavigationSort(): ?int
    {
        return 8;
    }

    public function getTitle(): string
    {
        return 'إعدادات الفحص';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('عام')->columns(2)->schema([
                Toggle::make('enabled')->label('تقرير الفحص شغال')->inline(false)
                    ->helperText('بيظهر بس للحالات المفعّل فيها "تقرير فحص متاح" (المعرض ← الحالات)')
                    ->withHelp('catalog.inspection.settings'),
                Toggle::make('dot_required')->label('كود DOT إجباري')->inline(false)
                    ->helperText('للأقسام اللي فيها DOT بس — والموظف يقدر برضه يتخطّى الفحص كله'),
            ]),

            Section::make('DOT والمداس')->columns(2)->schema([
                Select::make('tread_category_ids')->label('الأقسام اللي فيها DOT والمداس')->multiple()->native(false)
                    ->options(fn () => Category::query()->whereNull('parent_id')->orderBy('sort_order')->pluck('name', 'id')->all())
                    ->helperText('والأقسام اللي تحتها كمان — باقي الأقسام بتاخد "بنود الفحص"')
                    ->columnSpanFull(),
                TextInput::make('new_tread_mm')->label('عمق المداس للكاوتش الجديد')->numeric()->step(0.1)->minValue(4)->maxValue(20)->suffix('مم')->required(),
                TextInput::make('tread_warn_pct')->label('تحذير لو المداس أقل من')->numeric()->minValue(0)->maxValue(100)->suffix('%')->required(),
            ]),

            Section::make('الاختيارات الجاهزة')->description('Enter بعد كل كلمة · اسحب للترتيب')->schema([
                TagsInput::make('grades')->label('التقييمات')->reorderable()->required(),
                TagsInput::make('repairs')->label('الإصلاحات والملاحظات السريعة')->reorderable(),
                TagsInput::make('check_labels')->label('بنود الفحص (للجنوط والإكسسوارات)')->reorderable()
                    ->helperText('بتتكتب جاهزة في كل صنف جديد، والموظف يكتب نتيجتها'),
            ]),
        ]);
    }
}
