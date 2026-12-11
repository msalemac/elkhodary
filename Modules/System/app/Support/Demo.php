<?php

namespace Modules\System\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Nwidart\Modules\Facades\Module;

/**
 * البيانات التجريبية:
 *   php artisan demo:seed   ← بيشغّل DemoSeeder في كل موديول مفعّل (بترتيب الأولوية)
 *   php artisan demo:clear  ← بيمسح التجريبي بس (كل سجل اتعمل بيتسجّل في demo_records)
 *
 * في DemoSeeder بتاع أي موديول:
 *   Demo::create(Brand::class, [...])                       ← بيتعمل ويتسجّل
 *   Demo::firstOrCreate(Brand::class, ['slug' => 'x'], [...]) ← لو موجود حقيقي ما بيتلمسش
 *   Demo::setting(VideoSettings::class, 'items', [...])     ← بيتحط بس لو فاضي، وبيرجع الأصل مع clear
 */
final class Demo
{
    /** وقت التشغيل: سجل العمليات بيسكت (عشان ما يتملاش بآلاف السطور) */
    public static bool $running = false;

    public static function seederClasses(): array
    {
        $classes = [];
        foreach (Module::getOrdered() as $module) {
            if (! $module->isEnabled()) {
                continue;
            }
            $class = 'Modules\\' . $module->getName() . '\\Database\\Seeders\\DemoSeeder';
            if (class_exists($class)) {
                $classes[] = $class;
            }
        }

        return $classes;
    }

    /** تشغيل DemoSeeder بتاع كل موديول مفعّل (من الترمينال أو من صفحة اللوحة) */
    public static function seed(?\Illuminate\Console\Command $command = null): array
    {
        self::$running = true;
        try {
            DB::transaction(function () use ($command) {
                foreach (self::seederClasses() as $class) {
                    $command?->line('▶ ' . $class);
                    $seeder = app($class);
                    if ($command) {
                        $seeder->setCommand($command);
                    }
                    $seeder->run();
                }
            });
        } finally {
            self::$running = false;
        }

        $counts = self::counts();
        rescue(fn () => activity('system')->causedBy(auth()->user())->withProperties(['counts' => $counts])->log('إضافة بيانات تجريبية'), report: false);

        return $counts;
    }

    public static function track(Model $model): Model
    {
        DB::table('demo_records')->insert([
            'kind' => 'model', 'record_type' => $model::class, 'record_id' => $model->getKey(), 'created_at' => now(),
        ]);

        return $model;
    }

    public static function create(string $class, array $attributes, array $forced = []): Model
    {
        $model = new $class($attributes);
        foreach ($forced as $k => $v) {
            $model->{$k} = $v;
        }
        $model->save();

        return self::track($model);
    }

    public static function firstOrCreate(string $class, array $match, array $attributes = [], array $forced = []): Model
    {
        return $class::query()->where($match)->first() ?? self::create($class, $match + $attributes, $forced);
    }

    /** إعداد: بيتحط بس لو فاضي، والأصل بيتسجّل عشان يرجع */
    public static function setting(string $class, string $name, mixed $value): void
    {
        $settings = app($class);
        $current = $settings->{$name};
        if (filled($current) && $current !== false) {
            return;
        }
        DB::table('demo_records')->insert([
            'kind' => 'setting', 'setting_class' => $class, 'setting_name' => $name,
            'original' => json_encode(['value' => $current], JSON_UNESCAPED_UNICODE), 'created_at' => now(),
        ]);
        $settings->{$name} = $value;
        $settings->save();
    }

    public static function counts(): array
    {
        return DB::table('demo_records')->where('kind', 'model')
            ->selectRaw('record_type, count(*) as c')->groupBy('record_type')->pluck('c', 'record_type')
            ->mapWithKeys(fn ($c, $type) => [class_basename($type) => $c])->all()
            + ['إعدادات' => DB::table('demo_records')->where('kind', 'setting')->count()];
    }

    public static function exists(): bool
    {
        return DB::table('demo_records')->exists();
    }

    /** المسح: من الأحدث للأقدم (الأبناء قبل الآباء) + رجوع الإعدادات */
    public static function clear(): array
    {
        $deleted = 0;
        $missing = 0;
        self::$running = true;
        try {
            foreach (DB::table('demo_records')->where('kind', 'model')->orderByDesc('id')->cursor() as $row) {
                $class = $row->record_type;
                $soft = class_exists($class) && in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($class), true);
                $model = class_exists($class)
                    ? ($soft ? $class::withTrashed()->find($row->record_id) : $class::query()->find($row->record_id))
                    : null;
                if ($model) {
                    $soft ? $model->forceDelete() : $model->delete();   // التجريبي بيتشال نهائي
                    $deleted++;
                } else {
                    $missing++;
                }
            }
            foreach (DB::table('demo_records')->where('kind', 'setting')->orderByDesc('id')->get() as $row) {
                if (class_exists($row->setting_class)) {
                    $settings = app($row->setting_class);
                    $settings->{$row->setting_name} = json_decode($row->original, true)['value'] ?? null;
                    $settings->save();
                }
            }
            DB::table('demo_records')->delete();
        } finally {
            self::$running = false;
        }

        $result = ['deleted' => $deleted, 'missing' => $missing];
        rescue(fn () => activity('system')->causedBy(auth()->user())->withProperties($result)->log('مسح البيانات التجريبية'), report: false);

        return $result;
    }
}
