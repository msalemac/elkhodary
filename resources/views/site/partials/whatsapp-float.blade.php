@php($wa = $site['contact']['whatsapp'][0])
<a href="{{ $wa['link'] }}" target="_blank" rel="noopener"
   class="fixed bottom-20 left-4 z-40 inline-flex h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-lg hover:scale-105 transition md:bottom-6 md:left-6"
   aria-label="{{ t('whatsapp.float', 'كلّمنا واتساب') }}" title="{{ t('whatsapp.float', 'كلّمنا واتساب') }}">
    @svg('si-whatsapp', 'h-7 w-7 fill-current')
</a>
