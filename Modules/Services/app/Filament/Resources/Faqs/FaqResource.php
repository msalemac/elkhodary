<?php

namespace Modules\Services\Filament\Resources\Faqs;

use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Modules\Services\Filament\Resources\Faqs\Pages\ManageFaqs;
use Modules\Services\Models\Faq;
use Modules\Services\Models\FaqCategory;
use Modules\Services\Models\Service;
use Modules\System\Support\Nav;

/** ❓ الأسئلة الشائعة (S-4) — مسودة/منشور · مرتبط بخدمة/قسم/صنف */
class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    public static function getNavigationLabel(): string
    {
        return 'الأسئلة الشائعة';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('services');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('question');
    }

    public static function getNavigationSort(): ?int
    {
        return 10;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = rescue(fn () => Faq::query()->where('is_published', false)->count(), 0, false);

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'مسودات محتاجة مراجعة';
    }

    public static function getModelLabel(): string
    {
        return 'سؤال';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الأسئلة الشائعة';
    }

    public static function form(Schema $schema): Schema
    {
        $cats = fn () => \Modules\Catalog\Models\Category::query()->orderBy('sort_order')->pluck('name', 'id')->all();

        return $schema->columns(2)->components([
            TextInput::make('question')->label('السؤال')->required()->maxLength(300)->columnSpanFull()->withHelp('services.faq'),
            RichEditor::make('answer')->withHelp('services.faq.answer')->label('الإجابة')->required()->columnSpanFull()
                ->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList']),
            Select::make('faq_category_id')->withHelp('services.faq.category')->label('القسم')->options(fn () => FaqCategory::query()->orderBy('sort_order')->pluck('name', 'id')->all())->native(false),
            Toggle::make('is_published')->withHelp('services.faq.publish')->label('منشور')->inline(false)->helperText('المسودة مش بتظهر في الموقع'),
            Section::make('يظهر كمان تحت "أسئلة مرتبطة" في')->columns(3)->collapsible()->columnSpanFull()->schema([
                Select::make('service_id')->withHelp('services.faq.link')->label('خدمة')->options(fn () => Service::query()->orderBy('name')->pluck('name', 'id')->all())->searchable()->native(false),
                Select::make('category_id')->withHelp('services.faq.link')->label('قسم أصناف')->options($cats)->searchable()->native(false),
                Select::make('item_id')->withHelp('services.faq.link')->label('صنف (بالكود أو الاسم)')->searchable()->native(false)
                    ->getSearchResultsUsing(fn (string $search) => \Modules\Catalog\Models\Item::query()
                        ->where(fn ($q) => $q->where('code', 'like', "%{$search}%")->orWhere('title', 'like', "%{$search}%"))
                        ->limit(20)->get()->mapWithKeys(fn ($i) => [$i->id => $i->code . ' — ' . $i->title])->all())
                    ->getOptionLabelUsing(fn ($value) => ($i = \Modules\Catalog\Models\Item::find($value)) ? $i->code . ' — ' . $i->title : null),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $publish = fn (bool $on) => function (Collection $records) use ($on) {
            $records->each(fn (Faq $f) => $f->update(['is_published' => $on]));
            Notification::make()->success()->title(($on ? 'اتنشر ' : 'اترجع مسودة ') . $records->count())->send();
        };

        return $table->reorderable('sort_order')->defaultSort('sort_order')
            ->columns([
                TextColumn::make('question')->label('السؤال')->weight('bold')->searchable()->wrap()->limit(90),
                TextColumn::make('faqCategory.name')->label('القسم')->badge()->color('gray'),
                TextColumn::make('links')->label('مرتبط بـ')->state(fn (Faq $r) => array_values(array_filter([
                    $r->service?->name, $r->category?->name, $r->item?->code])))->badge()->color('info'),
                ToggleColumn::make('is_published')->label('منشور'),
            ])
            ->filters([
                TernaryFilter::make('is_published')->label('الحالة')->trueLabel('منشور')->falseLabel('مسودة'),
                SelectFilter::make('faq_category_id')->label('القسم')->relationship('faqCategory', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
                \Filament\Actions\ActionGroup::make([
                    Action::make('view')->label('افتح')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (Faq $r) => route('faq') . '#q' . $r->id, true)->visible(fn (Faq $r) => $r->is_published),
                    DeleteAction::make(),
                ])->tooltip('المزيد')->color('gray'),
            ])
            ->toolbarActions([BulkActionGroup::make([
                BulkAction::make('publish')->label('انشر')->icon('heroicon-o-eye')->action($publish(true))->deselectRecordsAfterCompletion(),
                BulkAction::make('draft')->label('رجّعه مسودة')->icon('heroicon-o-eye-slash')->action($publish(false))->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make(),
            ])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageFaqs::route('/')];
    }
}
