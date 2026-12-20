<?php

namespace Modules\System\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Modules\System\Filament\Pages\SetupWizard;

/** W-2: موقع جديد (لسه ما اتظبطش) ← المطوّر بيروح على المعالج أول ما يدخل اللوحة */
class RedirectToSetup
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($request->isMethod('GET') && ! $request->hasHeader('X-Livewire') && $user instanceof User && $user->isDeveloper()
            && ! SetupWizard::completed() && ! $request->is(trim(parse_url(SetupWizard::getUrl(), PHP_URL_PATH), '/'))) {
            return redirect()->to(SetupWizard::getUrl());
        }

        return $next($request);
    }
}
