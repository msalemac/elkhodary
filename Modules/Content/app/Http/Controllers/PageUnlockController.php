<?php

namespace Modules\Content\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Modules\Content\Models\Page;

/** F-83: فتح صفحة خاصة بالباسورد (محاولات محدودة بالـ throttle) */
class PageUnlockController
{
    public function __invoke(Request $request, Page $page)
    {
        abort_unless($page->is_published && $page->locked(), 404);
        $request->validate(['password' => ['required', 'string', 'max:200']]);

        if (! Hash::check((string) $request->input('password'), (string) $page->password_hash)) {
            rescue(fn () => activity('pages')->performedOn($page)->withProperties(['ip' => $request->ip()])->log('باسورد غلط لصفحة خاصة'), report: false);

            return redirect()->to($page->url())->withErrors(['password' => t('page.lock.wrong', 'الباسورد غلط')]);
        }
        $request->session()->regenerate();
        $page->unlock();

        return redirect()->to($page->url());
    }
}
