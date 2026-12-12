<?php

namespace Modules\Catalog\Support\Fitment;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Catalog\Models\Car;
use Modules\Catalog\Models\CarMake;
use Modules\Catalog\Settings\FitmentSettings;
use RuntimeException;

/**
 * 🔄 استيراد بيانات العربيات من ANKUSI Wheel Fitment Dataset (CC BY 4.0) — STEP 23 (01 §9.8، 02 §28).
 *
 * الأعمدة: make, model, year, chassis_code, bolt_pattern, center_bore_mm, center_bore_rear_mm, lug_count,
 *          oe_wheel, flush_wheel, max_wheel, source_url   (year = 2025 أو 2016-2020)
 *
 * القواعد:
 *  - plan() = ملخص قبل التنفيذ (هيتضاف · هيتحدث · مقفول 🔒 هيتخطّى · زي ما هو) — ما بيغيّرش حاجة.
 *  - apply() = نسخة من جدول العربيات (JSON) ← التحديث. السطر المقفول 🔒 (أي تعديل يدوي) عمره ما بيتلمس.
 *  - مفيش مسح: لو عربية اختفت من المصدر بتفضل عندنا.
 *  - بيشتغل من غير exec/proc_open (Http + fgetcsv بس).
 */
final class Ankusi
{
    public const URL = 'https://ankusiwheels.com/wp-content/uploads/dataset/ankusi-wheel-fitment.csv';

    public const CREDIT = 'Wheel fitment data: ANKUSI Wheel Fitment Dataset (CC BY 4.0)';

    public const CREDIT_URL = 'https://ankusiwheels.com/wheel-fitment-dataset/';

    private const DIR = 'fitment';

    /** الحقول اللي المصدر بيحدّثها (الباقي يدوي: الكاوتش والصواميل والحساسات والفئة…) */
    private const FIELDS = ['model', 'year_from', 'year_to', 'chassis_code', 'bolt_pattern', 'lug_count', 'center_bore',
        'center_bore_rear', 'oe_wheels', 'flush_wheel', 'max_wheel', 'offset_min', 'offset_max', 'rim_sizes', 'source_url'];

    /** تنزيل الملف (أو ملف محلي) ← المسار · بيتخزّن يوم عشان الملخص والتنفيذ يبقوا على نفس النسخة */
    public static function fetch(?string $file = null, bool $fresh = false): string
    {
        if ($file) {
            if (! is_file($file)) {
                throw new RuntimeException("الملف مش موجود: {$file}");
            }

            return $file;
        }
        $disk = Storage::disk('local');
        $path = self::DIR . '/ankusi.csv';
        if (! $fresh && $disk->exists($path) && $disk->lastModified($path) > now()->subDay()->getTimestamp()) {
            return $disk->path($path);
        }
        $disk->makeDirectory(self::DIR);
        $tmp = $disk->path($path . '.part');
        $res = Http::timeout(120)->withOptions(['sink' => $tmp])->get(self::URL);
        if (! $res->successful() || filesize($tmp) < 100_000) {
            @unlink($tmp);
            throw new RuntimeException('مش قادر أنزّل بيانات ANKUSI (HTTP ' . $res->status() . ') — جرّب تاني، أو نزّل الملف وارفعه بـ --file');
        }
        rename($tmp, $disk->path($path));

        return $disk->path($path);
    }

    /** قراية الملف ← سطور جاهزة للجدول (المفتاح = external_key) */
    public static function read(string $path): array
    {
        $h = fopen($path, 'r');
        if (! $h) {
            throw new RuntimeException('مش قادر أفتح الملف');
        }
        $head = fgetcsv($h, escape: '\\');
        if (! $head) {
            throw new RuntimeException('الملف فاضي');
        }
        $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $head[0]);   // BOM
        $head = array_map(fn ($c) => strtolower(trim((string) $c)), $head);
        foreach (['make', 'model', 'year', 'bolt_pattern'] as $need) {
            if (! in_array($need, $head, true)) {
                throw new RuntimeException("العمود {$need} مش موجود — شكل الملف اتغيّر؟");
            }
        }

        $rows = [];
        while (($line = fgetcsv($h, escape: '\\')) !== false) {
            if (count($line) < count($head)) {
                continue;
            }
            $r = array_combine($head, array_slice($line, 0, count($head)));
            $row = self::map($r);
            if ($row) {
                $rows[$row['external_key']] = $row;
            }
        }
        fclose($h);

        return $rows;
    }

    private static function map(array $r): ?array
    {
        $make = trim((string) ($r['make'] ?? ''));
        $model = trim((string) ($r['model'] ?? ''));
        if ($make === '' || $model === '') {
            return null;
        }
        // "BMW 3 Series G20" ← "3 Series G20"
        $short = Str::startsWith(Str::lower($model), Str::lower($make) . ' ') ? trim(mb_substr($model, mb_strlen($make) + 1)) : $model;

        [$from, $to] = self::years((string) ($r['year'] ?? ''));
        if (! $from) {
            return null;
        }
        $wheels = [];
        foreach (['oe_wheel', 'flush_wheel', 'max_wheel'] as $k) {
            $wheels[$k] = self::wheels((string) ($r[$k] ?? ''));
        }
        $all = array_merge(...array_values($wheels));
        $ets = array_values(array_filter(array_column($all, 'et'), fn ($x) => $x !== null));
        $ds = array_values(array_unique(array_filter(array_column($all, 'd'))));
        sort($ds);

        $pcd = self::pcd((string) ($r['bolt_pattern'] ?? ''));

        return [
            'external_key' => sha1(implode('|', [$make, $model, $r['year'] ?? '', $r['chassis_code'] ?? ''])),
            'make' => $make,
            'model' => mb_substr($short, 0, 120),
            'year_from' => $from,
            'year_to' => $to,
            'chassis_code' => self::nz($r['chassis_code'] ?? null, 40),
            'bolt_pattern' => $pcd,
            'lug_count' => is_numeric($r['lug_count'] ?? null) ? (int) $r['lug_count'] : ($pcd ? (int) explode('x', $pcd)[0] : null),
            'center_bore' => is_numeric($r['center_bore_mm'] ?? null) ? round((float) $r['center_bore_mm'], 1) : null,
            'center_bore_rear' => is_numeric($r['center_bore_rear_mm'] ?? null) ? round((float) $r['center_bore_rear_mm'], 1) : null,
            'oe_wheels' => $wheels['oe_wheel'] ?: null,
            'flush_wheel' => self::nz($r['flush_wheel'] ?? null, 60),
            'max_wheel' => self::nz($r['max_wheel'] ?? null, 60),
            'offset_min' => $ets ? min($ets) : null,
            'offset_max' => $ets ? max($ets) : null,
            'rim_sizes' => $ds ? range((int) min($ds), (int) max($ds)) : null,
            'source_url' => self::nz($r['source_url'] ?? null, 300),
        ];
    }

    /** "2016-2020" ← [2016, 2020] · "2025" ← [2025, 2025] · "2019-" / "2019-present" ← [2019, null] */
    public static function years(string $y): array
    {
        if (! preg_match('/(19|20)\d{2}/', $y, $a)) {
            return [null, null];
        }
        $from = (int) $a[0];
        if (preg_match('/(?:19|20)\d{2}\s*[-–]\s*((?:19|20)\d{2})/', $y, $b)) {
            return [$from, max($from, (int) $b[1])];
        }

        return [$from, preg_match('/[-–]\s*(present|now|)$/i', trim($y)) ? null : $from];
    }

    /** "17x7.5J ET45 / 18x8J ET40" ← [{d:17,w:7.5,et:45}, …] */
    public static function wheels(string $s): array
    {
        preg_match_all('/(\d{2}(?:\.\d)?)\s*[xX×]\s*(\d{1,2}(?:\.\d+)?)\s*J?\s*(?:ET\s*(-?\d{1,3}))?/', $s, $m, PREG_SET_ORDER);

        return array_map(fn ($x) => ['d' => (float) $x[1] == (int) $x[1] ? (int) $x[1] : (float) $x[1], 'w' => (float) $x[2],
            'et' => isset($x[3]) && $x[3] !== '' ? (int) $x[3] : null], $m);
    }

    public static function pcd(string $s): ?string
    {
        if (! preg_match('/(\d{1,2})\s*[xX×]\s*(\d{2,3}(?:\.\d+)?)/', $s, $m)) {
            return null;
        }
        $d = str_contains($m[2], '.') ? rtrim(rtrim($m[2], '0'), '.') : $m[2];   // 120.0 ← 120 · 114.30 ← 114.3 · 100 يفضل 100

        return ((int) $m[1]) . 'x' . $d;
    }

    private static function nz(mixed $v, int $max): ?string
    {
        $v = trim((string) $v);

        return $v === '' ? null : mb_substr($v, 0, $max);
    }

    /** الملخص قبل التنفيذ — ما بيغيّرش حاجة */
    public static function plan(array $rows): array
    {
        $existing = Car::query()->whereNotNull('external_key')->get(array_merge(['id', 'external_key', 'is_locked'], self::FIELDS))->keyBy('external_key');
        $out = ['total' => count($rows), 'added' => 0, 'updated' => 0, 'locked' => 0, 'same' => 0, 'makes_new' => 0];
        $makes = CarMake::query()->pluck('name')->flip();
        $newMakes = [];
        foreach ($rows as $key => $row) {
            if (! isset($makes[$row['make']])) {
                $newMakes[$row['make']] = true;
            }
            $car = $existing[$key] ?? null;
            if (! $car) {
                $out['added']++;
            } elseif ($car->is_locked) {
                $out['locked']++;
            } elseif (self::changed($car, $row)) {
                $out['updated']++;
            } else {
                $out['same']++;
            }
        }
        $out['makes_new'] = count($newMakes);

        return $out;
    }

    private static function changed(Car $car, array $row): bool
    {
        foreach (self::FIELDS as $f) {
            $a = $car->{$f};
            $b = $row[$f];
            if (is_array($a) || is_array($b)) {
                if (json_encode($a) !== json_encode($b)) {
                    return true;
                }
            } elseif ((string) $a !== (string) $b && ! (is_numeric($a) && is_numeric($b) && (float) $a === (float) $b)) {
                return true;
            }
        }

        return false;
    }

    /** التنفيذ: نسخة ← تحديث (المقفول 🔒 بيتخطّى) ← تسجيل في الإعدادات */
    public static function apply(array $rows, string $sourcePath): array
    {
        @set_time_limit(600);
        $backup = self::backup();
        $plan = self::plan($rows);
        $existing = Car::query()->whereNotNull('external_key')->get(array_merge(['id', 'external_key', 'is_locked'], self::FIELDS))->keyBy('external_key');
        $makeIds = [];
        $now = now();
        $insert = [];

        DB::transaction(function () use ($rows, $existing, &$makeIds, &$insert, $now) {
            foreach ($rows as $key => $row) {
                $makeIds[$row['make']] ??= CarMake::fromSource($row['make'])->id;
                $data = array_intersect_key($row, array_flip(self::FIELDS));
                $car = $existing[$key] ?? null;
                if ($car) {
                    if (! $car->is_locked && self::changed($car, $row)) {
                        Car::query()->whereKey($car->id)->update(self::encode($data) + ['updated_at' => $now]);
                    }

                    continue;
                }
                $insert[] = self::encode($data) + ['car_make_id' => $makeIds[$row['make']], 'external_key' => $key,
                    'source' => 'ankusi', 'is_locked' => false, 'created_at' => $now, 'updated_at' => $now];
                if (count($insert) >= 500) {
                    DB::table('cars')->insert($insert);
                    $insert = [];
                }
            }
            if ($insert) {
                DB::table('cars')->insert($insert);
            }
        });

        rescue(function () use ($plan, $sourcePath) {
            $s = app(FitmentSettings::class);
            $s->last_import_at = now()->toDateTimeString();
            $s->last_import_version = substr(sha1_file($sourcePath) ?: '', 0, 12);
            $s->last_import_summary = $plan;
            $s->update_available = false;   // STEP 24: الشارة بتختفي بعد التحديث
            $s->save();
        }, report: true);

        return $plan + ['backup' => $backup];
    }

    private static function encode(array $data): array
    {
        foreach (['oe_wheels', 'rim_sizes'] as $j) {
            if (array_key_exists($j, $data)) {
                $data[$j] = $data[$j] === null ? null : json_encode($data[$j]);
            }
        }

        return $data;
    }

    /** نسخة من جدول العربيات قبل أي تحديث (JSON) — آخر 5 بس */
    public static function backup(): string
    {
        $disk = Storage::disk('local');
        $dir = self::DIR . '/backups';
        $disk->makeDirectory($dir);
        $file = $dir . '/cars-' . now()->format('Ymd-His') . '.json';
        $data = ['makes' => DB::table('car_makes')->get(), 'cars' => DB::table('cars')->get()];
        $disk->put($file, json_encode($data, JSON_UNESCAPED_UNICODE));
        collect($disk->files($dir))->sort()->reverse()->slice(5)->each(fn ($f) => $disk->delete($f));

        return $file;
    }

    public static function backups(): array
    {
        return collect(Storage::disk('local')->files(self::DIR . '/backups'))->sort()->reverse()->values()->all();
    }

    /** الرجوع لنسخة (الأحدث لو مفيش اسم) — بيرجّع الماركات والعربيات زي ما كانوا */
    public static function restore(?string $file = null): array
    {
        $file ??= self::backups()[0] ?? null;
        $disk = Storage::disk('local');
        if (! $file || ! $disk->exists($file)) {
            throw new RuntimeException('مفيش نسخة للرجوع ليها');
        }
        $data = json_decode($disk->get($file), true);
        if (! is_array($data) || ! isset($data['cars'], $data['makes'])) {
            throw new RuntimeException('النسخة بايظة');
        }
        DB::transaction(function () use ($data) {
            DB::table('cars')->delete();
            DB::table('car_makes')->delete();
            foreach (array_chunk($data['makes'], 500) as $chunk) {
                DB::table('car_makes')->insert($chunk);
            }
            foreach (array_chunk($data['cars'], 500) as $chunk) {
                DB::table('cars')->insert($chunk);
            }
        });

        return ['file' => $file, 'makes' => count($data['makes']), 'cars' => count($data['cars'])];
    }
}
