<?php

namespace Modules\System\Support;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 🧭 الجولة التعريفية لكل دور (STEP 13).
 *
 * كل خطوة = مفتاح شرح (نصها من مركز الشروحات ← تتعدّل من اللوحة) + رابط الشاشة + الأدوار.
 * أي موديول يضيف خطواته: Tour::step('tour.items.add', fn () => ItemResource::getUrl('create'), ['data_entry', 'manager'], 20);
 * الخطوة بتستخبى لو الشاشة مش مسموحة للمستخدم (الرابط رجع null) أو الشرح مخفي.
 */
final class Tour
{
    public const KEY = 'panel';

    /** @var array<int, array{help: string, url: ?Closure, roles: ?array, sort: int}> */
    private static array $steps = [];

    public static function step(string $helpKey, ?Closure $url = null, ?array $roles = null, int $sort = 50): void
    {
        self::$steps[] = ['help' => $helpKey, 'url' => $url, 'roles' => $roles, 'sort' => $sort];
    }

    /** خطوات المستخدم الحالي بالترتيب: [title, text, url] */
    public static function forUser(): array
    {
        $user = auth()->user();
        if (! $user) {
            return [];
        }
        $roles = rescue(fn () => $user->getRoleNames()->all(), [], false);

        $steps = collect(self::$steps)
            ->filter(fn ($s) => $s['roles'] === null || array_intersect($s['roles'], $roles) || in_array('developer', $roles, true))
            ->sortBy('sort')
            ->map(function ($s) {
                $help = Help::get($s['help']);
                if (! $help) {
                    return null;
                }
                $url = $s['url'] ? rescue($s['url'], null, false) : null;
                if ($s['url'] && ! $url) {
                    return null; // الشاشة مش مسموحة له
                }

                return ['title' => $help['title'], 'text' => $help['body_staff'] ?: $help['short'], 'url' => $url];
            })
            ->filter()->values()->all();

        return $steps;
    }

    public static function completed(): bool
    {
        return (bool) rescue(fn () => Schema::hasTable('user_tours') && DB::table('user_tours')
            ->where('user_id', auth()->id())->where('tour', self::KEY)->whereNotNull('completed_at')->exists(), true, false);
    }

    public static function complete(): void
    {
        rescue(fn () => DB::table('user_tours')->updateOrInsert(
            ['user_id' => auth()->id(), 'tour' => self::KEY],
            ['completed_at' => now(), 'updated_at' => now(), 'created_at' => now()],
        ), report: false);
    }
}
