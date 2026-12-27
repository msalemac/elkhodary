{{-- FIX-69: صندوق "اختار لعربيتك" فوق محتوى الصفحة (top) أو زرار عائم بيفتحه في نافذة (float) — الأماكن من اللوحة --}}
@php
    use Modules\Catalog\Support\Fitment\Widget;
    $fwMode = $mode ?? 'top';
    $fwShow = $fwMode === 'float' ? Widget::float() : Widget::top($place ?? null);
    $fwData = $fwShow ? Widget::data() : null;
@endphp
@if ($fwData)
    @if ($fwMode === 'float')
        <button type="button" class="fw-fab" data-fw-open aria-haspopup="dialog" aria-label="{{ t('fit.box.title', 'اختار لعربيتك') }}" style="--fw-ic:{{ $fwData['icon'] }}px">
            <x-site-icon name="steering-wheel" weight="fill" /><span>{{ t('fit.box.title', 'اختار لعربيتك') }}</span>
        </button>
        <dialog class="fw-dialog" data-fw-dialog aria-label="{{ t('fit.box.title', 'اختار لعربيتك') }}">
            <button type="button" class="fw-close" data-fw-close aria-label="{{ t('store.close', 'اقفل') }}"><x-site-icon name="x" /></button>
            @include('site.fitment.box', ['makes' => $fwData['makes'], 'tabs' => $fwData['tabs'], 'title' => null])
        </dialog>
    @else
        <section class="fw-top"><div class="wrap">@include('site.fitment.box', ['makes' => $fwData['makes'], 'tabs' => $fwData['tabs'], 'title' => null])</div></section>
    @endif
@endif
