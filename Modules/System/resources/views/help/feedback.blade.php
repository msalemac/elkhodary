{{-- 👍👎 تحت الشرح في اللوحة (CLOSE-4) — الفتح بيتعد لما النافذة تظهر · ستايل inline --}}
@php($fbUrl = Route::has('help.feedback') ? route('help.feedback') : null)
@if ($fbUrl && ! empty($key))
    <div x-data="{ sent: null, send(t) { if (t !== 'view' && this.sent) return; fetch('{{ $fbUrl }}?' + new URLSearchParams({ k: @js($key), a: @js($audience ?? 'staff'), t }), { credentials: 'same-origin' }).catch(() => {}); if (t !== 'view') this.sent = t; } }"
         x-init="setTimeout(() => { if ($el.offsetParent) send('view') }, 450)"
         x-on:help-opened.window="if ($event.detail === @js($key)) send('view')"
         style="display:flex;align-items:center;gap:.5rem;justify-content:flex-end;font-size:.82rem;opacity:.85;border-top:1px solid rgba(127,127,127,.2);padding-top:.6rem">
        <span x-show="! sent">الشرح ده مفيد؟</span>
        <span x-show="sent" x-cloak>شكرًا ✓</span>
        <button type="button" x-show="! sent" x-on:click="send('up')" title="مفيد" style="background:none;border:1px solid rgba(127,127,127,.3);border-radius:.5rem;padding:.15rem .5rem;cursor:pointer">👍</button>
        <button type="button" x-show="! sent" x-on:click="send('down')" title="مش واضح" style="background:none;border:1px solid rgba(127,127,127,.3);border-radius:.5rem;padding:.15rem .5rem;cursor:pointer">👎</button>
    </div>
@endif
