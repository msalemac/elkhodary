<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;

/** ▶ videos:youtube-sync (H-1) — كل 6 ساعات: آخر فيديوهات القناة (لو "يوتيوب أوتوماتيك" مفعّل) */
class YouTubeSyncCommand extends Command
{
    protected $signature = 'videos:youtube-sync';

    protected $description = 'آخر فيديوهات يوتيوب (RSS) + إنستجرام وتيك توك (V-3) لو مفعّلين';

    public function handle(): int
    {
        foreach (\Modules\System\Support\SocialFeeds::syncAll() as $p => $r) {   // V-3: نفس الأمر ونفس الـ cron
            $r['ok'] ? $this->info("✔ {$p}: " . $r['msg']) : $this->warn("• {$p}: " . $r['msg']);
        }

        return self::SUCCESS;
    }
}
