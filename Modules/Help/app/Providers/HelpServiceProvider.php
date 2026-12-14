<?php

namespace Modules\Help\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\System\Support\Nav;

/**
 * 💡 مركز الشروحات (HELP-1): قسم لوحده في اللوحة.
 * الـ API نفسه (Help::get · withHelp · Help::fieldAction · ⓘ في الموقع) فاضل في System عشان كل الموديولات بتستخدمه.
 */
class HelpServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__, 2);
        $this->loadMigrationsFrom($base . '/database/migrations');
        $this->loadViewsFrom($base . '/resources/views', 'help');

        Nav::register('help', [
            'label' => 'الشروحات', 'color' => '#0EA5E9', 'icon' => 'lightbulb', 'sort' => 95,
            'desc' => 'كل شرح ⓘ للموظف والعميل: التعديل، صحة الشروحات، والشروحات اللي عليها 👎.',
        ]);
    }
}
