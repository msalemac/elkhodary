{{-- 🧱 بلوك الفريق (S-3) — من "فريق العمل" في اللوحة --}}
@php($team = \Modules\Services\Models\TeamMember::query()->visible()->when(filled($d['limit'] ?? null), fn ($q) => $q->limit((int) $d['limit']))->get())
@if ($team->isNotEmpty())
    <div class="bk-team">
        <h3 class="bk-h3">{{ $d['title'] ?: t('blocks.team', 'فريقنا') }}</h3>
        <div class="bk-team-grid">
            @foreach ($team as $m)
                <div class="bk-member">
                    @if ($m->photo)<img src="{{ \Modules\Content\Support\Blocks::storageUrl($m->photo) }}" @imgsize(\Modules\Content\Support\Blocks::storageUrl($m->photo)) alt="{{ $m->name }}" loading="lazy">@else<span class="bk-av">{{ mb_substr($m->name, 0, 1) }}</span>@endif
                    <b>{{ $m->name }}</b>
                    @if ($m->role)<span class="note">{{ $m->role }}@if ($m->years) · {{ $m->years }} {{ t('blocks.years', 'سنة خبرة') }}@endif</span>@endif
                    @if ($m->bio)<p>{{ $m->bio }}</p>@endif
                </div>
            @endforeach
        </div>
    </div>
@endif
