<?php

namespace Modules\Catalog\Support;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Modules\Catalog\Filament\Resources\Items\ItemResource;
use Modules\Catalog\Models\Item;
use Modules\System\Support\Demo;

/**
 * 🔔 إشعارات المراجعة (STEP 13) — في جرس اللوحة:
 *   مستني مراجعة ← كل اللي معاهم صلاحية النشر (والمطوّر)
 *   رجع بملاحظة  ← اللي أضافه
 *   اتنشر        ← اللي أضافه (لو كان مستني مراجعة)
 * ما بيبعتش لنفس الشخص اللي عمل الفعل · ولا أثناء توليد البيانات التجريبية.
 */
final class ReviewNotifier
{
    public static function handle(Item $item): void
    {
        if (Demo::$running || ! ($item->wasRecentlyCreated || $item->wasChanged('status'))) {
            return;
        }

        $before = $item->wasRecentlyCreated ? null : $item->getOriginal('status');
        $tag = $item->is_training ? '🎓 تدريب · ' : '';
        $label = $tag . $item->title . ' (' . $item->code . ')';

        rescue(function () use ($item, $before, $label) {
            match (true) {
                $item->status === 'in_review' => self::send(
                    self::publishers(), 'صنف مستني مراجعتك', $label, 'heroicon-o-clock', 'warning', $item),
                $item->status === 'returned' => self::send(
                    self::creator($item), 'صنفك رجع بملاحظة', $label . ' — ' . ($item->review_note['message'] ?? ''), 'heroicon-o-arrow-uturn-left', 'danger', $item),
                $item->status === 'available' && in_array($before, ['in_review', 'returned'], true) => self::send(
                    self::creator($item), 'صنفك اتنشر ✅', $label, 'heroicon-o-check-badge', 'success', $item),
                default => null,
            };
        }, report: true);
    }

    private static function send(Collection $users, string $title, string $body, string $icon, string $color, Item $item): void
    {
        $users = $users->reject(fn (User $u) => $u->id === auth()->id())->unique('id');
        if ($users->isEmpty()) {
            return;
        }

        Notification::make()
            ->title($title)->body($body)->icon($icon)->iconColor($color)
            ->actions([
                Action::make('open')->label('افتح الصنف')->button()
                    ->url(rescue(fn () => ItemResource::getUrl('edit', ['record' => $item]), '#', false))
                    ->markAsRead(),
            ])
            ->sendToDatabase($users);
    }

    /** صلاحية النشر (item.publish) + المطوّرين — المفعّلين بس */
    private static function publishers(): Collection
    {
        $withPermission = rescue(fn () => User::permission('item.publish')->where('is_active', true)->get(), collect(), false);
        $developers = rescue(fn () => User::role('developer')->where('is_active', true)->get(), collect(), false);

        return $withPermission->merge($developers);
    }

    private static function creator(Item $item): Collection
    {
        return collect([$item->created_by ? User::query()->where('is_active', true)->find($item->created_by) : null])->filter();
    }
}
