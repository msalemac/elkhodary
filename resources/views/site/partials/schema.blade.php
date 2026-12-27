{{-- 🧩 بيانات المحل لجوجل (STEP 20): JSON-LD LocalBusiness — كله من الهوية والتواصل والسيو · تتقفل من السيو والتتبع --}}
@php
    $seo = $site['seo'] ?? null;
    $schema = null;
    if ($seo && ($seo->schema_enabled ?? false)) {
        $c = $site['contact'];
        $days = array_map('ucfirst', array_flip(\Modules\System\Support\Site::DAYS));   // السبت ← Saturday
        $to24 = function (?string $t) {   // "9:30 م" ← "21:30"
            if (! $t || ! preg_match('/(\d{1,2}):(\d{2})\s*(ص|م)?/u', $t, $m)) {
                return null;
            }
            $h = (int) $m[1] % 12 + (($m[3] ?? '') === 'م' ? 12 : 0);

            return sprintf('%02d:%s', $h, $m[2]);
        };
        $hours = collect($c['hours']['list'] ?? [])->filter(fn ($d) => $d['open'] && isset($days[$d['day']]))
            ->map(fn ($d) => ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $days[$d['day']], 'opens' => $to24($d['from']), 'closes' => $to24($d['to'])])->values()->all();
        $schema = array_filter([
            '@' . 'context' => 'https://schema.org',
            '@type' => $seo->business_type ?: 'TireShop',
            '@id' => url('/') . '#business',
            'name' => $site['name'],
            'description' => $seo->default_description ?: ($site['description'] ?? null),
            'url' => url('/'),
            'logo' => $site['logo'] ?? null,
            'image' => $site['og_image'] ?? ($site['logo'] ?? null),
            'telephone' => $c['phones'][0]['number'] ?? null,
            'address' => $c['address'] ? ['@type' => 'PostalAddress', 'streetAddress' => $c['address'], 'addressLocality' => 'الإسماعيلية', 'addressCountry' => 'EG'] : null,
            'geo' => ($seo->geo_lat && $seo->geo_lng) ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $seo->geo_lat, 'longitude' => (float) $seo->geo_lng] : null,
            'hasMap' => $c['map_url'] ?? null,
            'openingHoursSpecification' => $hours ?: null,
            'sameAs' => array_values(array_map(fn ($l) => $l['url'], $site['social'] ?? [])) ?: null,
        ]);
    }
@endphp
@if ($schema)
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endif
@stack('schema')
{{-- SEO-1: JSON-LD إضافي من السيو ← Schema إضافي (كل الصفحات / الرئيسية / رابط معيّن) --}}
@foreach (($seo->extra_schema ?? []) as $x)
    @php
        $here = '/' . trim(request()->path(), '/');
        $match = match ($x['where'] ?? 'all') {
            'home' => $here === '/',
            'path' => filled($x['path'] ?? null) && fnmatch('/' . trim((string) $x['path'], '/'), $here),
            default => true,
        };
        $json = $match ? json_decode((string) ($x['json'] ?? ''), true) : null;
    @endphp
    @if (is_array($json))<script type="application/ld+json">{!! json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>@endif
@endforeach
