{{-- 🛞 بوكس "اختار لعربيتك" في الرئيسية (STEP 25 — 01 §12: مكان بوكس البحث القديم) --}}
<div class="{{ $inline ? '' : 'wrap' }}" style="{{ $inline ? '' : 'margin-top:-34px;position:relative;z-index:2' }}">
    @include('site.fitment.box', ['makes' => $d['makes'], 'tabs' => $d['tabs'], 'title' => $box->opt('title')])
</div>
