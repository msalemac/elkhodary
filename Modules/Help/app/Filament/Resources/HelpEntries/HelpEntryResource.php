<?php

namespace Modules\Help\Filament\Resources\HelpEntries;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
use Modules\Help\Filament\Resources\HelpEntries\Pages\EditHelpEntry;
use Modules\Help\Filament\Resources\HelpEntries\Pages\ListHelpEntries;
use Modules\Help\Filament\Resources\HelpEntries\RelationManagers\VersionsRelationManager;
use Modules\System\Models\HelpEntry;
use Modules\System\Support\Nav;

/**
 * الشروحات ⓘ: أي شرح يتعدّل من هنا ويظهر فورًا — ونسخة من القديم مع كل حفظ.
 * المفاتيح بتيجي من الكود (php artisan help:sync).
 */
class HelpEntryResource extends Resource
{
    protected static ?string $model = HelpEntry::class;

    protected static ?string $slug = 'help';

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationLabel(): string
    {
        return 'كل الشروحات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('help');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('list-magnifying-glass');
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }

    public static function getModelLabel(): string
    {
        return 'شرح';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الشروحات';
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

    /** HELP-1: مجموعات المفاتيح (أول جزء قبل النقطة) بأسماء عربي */
    public static function groups(): array
    {
        $names = ['page' => 'شرح الصفحات (طريقة الشغل)', 'attr' => 'الخصائص (جنوط/كاوتش…)', 'fit' => 'اختار لعربيتك', 'catalog' => 'المعرض',
            'services' => 'الخدمات', 'svc' => 'الخدمات (الحجز)', 'site' => 'الموقع (العميل)', 'content' => 'المحتوى', 'home' => 'الرئيسية',
            'videos' => 'الفيديوهات', 'system' => 'النظام', 'tour' => 'الجولة', 'seo' => 'السيو', 'store' => 'المتجر', 'stock' => 'المخزون',
            'report' => 'التقارير', 'inq' => 'الاستفسارات', 'search' => 'البحث', 'fleet' => 'الأساطيل', 'tradein' => 'بيع طقمك', 'price' => 'وضع الأسعار', 'help' => 'الشروحات'];
        $have = rescue(fn () => HelpEntry::query()->pluck('key')->map(fn ($k) => strstr($k, '.', true) ?: $k)->unique()->sort()->values()->all(), [], false);

        return collect($have)->mapWithKeys(fn ($p) => [$p => $names[$p] ?? $p])->all();
    }

    /** تحويل قائمة ↔ سطور (عشان الأمثلة تتكتب كل مثال في سطر) */
    protected static function linesField(string $name, string $label): Textarea
    {
        return Textarea::make($name)->label($label)->rows(3)->autosize()
            ->helperText('كل مثال في سطر')
            ->formatStateUsing(fn ($state) => is_array($state) ? implode("\n", $state) : $state)
            ->dehydrateStateUsing(fn ($state) => array_values(array_filter(array_map('trim', explode("\n", (string) $state)))));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make()
                ->columnSpan(2)
                ->schema([
                    TextInput::make('title')->label('العنوان')->required()->maxLength(150),
                    TextInput::make('short')->label('سطر واحد (بيظهر لما الماوس يعدّي على ⓘ)')->maxLength(300),
                    Textarea::make('body_staff')->label('الشرح الكامل للموظف')->rows(6)->autosize()
                        ->helperText('اكتب ببساطة زي ما بتشرح لموظف جديد — كل فكرة في سطر'),
                    static::linesField('examples_ok', '✅ أمثلة صح'),
                    static::linesField('examples_bad', '❌ أمثلة غلط'),
                    Textarea::make('body_customer')->label('الشرح للعميل في الموقع')->rows(4)->autosize()
                        ->helperText('بيظهر بس لو "بيظهر فين" فيها الموقع'),
                ]),
            Section::make()
                ->columnSpan(1)
                ->schema([
                    TextInput::make('key')->label('المفتاح')->disabled()->dehydrated(false),
                    Select::make('area')->label('بيظهر فين')->options(HelpEntry::areas())->required()->native(false),
                    FileUpload::make('image')->label('صورة توضيحية (اختياري)')->image()
                        ->disk('public')->directory('help')->visibility('public')->maxSize(2048),
                    Toggle::make('is_visible')->label('ظاهر')->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        // CLOSE-4: الفتحات والتقييم (آخر 90 يوم) من help_feedback
        $fb = fn (string $kind) => \Illuminate\Support\Facades\DB::table('help_feedback')->selectRaw('COUNT(*)')
            ->whereColumn('help_feedback.key', 'help_entries.key')->where('kind', $kind)->where('created_at', '>=', now()->subDays(90));

        return $table
            ->modifyQueryUsing(fn ($query) => \Illuminate\Support\Facades\Schema::hasTable('help_feedback')
                ? $query->select('help_entries.*')->selectSub($fb('view'), 'fb_views')->selectSub($fb('up'), 'fb_up')->selectSub($fb('down'), 'fb_down')
                : $query)
            ->columns([
                TextColumn::make('title')->label('الشرح')->searchable()->weight('bold')
                    ->description(fn (HelpEntry $record) => $record->short ? \Illuminate\Support\Str::limit($record->short, 80) : null),
                TextColumn::make('key')->label('المفتاح')->searchable()->fontFamily('mono')->size('xs')->color('gray'),
                TextColumn::make('area')->label('فين')->badge()
                    ->formatStateUsing(fn (string $state) => HelpEntry::areas()[$state] ?? $state)
                    ->color(fn (string $state) => ['panel' => 'gray', 'site' => 'info', 'both' => 'success'][$state] ?? 'gray'),
                // HELP-1: الموظف / العميل مكتوب ولا لأ
                TextColumn::make('texts')->label('مكتوب')->state(fn (HelpEntry $record) => trim(($record->body_staff ? '👷' : '') . ' ' . ($record->body_customer ? '👤' : (in_array($record->area, ['site', 'both'], true) ? '⚠️👤' : ''))))
                    ->tooltip('👷 شرح الموظف · 👤 شرح العميل · ⚠️👤 بيظهر في الموقع ومالوش شرح عميل'),
                IconColumn::make('modified')->label('معدّل')->state(fn (HelpEntry $record) => $record->isModified())
                    ->boolean()->trueIcon('heroicon-o-pencil-square')->falseIcon('heroicon-o-minus')->trueColor('warning')->falseColor('gray'),
                IconColumn::make('is_visible')->label('ظاهر')->boolean(),
                TextColumn::make('fb_views')->label('اتفتح')->numeric()->sortable()->placeholder('0')->tooltip('آخر 90 يوم'),
                TextColumn::make('fb_up')->label('👍')->numeric()->sortable()->placeholder('0')->color('success'),
                TextColumn::make('fb_down')->label('👎')->numeric()->sortable()->placeholder('0')->color('danger'),
            ])
            ->filters([
                SelectFilter::make('area')->label('فين')->options(HelpEntry::areas()),
                SelectFilter::make('group')->label('المجموعة')
                    ->options(fn () => self::groups())
                    ->query(fn (Builder $query, array $data) => $data['value'] ? $query->where('key', 'like', $data['value'] . '.%') : $query),
                TernaryFilter::make('in_code')->label('مستخدم في الكود'),
                \Filament\Tables\Filters\Filter::make('no_customer')->label('⚠️ في الموقع ومالوش شرح عميل')
                    ->query(fn (Builder $query) => $query->whereIn('area', ['site', 'both'])->where(fn ($q) => $q->whereNull('body_customer')->orWhere('body_customer', ''))),
                \Filament\Tables\Filters\Filter::make('modified')->label('معدّل من اللوحة')
                    ->query(fn (Builder $query) => $query->whereIn('id', HelpEntry::query()->get()->filter->isModified()->modelKeys())),
                \Filament\Tables\Filters\Filter::make('disliked')->label('عليه 👎 (محتاج يتوضّح)')
                    ->query(fn (Builder $query) => $query->whereExists(fn ($q2) => $q2->from('help_feedback')->whereColumn('help_feedback.key', 'help_entries.key')->where('kind', 'down'))),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('reset')->label('رجوع للأصل')->icon('heroicon-o-arrow-uturn-right')->color('gray')
                    ->visible(fn (HelpEntry $record) => $record->isModified() && static::canEdit($record))
                    ->requiresConfirmation()
                    ->action(function (HelpEntry $record) {
                        $record->resetToDefault();
                        Notification::make()->success()->title('رجع للأصل (والنسخة القديمة اتحفظت)')->send();
                    }),
            ])
            ->defaultSort('key')
            ->paginated([25, 50, 100]);
    }

    public static function getRelations(): array
    {
        return [VersionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHelpEntries::route('/'),
            'edit' => EditHelpEntry::route('/{record}/edit'),
        ];
    }
}
