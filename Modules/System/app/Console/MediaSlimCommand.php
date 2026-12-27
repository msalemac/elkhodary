<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\System\Support\ImageSlim;

/**
 * FIX-91: تصغير صور الواجهة اللي اترفعت قبل التحديث (الجديدة بتتصغّر لوحدها وقت الرفع).
 * من غير --yes بيعرض بس (الحجم قبل/بعد). الأصل بيتنقل لـ storage/app/slim-backup/<التاريخ>/ — مش بيتمسح.
 * لو نفس الملف مستخدم في مكان تاني (إعداد/بوكس/صفحة) ← الأصل بيفضل مكانه عشان ما يتكسرش.
 */
class MediaSlimCommand extends Command
{
    protected $signature = 'media:slim {--yes : نفّذ (من غيرها بيعرض بس)}';

    protected $description = 'تصغير صور اللوجو والأقسام والخدمات والفريق والإعلانات والماركات والعروض القديمة';

    /** [جدول, عمود, عرض, ارتفاع] — نفس مقاسات ->slim() في اللوحة */
    public const TARGETS = [
        ['categories', 'image', 800, 800],
        ['services', 'image', 1600, 1200],
        ['team_members', 'photo', 480, 480],
        ['ad_slots', 'image', 1600, 800],
        ['ad_slots', 'image_mobile', 900, 900],
        ['brands', 'logo', 400, 200],
        ['offers', 'image', 1200, 1200],
    ];

    public const LOGOS = ['general.logo_light', 'general.logo_dark'];

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $go = (bool) $this->option('yes');
        $backup = 'slim-backup/' . now()->format('Y-m-d_His');
        $rows = [];
        $before = $after = 0;
        $done = [];   // نفس الملف في مكانين (لوجو فاتح وغامق) ← يتصغّر مرة واحدة

        $handle = function (string $path, int $w, int $h, callable $save, string $where) use ($disk, $go, $backup, &$rows, &$before, &$after, &$done) {
            if (isset($done[$path])) {
                if ($done[$path] !== $path) {
                    $save($done[$path]);
                }

                return;
            }
            if (! $disk->exists($path)) {
                return;
            }
            $old = (string) $disk->get($path);
            $res = ImageSlim::process($old, $w, $h, strtolower(pathinfo($path, PATHINFO_EXTENSION)));
            if ($res === null) {
                return;
            }
            $before += strlen($old);
            $after += strlen($res[0]);
            $rows[] = [$where, $path, self::kb(strlen($old)), self::kb(strlen($res[0]))];
            if (! $go) {
                $done[$path] = $path;

                return;
            }
            $shared = $this->usedElsewhere($path, $where);
            Storage::disk('local')->put($backup . '/' . $path, $old);   // نسخة احتياطي من الأصل
            $new = ImageSlim::shrink($disk, $path, $w, $h, deleteOriginal: ! $shared);
            $done[$path] = $new ?: $path;
            if ($new && $new !== $path) {
                $save($new);
            }
        };

        foreach (self::TARGETS as [$table, $col, $w, $h]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $col)) {
                continue;
            }
            DB::table($table)->whereNotNull($col)->where($col, '!=', '')->orderBy('id')->get(['id', $col])
                ->each(fn ($r) => $handle($r->{$col}, $w, $h, fn ($new) => DB::table($table)->where('id', $r->id)->update([$col => $new]), "{$table}.{$col} #{$r->id}"));
        }
        foreach (self::LOGOS as $key) {
            [$group, $name] = explode('.', $key);
            $row = DB::table('settings')->where('group', $group)->where('name', $name)->first();
            $path = $row ? json_decode($row->payload, true) : null;
            if (is_string($path) && $path !== '') {
                $handle($path, 600, 300, fn ($new) => DB::table('settings')->where('id', $row->id)->update(['payload' => json_encode($new)]), $key);
            }
        }

        if (! $rows) {
            $this->info('✔ مفيش صور محتاجة تصغير.');

            return self::SUCCESS;
        }
        $this->table(['المكان', 'الملف', 'قبل', 'بعد'], $rows);
        $this->line('الإجمالي: ' . self::kb($before) . ' ← ' . self::kb($after));
        if (! $go) {
            $this->warn('ده عرض بس — للتنفيذ: php artisan media:slim --yes');

            return self::SUCCESS;
        }
        rescue(fn () => \Modules\System\Support\Site::flush(), null, false);
        $this->info('✔ اتصغّرت ' . count($rows) . ' صورة · الأصل محفوظ في storage/app/' . $backup);

        return self::SUCCESS;
    }

    /** الملف ده مكتوب في أي إعداد/بوكس/صفحة تانية؟ */
    private function usedElsewhere(string $path, string $where): bool
    {
        $like = '%' . str_replace(['\\', '%', '_', '/'], ['\\\\', '\%', '\_', '\\\\/'], $path) . '%';
        $plain = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $path) . '%';
        foreach (['settings' => ['payload'], 'home_boxes' => null, 'pages' => null] as $table => $cols) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $cols ??= array_values(array_filter(Schema::getColumnListing($table), fn ($c) => in_array(Schema::getColumnType($table, $c), ['text', 'longtext', 'mediumtext', 'json', 'string', 'varchar'], true)));
            $q = DB::table($table)->where(function ($q) use ($cols, $like, $plain) {
                foreach ($cols as $c) {
                    $q->orWhere($c, 'like', $plain)->orWhere($c, 'like', $like);
                }
            });
            if ($table === 'settings' && str_starts_with($where, 'general.')) {
                [, $name] = explode('.', $where);
                $q->where(fn ($x) => $x->where('group', '!=', 'general')->orWhere('name', '!=', $name));
            }
            if ($q->exists()) {
                return true;
            }
        }

        return false;
    }

    private static function kb(int $b): string
    {
        return number_format($b / 1024, 1) . ' KB';
    }
}
