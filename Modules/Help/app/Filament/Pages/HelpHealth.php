<?php

namespace Modules\Help\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Modules\Help\Filament\Resources\HelpEntries\HelpEntryResource;
use Modules\Help\Support\HelpAudit;
use Modules\System\Models\HelpEntry;
use Modules\System\Support\Help;
use Modules\System\Support\Nav;

/**
 * 🩺 صحة الشروحات (HELP-1): القاعدة "أي قسم يتسلّم بشروحاته" — هنا بتتشاف.
 * 🔴 لازم: ⓘ من غير شرح · شرح في الموقع من غير كلام للعميل
 * 🟡 يستحسن: صفحات من غير "شرح الصفحة" · شروحات عليها 👎
 * ℹ️ معلومة: مكتوبة ومش مستخدمة
 */
class HelpHealth extends Page
{
    use HasPageShield;

    protected string $view = 'help::filament.health';

    protected static ?string $slug = 'help-health';

    public static function getNavigationLabel(): string
    {
        return 'صحة الشروحات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('help');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('heartbeat');
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = rescue(fn () => count(HelpAudit::code()[0]) + HelpAudit::siteWithoutCustomer()->count(), 0, false);

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public function getTitle(): string
    {
        return 'صحة الشروحات';
    }

    public function getSubheading(): ?string
    {
        return 'القاعدة: أي قسم جديد يتسلّم بـ ⓘ جنب خاناته + شرح الصفحة للموظف + شرح العميل لو بيظهر في الموقع. هنا بيبان الناقص.';
    }

    protected function getHeaderActions(): array
    {
        return [
            ...array_filter([Help::fieldAction('help.health')?->label('الصفحة دي بتعمل إيه؟')->button()->outlined()]),
            Action::make('sync')->label('حدّث من الكود')->icon('heroicon-o-arrow-path')->color('gray')
                ->requiresConfirmation()
                ->modalDescription('نفس php artisan help:sync — بيضيف الشروحات الجديدة من ملفات الموديولات، واللي إنت عدّلته من اللوحة ما بيتلمسش.')
                ->action(function () {
                    Artisan::call('help:sync');
                    Notification::make()->success()->title('اتحدّث ✓')->body(trim(Artisan::output()))->send();
                }),
        ];
    }

    /** @return list<array{title:string, checks:list<array>}> */
    public function sections(): array
    {
        [$missing, $unused] = HelpAudit::code();
        $pages = HelpAudit::pagesWithoutHelp();
        $cust = HelpAudit::siteWithoutCustomer();
        $bad = HelpAudit::disliked();
        $edit = fn (string $key) => rescue(fn () => ($e = HelpEntry::firstWhere('key', $key)) ? HelpEntryResource::getUrl('edit', ['record' => $e]) : null, null, false);
        $s = HelpAudit::summary();

        return [
            ['title' => '① الملخص', 'checks' => [
                ['ok' => null, 'label' => "{$s['entries']} شرح · {$s['used']} ⓘ مستخدمة في الكود · {$s['modified']} معدّل من اللوحة",
                    'url' => HelpEntryResource::getUrl('index')],
            ]],
            ['title' => '② للموظف (اللوحة)', 'checks' => [
                ['ok' => ! $missing, 'label' => 'ⓘ في الكود من غير شرح: ' . count($missing),
                    'detail' => $missing ? 'دي مسؤولية المطوّر — ابعت القايمة (أو صورتها) وهتتكتب في ملف شروحات الموديول.' : 'كل ⓘ ليه شرح ✓',
                    'items' => collect($missing)->map(fn ($where, $k) => [$k . '  ← ' . $where, null])->values()->all()],
                ['ok' => ! $pages, 'soft' => true, 'label' => 'صفحات من غير "شرح الصفحة" (طريقة الشغل): ' . count($pages),
                    'detail' => 'الصفحة بتشتغل عادي، بس الموظف ما يلاقيش زرار "شرح الصفحة" فوق.',
                    'items' => collect($pages)->map(fn ($p, $k) => [$p['label'] . '  — ' . $k, $p['url']])->values()->all()],
            ]],
            ['title' => '③ للعميل (الموقع)', 'checks' => [
                ['ok' => $cust->isEmpty(), 'label' => 'ⓘ في الموقع من غير كلام للعميل: ' . $cust->count(),
                    'detail' => 'العميل بيدوس ⓘ ومش بيلاقي غير العنوان. اكتب "الشرح للعميل" — بسيط ومن غير مصطلحات.',
                    'items' => $cust->map(fn ($e) => [$e->title . '  — ' . $e->key, HelpEntryResource::getUrl('edit', ['record' => $e])])->all()],
            ]],
            ['title' => '④ رأي المستخدمين', 'checks' => [
                ['ok' => $bad->isEmpty(), 'soft' => true, 'label' => 'شروحات عليها 👎 من آخر مراجعة: ' . $bad->count(),
                    'detail' => 'افتح "ملاحظات 👎" ← عدّل الشرح ← "اتراجع ✓". (البيانات التجريبية ممكن يكون فيها 👎 وهمي.)',
                    'url' => HelpFeedbackInbox::getUrl(),
                    'items' => $bad->take(15)->map(fn ($r) => ["{$r->key} — {$r->downs} 👎", $edit($r->key)])->all()],
            ]],
            ['title' => '⑤ معلومة', 'checks' => [
                ['ok' => null, 'label' => 'شروحات مكتوبة ومش مستخدمة في أي مكان: ' . count($unused),
                    'detail' => 'مش مشكلة — غالبًا لخانة اتشالت. المطوّر بينضّفها.', 'items' => array_map(fn ($k) => [$k, $edit($k)], $unused)],
            ]],
        ];
    }
}
