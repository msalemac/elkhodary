<?php

namespace Modules\Help\Support;

use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\System\Console\HelpCheckCommand;
use Modules\System\Models\HelpEntry;
use Modules\System\Support\Help;

/**
 * 🩺 صحة الشروحات (HELP-1): نفس فحص help:check + اللي ما كانش بيتشاف:
 *  - صفحات في اللوحة مالهاش "شرح الصفحة" (طريقة الشغل للموظف)
 *  - شروحات بتظهر في الموقع ومالهاش شرح للعميل
 *  - شروحات عليها 👎 بعد آخر مراجعة
 */
class HelpAudit
{
    /** صفحات مش محتاجة شرح (بتتفتح من جوه صفحة ليها شرح) */
    private const SKIP_PAGE = ['/^Create/', '/^Edit/', '/^View/', '/^Dashboard$/', '/^ReportView$/'];

    /** @return array{0: array<string,string>, 1: list<string>, 2: array<string,string>} */
    public static function code(): array
    {
        return rescue(fn () => HelpCheckCommand::scan(), [[], [], []], false);
    }

    /**
     * صفحات اللوحة (صفحات + صفحات القوائم في الموارد) اللي مالهاش page.* في الشروحات
     *
     * @return array<string, array{label: string, url: ?string}> key ← الصفحة
     */
    public static function pagesWithoutHelp(): array
    {
        $panel = rescue(fn () => Filament::getPanel('admin'), null, false);
        if (! $panel) {
            return [];
        }
        $have = Help::files();
        $out = [];
        $add = function (string $class, ?string $label, ?string $url) use (&$out, $have) {
            $base = class_basename($class);
            foreach (self::SKIP_PAGE as $re) {
                if (preg_match($re, $base)) {
                    return;
                }
            }
            $key = Help::pageKey($class);
            if (! isset($have[$key]) && ! isset($out[$key])) {
                $out[$key] = ['label' => $label ?: $base, 'url' => $url];
            }
        };
        foreach ($panel->getPages() as $page) {
            $add($page, rescue(fn () => $page::getNavigationLabel(), null, false), rescue(fn () => $page::getUrl(), null, false));
        }
        foreach ($panel->getResources() as $res) {
            foreach (rescue(fn () => $res::getPages(), [], false) as $name => $reg) {
                $class = rescue(fn () => $reg->getPage(), null, false);
                if ($class) {
                    $add($class, rescue(fn () => $res::getNavigationLabel(), null, false), $name === 'index' ? rescue(fn () => $res::getUrl('index'), null, false) : null);
                }
            }
        }
        ksort($out);

        return $out;
    }

    /** شروحات بتظهر في الموقع (site/both) ومالهاش شرح للعميل ولا سطر قصير */
    public static function siteWithoutCustomer()
    {
        return rescue(fn () => HelpEntry::query()->whereIn('area', ['site', 'both'])->where('is_visible', true)
            ->where(fn ($q) => $q->whereNull('body_customer')->orWhere('body_customer', ''))
            ->where(fn ($q) => $q->whereNull('short')->orWhere('short', ''))
            ->orderBy('key')->get(), collect(), false);
    }

    /**
     * الشروحات اللي عليها 👎 بعد آخر "اتراجع ✓"
     *
     * @return \Illuminate\Support\Collection<int, object{key:string, downs:int, last:string}>
     */
    public static function disliked(int $days = 90)
    {
        if (! Schema::hasTable('help_feedback')) {
            return collect();
        }

        return rescue(fn () => DB::table('help_feedback as f')
            ->leftJoin('help_entries as e', 'e.key', '=', 'f.key')
            ->where('f.kind', 'down')->where('f.created_at', '>=', now()->subDays($days))
            ->where(fn ($q) => $q->whereNull('e.reviewed_at')->orWhereColumn('f.created_at', '>', 'e.reviewed_at'))
            ->groupBy('f.key')->selectRaw('f.key, COUNT(*) as downs, MAX(f.created_at) as last')
            ->orderByDesc('downs')->get(), collect(), false);
    }

    /** ملخص للكروت + "قبل الإطلاق" */
    public static function summary(): array
    {
        [$missing, $unused, $used] = self::code();

        return [
            'entries' => rescue(fn () => HelpEntry::count(), 0, false),
            'modified' => rescue(fn () => HelpEntry::query()->get()->filter->isModified()->count(), 0, false),
            'used' => count($used),
            'missing' => count($missing),
            'unused' => count($unused),
            'pages' => count(self::pagesWithoutHelp()),
            'customer' => self::siteWithoutCustomer()->count(),
            'disliked' => self::disliked()->count(),
        ];
    }
}
