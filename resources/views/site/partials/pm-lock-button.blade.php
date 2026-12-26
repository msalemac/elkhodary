{{-- 🔒 F-84: زرار وضع الأسعار ظاهر فوق الأقسام والصنف (للموظف) — بيختفي لما الوضع يشتغل. من الإعدادات ← وضع الأسعار --}}
@if (class_exists(\Modules\Reports\PriceMode\PriceMode::class) && \Modules\Reports\PriceMode\PriceMode::enabled() && (\Modules\Reports\PriceMode\PriceMode::settings()?->show_lock_button ?? true))
    <a class="pm-lockbtn" href="{{ url('price-mode') }}?back={{ urlencode('/' . ltrim(request()->path(), '/')) }}" rel="nofollow"
       aria-label="{{ t('pm.lock_btn', 'وضع الأسعار (للموظفين)') }}" title="{{ t('pm.lock_btn', 'وضع الأسعار (للموظفين)') }}"><x-site-icon name="lock-simple" weight="fill" style="width:15px;height:15px" /></a>
@endif
