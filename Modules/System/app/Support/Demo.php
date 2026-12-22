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
 *
 * المجموعات (CLOSE-2): بيانات للإحصائيات والتقارير، كل مجموعة لوحدها:
 *   Demo::group('inquiries', 'الاستفسارات', fn ($cmd) => …)   ← في provider الموديول
 *   php artisan demo:seed --only=inquiries                      ← مجموعة واحدة (حتى لو فيه تجريبي قبل كده)
 *   php artisan demo:seed                                       ← DemoSeeder كل موديول + كل المجموعات
 *   Demo::rows('wa_clicks', $ids)                               ← سطور جداول من غير موديل (بتتمسح مع clear)
 */
final class Demo
{
    /** وقت التشغيل: سجل العمليات بيسكت (عشان ما يتملاش بآلاف السطور) */
    public static bool $running = false;

    /** FIX-78: المجموعة اللي بتتضاف دلوقتي (بتتكتب في كل سطر demo_records) */
    private static ?string $group = null;

    /** FIX-78: الإضافة مسموحة؟ على التطوير دايمًا — على الأساسي لو المطوّر شغّل المفتاح */
    public static function allowed(): bool
    {
        return ! app()->isProduction() || rescue(fn () => (bool) app(\Modules\System\Settings\SecuritySettings::class)->demo_enabled, false, false);
    }

    public static function setAllowed(bool $on): void
    {
        $s = app(\Modules\System\Settings\SecuritySettings::class);
        $s->demo_enabled = $on;
        $s->save();
        rescue(fn () => activity('system')->causedBy(auth()->user())->log($on ? 'شغّل البيانات التجريبية' : 'قفل البيانات التجريبية'), report: false);
    }

    private static function record(array $row): void
    {
        DB::table('demo_records')->insert($row + ['group' => self::$group, 'created_at' => now()]);
    }

    /** @var array<string, array{label:string, seed:callable}> */
    private static array $groups = [];

    public static function group(string $name, string $label, callable $seed): void
    {
        self::$groups[$name] = ['label' => $label, 'seed' => $seed];
    }

    /** @return array<string, string> الاسم ← الوصف */
    public static function groups(): array
    {
        return array_map(fn ($g) => $g['label'], self::$groups);
    }

    public static function groupSeeded(string $name): bool
    {
        return DB::table('demo_records')->where('kind', 'group')->where('record_type', $name)->exists();
    }

    /** مجموعة واحدة ← عدد اللي اتضاف */
    public static function seedGroup(string $name, ?\Illuminate\Console\Command $command = null): int
    {
        $g = self::$groups[$name] ?? throw new \InvalidArgumentException("مفيش مجموعة اسمها {$name} — المتاح: " . implode(', ', array_keys(self::$groups)));
        $before = DB::table('demo_records')->count();
        self::$running = true;
        self::$group = $name;
        try {
            DB::transaction(function () use ($g, $name, $command) {
                $command?->line('▶ ' . $name . ' — ' . $g['label']);
                ($g['seed'])($command);
                self::record(['kind' => 'group', 'record_type' => $name]);
            });
        } finally {
            self::$running = false;
            self::$group = null;
        }

        return DB::table('demo_records')->count() - $before - 1;
    }

    /** سطور اتعملت بـ insert مباشر (من غير موديل) */
    public static function rows(string $table, array $ids): void
    {
        foreach (array_chunk($ids, 500) as $chunk) {
            DB::table('demo_records')->insert(array_map(fn ($id) => [
                'kind' => 'row', 'group' => self::$group, 'record_type' => $table, 'record_id' => $id, 'created_at' => now(),
            ], $chunk));
        }
    }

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
            foreach (array_keys(self::$groups) as $name) {
                if (! self::groupSeeded($name)) {
                    self::seedGroup($name, $command);
                    self::$running = true;
                }
            }
        } finally {
            self::$running = false;
        }

        $counts = self::counts();
        rescue(fn () => activity('system')->causedBy(auth()->user())->withProperties(['counts' => $counts])->log('إضافة بيانات تجريبية'), report: false);

        return $counts;
    }

    public static function track(Model $model): Model
    {
        self::record(['kind' => 'model', 'record_type' => $model::class, 'record_id' => $model->getKey()]);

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
    /**
     * (S-2) خانة في سجل حقيقي بتتحط بس لو فاضية، وبترجع للأصل مع clear
     *   Demo::attr($service, 'blocks', [...])
     */
    public static function attr(Model $model, string $column, mixed $value): void
    {
        $current = $model->getAttribute($column);
        if (filled($current)) {
            return;
        }
        self::record([
            'kind' => 'attr', 'record_type' => $model::class, 'record_id' => $model->getKey(), 'setting_name' => $column,
            'original' => json_encode(['value' => $current], JSON_UNESCAPED_UNICODE),
        ]);
        $model->forceFill([$column => $value])->saveQuietly();
    }

    public static function setting(string $class, string $name, mixed $value): void
    {
        $settings = app($class);
        $current = $settings->{$name};
        if (filled($current) && $current !== false) {
            return;
        }
        self::record([
            'kind' => 'setting', 'setting_class' => $class, 'setting_name' => $name,
            'original' => json_encode(['value' => $current], JSON_UNESCAPED_UNICODE),
        ]);
        $settings->{$name} = $value;
        $settings->save();
    }

    public static function counts(): array
    {
        return DB::table('demo_records')->where('kind', 'model')
            ->selectRaw('record_type, count(*) as c')->groupBy('record_type')->pluck('c', 'record_type')
            ->mapWithKeys(fn ($c, $type) => [class_basename($type) => $c])->all()
            + DB::table('demo_records')->where('kind', 'row')->selectRaw('record_type, count(*) as c')->groupBy('record_type')->pluck('c', 'record_type')->all()
            + ['إعدادات' => DB::table('demo_records')->where('kind', 'setting')->count()];
    }

    public static function exists(): bool
    {
        return DB::table('demo_records')->exists();
    }

    /**
     * FIX-73: بيع/شراء اتعمل تجربة على أصناف تجريبية — سطوره بتمنع مسح الصنف (sale_lines / purchase_invoice_lines ← RESTRICT).
     * بيشيل السطور دي بس، والفاتورة اللي تفضى بعدها. سطور الأصناف الحقيقية ما بتتلمسش.
     */
    private static function clearDemoStock(?string $only = null): int
    {
        $items = self::q($only)->where('kind', 'model')->where('record_type', \Modules\Catalog\Models\Item::class)->pluck('record_id');
        $variants = DB::table('item_variants')->whereIn('item_id', $items)->pluck('id');
        if ($variants->isEmpty()) {
            return 0;
        }
        $sales = DB::table('sale_lines')->whereIn('variant_id', $variants)->distinct()->pluck('sale_id');
        $invoices = DB::table('purchase_invoice_lines')->whereIn('variant_id', $variants)->distinct()->pluck('purchase_invoice_id');
        $n = DB::table('sale_lines')->whereIn('variant_id', $variants)->delete()
           + DB::table('purchase_invoice_lines')->whereIn('variant_id', $variants)->delete();
        $n += DB::table('sales')->whereIn('id', $sales)
            ->whereNotExists(fn ($q) => $q->from('sale_lines')->whereColumn('sale_lines.sale_id', 'sales.id'))->delete();
        $n += DB::table('purchase_invoices')->whereIn('id', $invoices)
            ->whereNotExists(fn ($q) => $q->from('purchase_invoice_lines')->whereColumn('purchase_invoice_lines.purchase_invoice_id', 'purchase_invoices.id'))->delete();

        return $n;
    }

    /** FIX-78: سطور demo_records — كلها، أو مجموعة واحدة بس */
    private static function q(?string $only)
    {
        return DB::table('demo_records')->when($only !== null, fn ($q) => $q->where('group', $only));
    }

    /** المسح: من الأحدث للأقدم (الأبناء قبل الآباء) + رجوع الإعدادات — $only = مجموعة واحدة (FIX-78) */
    public static function clear(?string $only = null): array
    {
        $deleted = 0;
        $missing = 0;
        $kept = [];   // سجلات تجريبية لسه فيه بيانات حقيقية معتمدة عليها ← بتفضل (ومتعلّمة تجريبي)
        self::$running = true;
        try {
            $deleted += self::clearDemoStock($only);
            foreach (self::q($only)->where('kind', 'model')->orderByDesc('id')->get() as $row) {
                $class = $row->record_type;
                $soft = class_exists($class) && in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($class), true);
                $model = class_exists($class)
                    ? ($soft ? $class::withTrashed()->find($row->record_id) : $class::query()->find($row->record_id))
                    : null;
                if ($model) {
                    try {
                        $soft ? $model->forceDelete() : $model->delete();   // التجريبي بيتشال نهائي
                        $deleted++;
                    } catch (\Illuminate\Database\QueryException $e) {
                        if (($e->errorInfo[0] ?? '') !== '23000') {
                            throw $e;
                        }
                        $kept[] = $row->id;   // FIX-73: مفتاح أجنبي (حاجة حقيقية بتشاور عليه) — يفضل بدل ما الأمر يقع في النص
                    }
                } else {
                    $missing++;
                }
            }
            foreach (self::q($only)->where('kind', 'row')->get()->groupBy('record_type') as $table => $rows) {
                if (\Illuminate\Support\Facades\Schema::hasTable($table)) {
                    foreach ($rows->pluck('record_id')->chunk(500) as $ids) {
                        $deleted += DB::table($table)->whereIn('id', $ids->all())->delete();
                    }
                }
            }
            foreach (self::q($only)->where('kind', 'attr')->orderByDesc('id')->get() as $row) {
                if (class_exists($row->record_type) && ($m = $row->record_type::query()->find($row->record_id))) {
                    $m->forceFill([$row->setting_name => json_decode($row->original, true)['value'] ?? null])->saveQuietly();
                }
            }
            foreach (self::q($only)->where('kind', 'setting')->orderByDesc('id')->get() as $row) {
                if (class_exists($row->setting_class)) {
                    $settings = app($row->setting_class);
                    $settings->{$row->setting_name} = json_decode($row->original, true)['value'] ?? null;
                    $settings->save();
                }
            }
            self::q($only)->whereNotIn('id', $kept)->delete();
        } finally {
            self::$running = false;
        }

        $result = ['deleted' => $deleted, 'missing' => $missing, 'kept' => count($kept)];
        rescue(fn () => activity('system')->causedBy(auth()->user())->withProperties($result + ['group' => $only])->log($only ? "مسح المجموعة التجريبية {$only}" : 'مسح البيانات التجريبية'), report: false);

        return $result;
    }
}
