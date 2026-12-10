@php($wa = $site['contact']['whatsapp'][0])
<a href="{{ $wa['link'] }}" target="_blank" rel="noopener"
   class="group fixed bottom-24 left-4 z-40 hidden h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-xl shadow-[#25D366]/40 transition hover:scale-110 md:inline-flex md:bottom-6 md:left-6"
   aria-label="{{ t('whatsapp.float', 'كلّمنا واتساب') }}" title="{{ t('whatsapp.float', 'كلّمنا واتساب') }}">
    <span class="absolute inset-0 animate-ping rounded-full bg-[#25D366] opacity-20"></span>
    <x-site-icon name="whatsapp-logo" weight="fill" class="relative h-8 w-8" />
</a>
