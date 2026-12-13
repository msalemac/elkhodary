{{-- زرار وضع التدريب في شريط اللوحة (render hook) — ستايل inline --}}
@php($on = \Modules\System\Support\Training::active())
<form method="POST" action="{{ route('system.training.toggle') }}" style="display:inline-flex;margin-inline:.5rem">
    @csrf
    <button type="submit" title="{{ $on ? 'اقفل وضع التدريب' : (\Modules\System\Support\Help::get('system.training')['short'] ?? 'شغّل وضع التدريب (اتمرّن من غير ما تأثر على البيانات الحقيقية)') }}"
            style="display:inline-flex;align-items:center;gap:.35rem;padding:.35rem .8rem;border-radius:999px;font-size:.8rem;font-weight:700;cursor:pointer;border:1px solid {{ $on ? '#f59e0b' : 'rgba(127,127,127,.35)' }};background:{{ $on ? '#f59e0b' : 'transparent' }};color:{{ $on ? '#111' : 'inherit' }}">
        🎓 {{ $on ? 'وضع التدريب: شغّال' : 'تدريب' }}
    </button>
</form>
