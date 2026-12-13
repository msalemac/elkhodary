<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Modules\System\Support\YouTubeFeed;

/** ▶ videos:youtube-sync (H-1) — كل 6 ساعات: آخر فيديوهات القناة (لو "يوتيوب أوتوماتيك" مفعّل) */
class YouTubeSyncCommand extends Command
{
    protected $signature = 'videos:youtube-sync';

    protected $description = 'آخر فيديوهات قناة يوتيوب (RSS)';

    public function handle(): int
    {
        $r = YouTubeFeed::sync();
        $r['ok'] ? $this->info('✔ ' . $r['msg']) : $this->warn('• ' . $r['msg']);

        return self::SUCCESS;
    }
}
