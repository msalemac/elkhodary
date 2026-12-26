{{-- F-80: بوكس "أدوات المقاسات" في الرئيسية — نفس كروت الأدوات (الترتيب والأيقونات من إعدادات أدوات المقاسات) --}}
@include('site.home.boxes._head')
@include('site.fitment.tools-bar')
@if (! $box->opt('button_label'))
    <p style="margin:0"><a href="{{ route('fitment.tools') }}" style="font-weight:800;color:var(--red-t)">{{ t('fit.tools_all', 'كل أدوات المقاسات ←') }}</a></p>
@endif
