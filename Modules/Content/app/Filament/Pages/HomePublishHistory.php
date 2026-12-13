<?php

namespace Modules\Content\Filament\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Modules\Content\Filament\Resources\HomeLayouts\HomeLayoutResource;
use Modules\Content\Models\HomeLayout;
use Modules\Content\Models\HomePublishLog;

/** 📜 سجل نشر الرئيسية (H-3): مين نشر إيه وإمتى · "ارجع للي قبلها" بضغطة */
class HomePublishHistory extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.home-publish-history';

    protected static ?string $slug = 'home-publish-history';

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        return HomeLayoutResource::canViewAny();
    }

    public function getTitle(): string
    {
        return 'سجل نشر الرئيسية';
    }

    public function getSubheading(): ?string
    {
        return 'كل مرة اتنشرت نسخة: مين وإمتى، وكانت مكان أنهي نسخة. "ارجع لها" بينشر النسخة القديمة تاني (ويتسجّل).';
    }

    public function getBreadcrumbs(): array
    {
        return [HomeLayoutResource::getUrl() => 'الرئيسية', '#' => 'سجل النشر'];
    }

    public function table(Table $table): Table
    {
        $can = fn () => rescue(fn () => HomeLayoutResource::canEdit(new HomeLayout()), false, false) || (auth()->user()?->hasRole('developer') ?? false);

        return $table->query(HomePublishLog::query()->with(['user', 'layout', 'previous']))->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('إمتى')->dateTime('Y-m-d H:i')->description(fn (HomePublishLog $r) => $r->created_at?->diffForHumans()),
                TextColumn::make('action')->label('')->badge()->formatStateUsing(fn ($state) => $state === 'rollback' ? 'رجوع' : 'نشر')
                    ->color(fn ($state) => $state === 'rollback' ? 'warning' : 'success'),
                TextColumn::make('layout_name')->label('النسخة اللي اتنشرت')->weight('bold')
                    ->description(fn (HomePublishLog $r) => $r->layout?->is_published ? '🟢 المنشورة دلوقتي' : ($r->layout ? null : '(اتمسحت)')),
                TextColumn::make('previous_name')->label('كانت مكان')->placeholder('—'),
                TextColumn::make('user.name')->label('مين')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('rollback')->label('ارجع للي قبلها')->icon('heroicon-o-arrow-uturn-right')->color('warning')
                    ->visible(fn (HomePublishLog $r) => $r->previous && ! $r->previous->is_published && $r->layout?->is_published && $can())
                    ->requiresConfirmation()->modalDescription(fn (HomePublishLog $r) => 'هتتنشر تاني: "' . $r->previous_name . '" — والحالية بتفضل محفوظة.')
                    ->action(function (HomePublishLog $r) {
                        $r->previous->publish('rollback');
                        Notification::make()->success()->title('رجعت ✓ — "' . $r->previous_name . '" هي المنشورة')->send();
                    }),
                Action::make('open')->label('افتح النسخة')->icon('heroicon-o-pencil-square')->color('gray')
                    ->visible(fn (HomePublishLog $r) => (bool) $r->layout)
                    ->url(fn (HomePublishLog $r) => HomeLayoutResource::getUrl('edit', ['record' => $r->home_layout_id])),
            ])
            ->emptyStateHeading('لسه مفيش نشر متسجّل')->emptyStateDescription('السجل بيبدأ من أول "انشر" بعد التحديث ده.');
    }
}
