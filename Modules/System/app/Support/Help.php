<?php

namespace Modules\System\Support;

use Filament\Actions\Action;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Modules\System\Models\HelpEntry;

/**
 * مركز الشروحات ⓘ
 *
 * - المحتوى الأصلي: ملفات `Modules/{Name}/help/ar.php` (بترجّع ['key' => [...]]).
 * - `php artisan help:sync` بيسجّلها في جدول help_entries، والتعديل من اللوحة (الإعدادات ← الشروحات).
 * - قبل الـ sync، الشرح بيظهر من الملف مباشرة (يعني بيشتغل من أول لحظة).
 *
 * في اللوحة:   TextInput::make('offset')->withHelp('attr.offset')     ← ⓘ جنب الخانة
 *              صفحة ← الزرار "شرح الصفحة" بيظهر لوحده لو فيه شرح بمفتاح page.{اسم_الصفحة}
 * في الموقع:   <x-help key="attr.pcd" />
 */
final class Help
{
    public const CACHE_KEY = 'system:help';

    private static ?array $db = null;

    private static ?array $files = null;

    /** الشرح بالمفتاح (أو null لو مش موجود أو مخفي) */
    public static function get(string $key, string $area = 'panel'): ?array
    {
        $entry = self::db()[$key] ?? self::files()[$key] ?? null;
        if (! $entry || ! ($entry['is_visible'] ?? true)) {
            return null;
        }
        $entryArea = $entry['area'] ?? 'panel';
        if ($entryArea !== 'both' && $entryArea !== $area) {
            return null;
        }

        return $entry + ['key' => $key];
    }

    public static function has(string $key, string $area = 'panel'): bool
    {
        return self::get($key, $area) !== null;
    }

    private static function db(): array
    {
        return self::$db ??= rescue(fn () => Cache::rememberForever(self::CACHE_KEY, fn () => HelpEntry::query()->get()
            ->mapWithKeys(fn (HelpEntry $e) => [$e->key => [
                'area' => $e->area, 'title' => $e->title, 'short' => $e->short,
                'body_staff' => $e->body_staff, 'body_customer' => $e->body_customer,
                'examples_ok' => (array) ($e->examples_ok ?? []), 'examples_bad' => (array) ($e->examples_bad ?? []),
                'image' => $e->image, 'is_visible' => $e->is_visible,
            ]])->all()), [], false);
    }

    /** المحتوى الأصلي من ملفات الموديولات (بنفس شكل الجدول) */
    public static function files(): array
    {
        if (self::$files !== null) {
            return self::$files;
        }

        $all = [];
        // D-4: fields.php (متولّد — help:fields) الأول، و ar.php (مكتوب بإيد) بيكسب عليه
        $files = array_merge(glob(base_path('Modules/*/help/fields.php')) ?: [], glob(base_path('Modules/*/help/ar.php')) ?: []);
        foreach ($files as $file) {
            $rows = require $file;
            foreach ((array) $rows as $key => $row) {
                $all[$key] = [
                    'area' => $row['area'] ?? 'panel',
                    'title' => $row['title'] ?? $key,
                    'short' => $row['short'] ?? null,
                    'body_staff' => $row['staff'] ?? null,
                    'body_customer' => $row['customer'] ?? null,
                    'examples_ok' => (array) ($row['ok'] ?? []),
                    'examples_bad' => (array) ($row['bad'] ?? []),
                    'image' => null,
                    'is_visible' => true,
                ];
            }
        }

        return self::$files = $all;
    }

    public static function flush(): void
    {
        self::$db = null;
        Cache::forget(self::CACHE_KEY);
    }

    /** نص عادي ← HTML آمن (سطور) */
    public static function html(?string $text): HtmlString
    {
        return new HtmlString(nl2br(e(trim((string) $text))));
    }

    /** زرار ⓘ لخانة في اللوحة (بيفتح الشرح الكامل) */
    public static function fieldAction(string $key): ?Action
    {
        $h = self::get($key);

        return $h ? self::actionFor($h, $key) : null;
    }

    /** D-4: نفس الزرار من شرح جاهز (من الجدول أو اتكتب لوحده — HelpAuto) */
    public static function actionFor(array $h, string $key): Action
    {
        return Action::make('help_' . substr(md5($key), 0, 10))
            ->icon('heroicon-o-information-circle')
            ->iconButton()
            ->color('gray')
            ->tooltip($h['short'] ?: $h['title'])
            ->modalHeading($h['title'])
            ->modalIcon('heroicon-o-light-bulb')
            ->modalContent(view('system::help.modal', ['h' => $h, 'audience' => 'staff']))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('تمام، فهمت')
            ->modalWidth('lg');
    }

    /** مفتاح شرح الصفحة من اسم الكلاس: ListCategories ← page.list_categories */
    public static function pageKey(string $class): string
    {
        return 'page.' . Str::snake(class_basename($class));
    }
}
