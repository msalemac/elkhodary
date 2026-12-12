<?php

namespace Modules\System\Http\Controllers;

use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;
use Modules\System\Settings\StoreSettings;
use Modules\System\Support\Site;

/**
 * 📲 التطبيق (PWA — STEP 21b-2، الملف 01 §25.4):
 *   /manifest.webmanifest · /sw.js (لازم من الجذر عشان يغطي الموقع كله) · /offline · /pwa/icon-{192|512}.png
 * الإعدادات من المظهر ← الموقع والتطبيق. مقفول ← 404.
 */
class PwaController
{
    private function settings(): StoreSettings
    {
        $s = rescue(fn () => app(StoreSettings::class), null, false);
        abort_unless($s && $s->pwa_enabled, 404);

        return $s;
    }

    public function manifest()
    {
        $s = $this->settings();
        $site = Site::data();
        $name = $s->pwa_name ?: $site['name'];

        return response()->json([
            'id' => '/',
            'name' => $name,
            'short_name' => $s->pwa_short_name ?: mb_substr($name, 0, 12),
            'description' => $site['description'] ?? null,
            'lang' => 'ar',
            'dir' => 'rtl',
            'start_url' => '/?source=pwa',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'any',
            'theme_color' => $s->pwa_theme_color,
            'background_color' => $s->pwa_background_color,
            'icons' => [
                ['src' => route('pwa.icon', 192), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => route('pwa.icon', 512), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => route('pwa.icon', 512), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600'],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** service worker: الصفحات من النت الأول، ولو النت فاصل ← آخر نسخة أو صفحة "مفيش نت". اللوحة والفورمات ما بتتلمسش */
    public function serviceWorker()
    {
        $this->settings();
        $admin = '/' . trim((string) rescue(fn () => Filament::getPanel('admin')->getPath(), 'admin', false), '/');
        $version = 'elk-' . substr(md5(@filemtime(public_path('css/store.css')) . @filemtime(public_path('js/store.js')) . '2'), 0, 8);
        $offline = route('pwa.offline', [], false);
        $assets = json_encode(['/css/store.css', '/js/store.js', $offline], JSON_UNESCAPED_SLASHES);
        $skip = json_encode([$admin, '/livewire', '/inquiry', '/notify-me', '/sw.js'], JSON_UNESCAPED_SLASHES);

        $js = <<<JS
const V = '{$version}', OFFLINE = '{$offline}', ASSETS = {$assets}, SKIP = {$skip};
self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(V).then((c) => c.addAll(ASSETS)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (e) => {
    e.waitUntil(caches.keys().then((ks) => Promise.all(ks.filter((k) => k !== V).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', (e) => {
    const r = e.request, u = new URL(r.url);
    if (r.method !== 'GET' || u.origin !== location.origin || SKIP.some((p) => u.pathname.startsWith(p))) return;
    if (r.mode === 'navigate') {
        e.respondWith(fetch(r).then((res) => {
            if (res.ok && !u.search) { const copy = res.clone(); caches.open(V).then((c) => c.put(r, copy)); }
            return res;
        }).catch(() => caches.match(r).then((hit) => hit || caches.match(OFFLINE))));
        return;
    }
    if (/\\.(css|js|woff2?|png|jpe?g|webp|svg|ico)$/.test(u.pathname)) {
        e.respondWith(caches.match(r).then((hit) => hit || fetch(r).then((res) => {
            if (res.ok && (u.pathname.startsWith('/css/') || u.pathname.startsWith('/js/') || u.pathname.startsWith('/pwa/'))) {
                const copy = res.clone(); caches.open(V).then((c) => c.put(r, copy));
            }
            return res;
        })));
    }
});
JS;

        return response($js, 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Service-Worker-Allowed' => '/',
            'Cache-Control' => 'no-cache',
        ]);
    }

    public function offline()
    {
        $this->settings();

        return view('site.offline');
    }

    /** الأيقونة بالمقاس: من أيقونة التطبيق (أو الـ favicon/اللوجو) — بتتعمل مرة وتتخزن في storage/app/public/pwa */
    public function icon(int $size)
    {
        $s = $this->settings();
        abort_unless(in_array($size, [192, 512], true), 404);
        $disk = Storage::disk('public');
        $target = "pwa/icon-{$size}.png";

        if (! $disk->exists($target)) {
            $g = rescue(fn () => app(\Modules\System\Settings\GeneralSettings::class), null, false);
            $source = collect([$s->pwa_icon, $g?->favicon, $g?->logo_light])->first(fn ($p) => $p && $disk->exists($p));
            abort_unless($source, 404);
            $made = function_exists('imagecreatefromstring') ? self::resize($disk->get($source), $size) : null;
            $disk->put($target, $made ?? $disk->get($source));
        }

        return response($disk->get($target), 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=86400']);
    }

    /** مربع شفاف بالمقاس والصورة في النص (من غير ما تتمط) */
    private static function resize(string $bytes, int $size): ?string
    {
        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            return null;
        }
        [$w, $h] = [imagesx($src), imagesy($src)];
        $scale = min($size / $w, $size / $h);
        [$nw, $nh] = [(int) round($w * $scale), (int) round($h * $scale)];
        $dst = imagecreatetruecolor($size, $size);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, (int) (($size - $nw) / 2), (int) (($size - $nh) / 2), 0, 0, $nw, $nh, $w, $h);
        ob_start();
        imagepng($dst, null, 6);
        $out = ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);

        return $out ?: null;
    }
}
