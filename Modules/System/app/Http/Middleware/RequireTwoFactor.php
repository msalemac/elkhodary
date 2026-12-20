<?php

namespace Modules\System\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Modules\System\Settings\SecuritySettings;

/** A-1: الأدوار المختارة في "الأمان" لازم تفعّل التحقق بخطوتين قبل ما تكمل في اللوحة */
class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): mixed
    {
        $s = SecuritySettings::read();
        $user = Filament::auth()->user();
        if (! $s['enabled'] || ! $s['roles'] || ! $user || ! $user->hasAnyRole($s['roles']) || $user->hasTwoFactor()) {
            return $next($request);
        }

        return redirect()->guest(Filament::getSetUpRequiredMultiFactorAuthenticationUrl());
    }
}
