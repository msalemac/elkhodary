<?php

namespace Modules\Catalog\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * FIX-86: صور/فيديو الأصناف اللي اترفعت من اللوحة على التخزين الخاص (local) ← العام (public).
 * من غيرها الموقع بيدّي 404 للصورة (اللوحة كانت شايفاها). بيعرض بس من غير --yes.
 */
class MediaToPublicCommand extends Command
{
    protected $signature = 'media:to-public {--yes : نفّذ (من غيرها بيعرض بس)}';

    protected $description = 'نقل صور الأصناف من التخزين الخاص للعام (اللي مش ظاهرة في الموقع)';

    public function handle(): int
    {
        $rows = Media::query()->where('model_type', \Modules\Catalog\Models\Item::class)
            ->where(fn ($q) => $q->where('disk', '!=', 'public')->orWhere('conversions_disk', '!=', 'public'))->orderBy('id')->get();
        if ($rows->isEmpty()) {
            $this->info('✔ كل صور الأصناف على التخزين العام.');

            return self::SUCCESS;
        }
        $this->table(['#', 'الصنف', 'الملف', 'مكانه'], $rows->map(fn (Media $m) => [$m->id, $m->model_id, $m->file_name, $m->disk])->all());
        if (! $this->option('yes')) {
            $this->warn('ده عرض بس — للتنفيذ: php artisan media:to-public --yes');

            return self::SUCCESS;
        }
        $dst = Storage::disk('public');
        $moved = $missing = 0;
        foreach ($rows as $m) {
            $dir = (string) $m->getKey();   // PathGenerator الافتراضي: {id}/ و {id}/conversions/
            $found = false;
            foreach (array_unique([$m->disk, $m->conversions_disk]) as $diskName) {
                if ($diskName === 'public' || ! config("filesystems.disks.{$diskName}")) {
                    continue;
                }
                $src = Storage::disk($diskName);
                foreach ($src->allFiles($dir) as $file) {
                    $dst->put($file, $src->get($file));   // نسخ الأول — المسح بعد ما الكل يتنسخ
                    $found = true;
                }
            }
            if (! $found && ! $dst->exists($dir . '/' . $m->file_name)) {
                $missing++;
                $this->warn("⚠ #{$m->id}: الملف مش موجود في أي مكان — ارفع الصورة تاني من الصنف.");

                continue;
            }
            $old = [$m->disk, $m->conversions_disk];
            $m->forceFill(['disk' => 'public', 'conversions_disk' => 'public'])->save();
            foreach (array_unique($old) as $diskName) {
                if ($diskName !== 'public' && config("filesystems.disks.{$diskName}")) {
                    Storage::disk($diskName)->deleteDirectory($dir);
                }
            }
            $moved++;
        }
        $this->info("✔ اتنقل {$moved}" . ($missing ? " · ⚠ {$missing} ناقص" : '') . ' — بعدها: php artisan media-library:regenerate --only-missing');

        return self::SUCCESS;
    }
}
