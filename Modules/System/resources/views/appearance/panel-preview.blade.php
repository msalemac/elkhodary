{{-- معاينة شكل اللوحة في صفحة المظهر — بتتحدّث مع كل اختيار (inline styles عشان مالهاش علاقة بالـ CSS المحفوظ) --}}
@php
    use Modules\System\Support\Brand;
    use Modules\System\Support\Icons;

    $fs = ['sm' => 13, 'md' => 15, 'lg' => 16, 'xl' => 17][$size] ?? 15;
    [$r, $ri] = match ($radius) { 'sharp' => ['4px', '6px'], 'round' => ['16px', '9999px'], default => ['8px', '10px'] };
    $sh = fn (string $c) => match ($shadow) {
        'none' => 'none',
        'strong' => "0 7px 16px color-mix(in srgb, {$c} 45%, transparent)",
        default => "0 4px 10px color-mix(in srgb, {$c} 30%, transparent)",
    };
    $card = match ($shadow) { 'none' => 'none', 'strong' => '0 12px 28px rgb(16 24 40 / .12)', default => '0 4px 12px rgb(16 24 40 / .06)' };
    $sample = ['items' => ['package', 'lightning'], 'catalog' => ['tree-structure', 'tag'], 'content' => ['file-text'], 'settings' => ['palette'], 'system' => ['users-three']];
@endphp
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family={{ urlencode($font) }}:wght@400;700;800&display=swap">
<div style="font-family: '{{ $font }}', system-ui, sans-serif; font-size: {{ $fs }}px; display: flex; flex-direction: column; gap: 12px">
    <div style="background: #fff; border: 1px solid #E6E8EE; border-radius: {{ $r }}; padding: 10px; display: flex; flex-direction: column; gap: 2px; box-shadow: {{ $card }}; color: #1F2433">
        @foreach ($groups as $key => $g)
            @php
                $c = Brand::hex($colors[$key] ?? null, $g['color']);
            @endphp
            <div style="display: flex; align-items: center; gap: 8px; padding: 8px 8px 2px; font-size: .78em; font-weight: 800; color: color-mix(in srgb, {{ $c }} 78%, #000)">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: {{ $c }}"></span>{{ $g['label'] }}
            </div>
            @foreach ($sample[$key] ?? [$g['icon'] ?? 'circle'] as $i => $icon)
                @php
                    $comp = Icons::component($icon, $weight ?: 'duotone');
                    $shadowCss = $sh($c);
                    $tile = match ($style) {
                        'soft' => "background: color-mix(in srgb, {$c} 14%, transparent); color: {$c};",
                        'plain' => "background: transparent; color: {$c};",
                        default => "background: {$c}; color: #fff; box-shadow: {$shadowCss};",
                    };
                    $active = $loop->parent->first && $i === 0;
                @endphp
                <div style="display: flex; align-items: center; gap: 10px; padding: 5px 8px; border-radius: {{ $r }}; @if ($active) background: color-mix(in srgb, {{ $c }} 11%, transparent); font-weight: 700; @endif">
                    <span style="width: 32px; height: 32px; flex: none; border-radius: {{ $ri }}; display: grid; place-items: center; {{ $tile }}">
                        @if ($comp)
                            @svg($comp, '', ['style' => 'width:18px;height:18px'])
                        @endif
                    </span>
                    <span>{{ $g['label'] }}{{ $i ? ' ' . ($i + 1) : '' }}</span>
                </div>
            @endforeach
        @endforeach
    </div>
    <div style="background: #fff; border: 1px solid #E6E8EE; border-radius: {{ $r }}; padding: 14px; box-shadow: {{ $card }}; color: #1F2433; display: flex; flex-direction: column; gap: 8px">
        <strong style="font-size: 1.1em">كارت في اللوحة</strong>
        <span style="color: #5B6275; font-size: .9em">الحواف والظلال وحجم الخط بيتطبّقوا على كل الأقسام والجداول.</span>
    </div>
</div>
