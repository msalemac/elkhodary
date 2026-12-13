<?php

namespace Modules\Reports\Support;

use Illuminate\Support\Str;

/** 📚 سجل التقارير (R-1) + الصلاحيات: View:Report{Key} (بتتعمل بـ reports:sync ← وRolesSeeder بيديها للمدير) */
final class Reports
{
    /** @var array<string, class-string<Report>> */
    private static array $reports = [];

    /** @param class-string<Report> $class */
    public static function register(string $class): void
    {
        self::$reports[$class::key()] = $class;
    }

    /** @return array<string, class-string<Report>> مرتّبة */
    public static function all(): array
    {
        $all = self::$reports;
        uasort($all, fn ($a, $b) => [$a::group(), $a::sort()] <=> [$b::group(), $b::sort()]);

        return $all;
    }

    /** @return class-string<Report>|null */
    public static function find(string $key): ?string
    {
        return self::$reports[$key] ?? null;
    }

    public static function permission(string $key): string
    {
        return 'View:Report' . Str::studly($key);
    }

    /** @param class-string<Report> $class */
    public static function can(string $class, $user = null): bool
    {
        $user ??= auth()->user();
        if (! $user) {
            return false;
        }
        if (method_exists($user, 'isDeveloper') && $user->isDeveloper()) {
            return true;
        }
        if (! rescue(fn () => $user->can(self::permission($class::key())), false, false)) {
            return false;
        }
        if ($class::sensitive()) {
            return self::canSeeCost($user);
        }

        return true;
    }

    /** التكلفة والربح: نفس صلاحية "كارت الصنف" (P-4) */
    public static function canSeeCost($user = null): bool
    {
        $user ??= auth()->user();
        if ($user && method_exists($user, 'isDeveloper') && $user->isDeveloper()) {
            return true;
        }
        $card = 'Modules\\Stock\\Filament\\Pages\\VariantCard';

        return $user && class_exists($card) && rescue(fn () => $user->can('View:VariantCard'), false, false);
    }

    /** @return array<string, class-string<Report>> اللي المستخدم يقدر يشوفها */
    public static function visible($user = null): array
    {
        return array_filter(self::all(), fn ($c) => self::can($c, $user));
    }

    /** الفلاتر المختارة بالعربي (للطباعة والـ Excel) ← ['طريقة البحث' => 'بالعربية'] */
    public static function filterLines(string $class, array $f): array
    {
        $out = [];
        foreach ($class::filters() as $c) {
            $name = rescue(fn () => (string) $c->getName(), '', false);
            $key = str_starts_with($name, 'f.') ? substr($name, 2) : $name;
            $v = $f[$key] ?? null;
            if ($v === null || $v === '' || $v === false || $v === []) {
                continue;
            }
            $label = rescue(fn () => strip_tags((string) $c->getLabel()), $key, false) ?: $key;
            if ($v === true) {
                $out[$label] = 'أيوه';
                continue;
            }
            $opts = method_exists($c, 'getOptions') ? rescue(fn () => (array) $c->getOptions(), [], false) : [];
            $out[$label] = implode('، ', array_map(fn ($x) => (string) ($opts[$x] ?? $x), (array) $v));
        }

        return $out;
    }
}
