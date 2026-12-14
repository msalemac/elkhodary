<?php

namespace Modules\Help\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Help\Filament\Resources\HelpEntries\HelpEntryResource;
use Modules\System\Models\HelpEntry;
use Modules\System\Support\Help;
use Modules\System\Support\Nav;

/**
 * 👎 ملاحظات الشروحات (HELP-1): الشرح اللي الموظف أو العميل قال إنه مش واضح.
 * عدّل الشرح ← "اتراجع ✓" ← يختفي لحد ما ييجي 👎 جديد.
 */
class HelpFeedbackInbox extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'help::filament.inbox';

    protected static ?string $slug = 'help-feedback';

    public static function getNavigationLabel(): string
    {
        return 'ملاحظات 👎';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('help');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('thumbs-down');
    }

    public static function getNavigationSort(): ?int
    {
        return 3;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = rescue(fn () => static::pendingQuery()->count(), 0, false);

        return $n ? (string) $n : null;
    }

    public function getTitle(): string
    {
        return 'ملاحظات الشروحات 👎';
    }

    public function getSubheading(): ?string
    {
        return 'شروحات حد داس عليها 👎 (آخر 90 يوم) ولسه ما اتراجعتش. عدّل الشرح وبعدين "اتراجع ✓".';
    }

    protected function getHeaderActions(): array
    {
        return [...array_filter([Help::fieldAction('help.inbox')?->label('أراجع إزاي؟')->button()->outlined()])];
    }

    /** 👎/👍/فتحات بعد آخر مراجعة لكل شرح */
    private static function fb(string $kind, ?string $aud = null)
    {
        return DB::table('help_feedback')->selectRaw('COUNT(*)')->whereColumn('help_feedback.key', 'help_entries.key')->where('kind', $kind)
            ->where('created_at', '>=', now()->subDays(90))
            ->where(fn ($q) => $q->whereNull('help_entries.reviewed_at')->orWhereColumn('help_feedback.created_at', '>', 'help_entries.reviewed_at'))
            ->when($aud, fn ($q) => $q->where('audience', $aud));
    }

    /** الشروحات اللي عليها 👎 بعد آخر مراجعة */
    public static function pendingQuery(): Builder
    {
        return HelpEntry::query()
            ->whereExists(fn ($q) => $q->from('help_feedback')->whereColumn('help_feedback.key', 'help_entries.key')->where('kind', 'down')
                ->where('created_at', '>=', now()->subDays(90))
                ->where(fn ($w) => $w->whereNull('help_entries.reviewed_at')->orWhereColumn('help_feedback.created_at', '>', 'help_entries.reviewed_at')));
    }

    public static function inboxQuery(): Builder
    {
        return static::pendingQuery()->select('help_entries.*')
            ->selectSub(self::fb('down'), 'downs')->selectSub(self::fb('down', 'staff'), 'downs_staff')
            ->selectSub(self::fb('down', 'customer'), 'downs_customer')->selectSub(self::fb('up'), 'ups')->selectSub(self::fb('view'), 'views');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(static::inboxQuery())
            ->defaultSort('downs', 'desc')
            ->emptyStateHeading('مفيش ملاحظات ✓')
            ->emptyStateDescription('كل الشروحات اللي عليها 👎 اتراجعت.')
            ->columns([
                TextColumn::make('title')->label('الشرح')->weight('bold')->searchable(['title', 'key'])->wrap()
                    ->description(fn (HelpEntry $record) => $record->key),
                TextColumn::make('area')->label('فين')->badge()->formatStateUsing(fn (string $state) => HelpEntry::areas()[$state] ?? $state),
                TextColumn::make('downs')->label('👎')->sortable()->color('danger')->weight('bold')
                    ->description(fn (HelpEntry $record) => trim(($record->downs_staff ? "👷 {$record->downs_staff}" : '') . ' ' . ($record->downs_customer ? "👤 {$record->downs_customer}" : ''))),
                TextColumn::make('ups')->label('👍')->sortable()->color('success'),
                TextColumn::make('views')->label('اتفتح')->sortable(),
                TextColumn::make('reviewed_at')->label('آخر مراجعة')->since()->placeholder('ولا مرة'),
            ])
            ->filters([
                SelectFilter::make('area')->label('فين')->options(HelpEntry::areas()),
            ])
            ->recordActions([
                Action::make('edit')->label('عدّل الشرح')->icon('heroicon-o-pencil-square')
                    ->url(fn (HelpEntry $record) => HelpEntryResource::getUrl('edit', ['record' => $record])),
                Action::make('reviewed')->label('اتراجع ✓')->icon('heroicon-o-check')->color('success')
                    ->requiresConfirmation()->modalDescription('الـ 👎 اللي فاتت هتتشال من هنا — ولو جه 👎 جديد هيرجع.')
                    ->action(function (HelpEntry $record) {
                        $record->forceFill(['reviewed_at' => now()])->save();
                        Notification::make()->success()->title('اتراجع ✓')->send();
                    }),
            ])
            ->toolbarActions([
                BulkAction::make('reviewed_many')->label('اتراجعوا ✓')->icon('heroicon-o-check')->requiresConfirmation()
                    ->action(fn (Collection $records) => $records->each(fn ($r) => $r->forceFill(['reviewed_at' => now()])->save())),
            ]);
    }
}
