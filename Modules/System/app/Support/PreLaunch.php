<?php

namespace Modules\System\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 🚀 قبل الإطلاق (PRE-1): 4 بنود لازم تخلص قبل جلسة الإطلاق — كل بند فحوصات تلقائية + روابط مباشرة للتصليح
 * ① بيانات العربيات · ② المحتوى "(اكتب هنا)" · ③ الشروحات · ④ الإنتاج (حساب وقاعدة) — ④ فيه علامات يدوي
 * كل فحص: ['ok' => bool|null (null = معلومة), 'label', 'detail', 'url' => ?, 'items' => [[label, url], …]]
 */
final class PreLaunch
{
    public const MARKER = '(اكتب هنا';

    public const MANUAL = [
        'prod_account' => 'حساب cPanel `elkhodary` والدومين الأساسي elkhodary.net شغال (public_html)',
        'prod_db' => 'قاعدة الإنتاج `elkhodary_master` ومستخدمها موجودين، والترميز utf8mb4',
        'prod_db_pass' => 'باسورد مستخدم قاعدة الإنتاج متسجّل عندك في مكان آمن (مش في رسايل)',
        'prod_ssl' => 'SSL لـ elkhodary.net و www شغال (AutoSSL)',
        'prod_dns' => 'سجلات DNS للدومين الأساسي على Cloudflare (رمادي لحد يوم الإطلاق)',
        'prod_mail' => 'الإيميل من الدومين (SPF + DKIM + DMARC) Valid',
        'prod_space' => 'مساحة الحساب فيها مكان للنسخة التانية + النسخ الاحتياطي (2GB فاضي على الأقل)',
    ];

    /** FIX-57: العلامات في ملف (الكاش كان بيتمسح مع optimize:clear) */
    private static function tickFile(): string
    {
        return storage_path('app/private/prelaunch-ticks.json');
    }

    public static function ticks(): array
    {
        $f = self::tickFile();

        return is_file($f) ? (array) (json_decode((string) @file_get_contents($f), true) ?: []) : [];
    }

    public static function tick(string $key, bool $on): void
    {
        $t = self::ticks();
        $t[$key] = $on ? now()->format('Y-m-d H:i') . ' · ' . (auth()->user()?->name ?? '') : null;
        @mkdir(dirname(self::tickFile()), 0750, true);
        file_put_contents(self::tickFile(), json_encode(array_filter($t), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }

    /** @return array<string, array{title:string, checks:list<array>}> */
    public static function all(): array
    {
        return [
            'cars' => ['title' => '① بيانات العربيات', 'checks' => self::cars()],
            'content' => ['title' => '② المحتوى — "(اكتب هنا)" والمسودات', 'checks' => self::content()],
            'help' => ['title' => '③ الشروحات ⓘ', 'checks' => self::help()],
            'prod' => ['title' => '④ حساب وقاعدة الإنتاج', 'checks' => self::prod()],
        ];
    }

    private static function url(string $resource, string $page = 'index', array $params = []): ?string
    {
        if (! class_exists($resource)) {
            return null;
        }
        // صفحة (Page) مش Resource: getUrl(params)
        return is_subclass_of($resource, \Filament\Pages\Page::class)
            ? rescue(fn () => $resource::getUrl($params), null, false)
            : rescue(fn () => $resource::getUrl($page, $params), null, false);
    }

    // ── ① العربيات — FIX-56: الإجباري على عربيات "تغطية مصر" بس (ANKUSI مفيهوش مقاسات كاوتش ولا سن صواميل)
    public static function cars(): array
    {
        if (! Schema::hasTable('cars')) {
            return [['ok' => null, 'label' => 'جدول العربيات مش موجود', 'detail' => '']];
        }
        $res = '\\Modules\\Catalog\\Filament\\Resources\\Cars\\CarResource';
        $f = fn (array $filters) => self::url($res, 'index', ['filters' => $filters]);
        $watchCls = '\\Modules\\Catalog\\Models\\FitmentWatch';
        $watches = class_exists($watchCls) ? rescue(fn () => $watchCls::query()->where('is_active', true)->get(), collect(), false) : collect();
        $cover = $watches->flatMap(fn ($w) => rescue(fn () => $w->carsQuery()->pluck('cars.id'), collect(), false))->unique()->values()->all();
        $inCover = fn (\Closure $w) => $cover ? (int) rescue(fn () => $w(DB::table('cars')->whereIn('id', $cover))->count(), 0, false) : 0;
        $popular = (int) rescue(fn () => DB::table('cars')->whereIn('car_make_id', DB::table('car_makes')->where('is_popular', true)->select('id'))
            ->where(fn ($w) => $w->whereNull('bolt_pattern')->orWhereNull('center_bore'))->count(), 0, false);
        $noTire = fn ($q) => $q->where(fn ($w) => $w->whereNull('tire_sizes')->orWhere('tire_sizes', '[]'));
        $watchNoCars = $watches->filter(fn ($w) => ! rescue(fn () => $w->carsQuery()->exists(), false, false))->map(fn ($w) => [$w->label(), null])->values()->all();
        $byModel = $watches->map(function ($w) use ($noTire) {
            $ids = rescue(fn () => $w->carsQuery()->pluck('cars.id')->all(), [], false);
            $missing = $ids ? (int) $noTire(DB::table('cars')->whereIn('id', $ids))->count() : 0;

            return $missing ? [$w->label() . " — {$missing} من " . count($ids), null] : null;
        })->filter()->values()->all();
        $tires = $inCover($noTire);
        $thread = $inCover(fn ($q) => $q->whereNull('nut_thread'));
        $offset = $inCover(fn ($q) => $q->whereNull('offset_min'));

        return [
            ['ok' => null, 'label' => 'عربيات "تغطية مصر": ' . count($cover) . ' (من ' . $watches->count() . ' موديل)', 'detail' => 'دول الأولوية — الإجباري عليهم بس. باقي الـ 6000+ عربية من ANKUSI مش شرط.'],
            ['ok' => $popular === 0, 'label' => "ناقص PCD أو سنتر (الماركات المشهورة): {$popular}", 'detail' => 'من غيرهم "اختار لعربيتك" ما يقدرش يقول الجنط يركب.',
                'url' => $f(['popular' => ['isActive' => true], 'no_pcd' => ['isActive' => true]])],
            ['ok' => ! $watchNoCars, 'label' => 'موديلات تغطية مصر من غير عربيات: ' . count($watchNoCars), 'detail' => 'مش في بيانات ANKUSI ← ضيفها يدوي (جدول العربيات ← جديد) بالـ PCD والسنتر والمقاسات.',
                'items' => $watchNoCars],
            ['ok' => $tires === 0, 'label' => "ناقص مقاس كاوتش (تغطية مصر): {$tires}", 'detail' => 'ANKUSI مفيهوش مقاسات كاوتش — اكتبها مرة واحدة لكل موديل في "مقاسات موديلات مصر" وتتطبّق على كل عربياته.',
                'url' => self::url('\\Modules\\Catalog\\Filament\\Pages\\CoverageSizes'), 'items' => $byModel],
            ['ok' => $thread === 0, 'label' => "ناقص سن الصواميل (تغطية مصر): {$thread}", 'detail' => 'مهم لو بتبيع صواميل وفلانشات — مش شرط للإطلاق.',
                'url' => $f(['priority' => ['isActive' => true], 'no_thread' => ['isActive' => true]]), 'soft' => true],
            ['ok' => $offset === 0, 'label' => "ناقص مدى الأوفست (تغطية مصر): {$offset}", 'detail' => 'من غيره الجنوط بتطلع "محتاج تأكيد" — مش شرط.',
                'url' => $f(['priority' => ['isActive' => true]]), 'soft' => true],
        ];
    }

    // ── ② المحتوى
    public static function content(): array
    {
        $m = self::MARKER;
        $out = [];
        $like = '%' . $m . '%';
        // البلوكات JSON: العربي ممكن يتخزّن \uXXXX — والـ \ في LIKE لازم تتضاعف
        $esc = '%' . str_replace('\\', '\\\\', trim(json_encode($m), '"')) . '%';
        $pageRes = '\\Modules\\Content\\Filament\\Resources\\StaticPages\\StaticPageResource';
        $svcRes = '\\Modules\\Services\\Filament\\Resources\\Services\\ServiceResource';
        $faqRes = '\\Modules\\Services\\Filament\\Resources\\Faqs\\FaqResource';

        if (Schema::hasTable('pages')) {
            $pages = DB::table('pages')->where(fn ($q) => $q->where('content', 'like', $like)->orWhere('blocks', 'like', $like)->orWhere('blocks', 'like', $esc))->get(['id', 'title']);
            $out[] = ['ok' => $pages->isEmpty(), 'label' => 'صفحات فيها "(اكتب هنا)": ' . $pages->count(),
                'items' => $pages->map(fn ($p) => [$p->title, self::url($pageRes, 'edit', ['record' => $p->id])])->all()];
            $drafts = DB::table('pages')->where('is_published', false)->get(['id', 'title']);
            $out[] = ['ok' => $drafts->isEmpty(), 'label' => 'صفحات مش منشورة: ' . $drafts->count(), 'detail' => 'من نحن · الخصوصية · الشروط · الضمان… انشر اللي جاهز.',
                'items' => $drafts->map(fn ($p) => [$p->title, self::url($pageRes, 'edit', ['record' => $p->id])])->all(), 'soft' => true];
            $about = DB::table('pages')->where('slug', 'من-نحن')->value('blocks');
            if ($about && str_contains($about, '"source":"years"') && preg_match('/"source":"years","value":(null|"")/', $about)) {
                $out[] = ['ok' => false, 'label' => 'من نحن: سنة البداية فاضية في بلوك الأرقام', 'detail' => 'الصفحات ← من نحن ← البلوكات ← أرقام ← "سنين من سنة البداية" ← اكتب السنة.',
                    'url' => self::url($pageRes, 'edit', ['record' => DB::table('pages')->where('slug', 'من-نحن')->value('id')])];
            }
        }
        if (Schema::hasTable('services')) {
            $svc = DB::table('services')->where(fn ($q) => $q->where('summary', 'like', $like)->orWhere('blocks', 'like', $like)->orWhere('blocks', 'like', $esc))->get(['id', 'name']);
            $out[] = ['ok' => $svc->isEmpty(), 'label' => 'خدمات فيها "(اكتب هنا)": ' . $svc->count(),
                'items' => $svc->map(fn ($s) => [$s->name, self::url($svcRes, 'edit', ['record' => $s->id])])->all()];
        }
        if (Schema::hasTable('faqs')) {
            $faqMark = DB::table('faqs')->where(fn ($q) => $q->where('answer', 'like', $like)->orWhere('question', 'like', $like))->get(['id', 'question', 'is_published']);
            $pub = $faqMark->where('is_published', true);
            $out[] = ['ok' => $pub->isEmpty(), 'label' => 'أسئلة منشورة فيها "(اكتب هنا)": ' . $pub->count(), 'detail' => 'دي بتظهر للعملاء دلوقتي — كمّلها أو رجّعها مسودة.',
                'items' => $pub->map(fn ($f) => [$f->question, self::url($faqRes, 'index', ['search' => $f->question])])->values()->all()];
            $out[] = ['ok' => null, 'label' => 'أسئلة مسودة فيها "(اكتب هنا)": ' . $faqMark->where('is_published', false)->count() . ' · كل المسودات: ' . DB::table('faqs')->where('is_published', false)->count(),
                'detail' => 'راجعها وكمّل المعلومة ← انشر (أو امسح اللي مش مناسب).', 'url' => self::url($faqRes, 'index', ['filters' => ['is_published' => ['value' => '0']]])];
        }
        if (Schema::hasTable('team_members')) {
            // FIX-56: التجريبي بيتمسح في الإطلاق لوحده — بنعد الحقيقي بس
            $demoIds = Schema::hasTable('demo_records') ? DB::table('demo_records')->where('kind', 'model')->where('record_type', 'Modules\\Services\\Models\\TeamMember')->pluck('record_id') : collect();
            $real = DB::table('team_members')->where('is_visible', true)->whereNotIn('id', $demoIds);
            $marked = (clone $real)->where('bio', 'like', '%اكتب هنا%')->count();
            $url = self::url('\\Modules\\Services\\Filament\\Resources\\TeamMembers\\TeamMemberResource');
            $out[] = ['ok' => $marked === 0, 'label' => 'فريق العمل (الحقيقي): نبذة فيها "اكتب هنا": ' . $marked, 'url' => $url];
            $out[] = ['ok' => (clone $real)->exists(), 'label' => 'فريق العمل الحقيقي: ' . (clone $real)->count() . ' (التجريبي: ' . $demoIds->count() . ' — بيتمسح في الإطلاق)',
                'detail' => 'ضيف الفريق الحقيقي بالصور — أو شيل بلوك "الفريق" من من نحن.', 'url' => $url, 'soft' => true];
        }
        if (Schema::hasTable('demo_records')) {
            $demo = (int) DB::table('demo_records')->count();
            $out[] = ['ok' => null, 'label' => "سجلات تجريبية موجودة: {$demo}", 'detail' => 'عادي دلوقتي — بتتمسح في جلسة الإطلاق (demo:clear). ما تكمّلش محتوى حقيقي جوه سجل تجريبي.'];
        }

        return $out;
    }

    // ── ③ الشروحات
    public static function help(): array
    {
        if (! class_exists(\Modules\System\Console\HelpCheckCommand::class)) {
            return [];
        }
        [$missing, $unused, $used] = rescue(fn () => \Modules\System\Console\HelpCheckCommand::scan(), [[], [], []], false);
        $bad = rescue(fn () => DB::table('help_feedback')->where('kind', 'down')->groupBy('key')->selectRaw('`key`, COUNT(*) as n')->orderByDesc('n')->limit(10)->pluck('n', 'key')->all(), [], false);

        // HELP-1: لو موديول الشروحات شغال — الصفحات وشروحات العميل كمان، ولينك لصحة الشروحات
        $audit = class_exists(\Modules\Help\Support\HelpAudit::class);
        $health = $audit ? rescue(fn () => \Modules\Help\Filament\Pages\HelpHealth::getUrl(), null, false) : null;
        $out = [
            ['ok' => ! $missing, 'label' => 'ⓘ في الكود من غير شرح: ' . count($missing), 'url' => $health, 'items' => collect($missing)->map(fn ($where, $k) => [$k . '  ← ' . $where, null])->values()->all()],
        ];
        if ($audit) {
            $cust = rescue(fn () => \Modules\Help\Support\HelpAudit::siteWithoutCustomer(), collect(), false);
            $pages = rescue(fn () => \Modules\Help\Support\HelpAudit::pagesWithoutHelp(), [], false);
            $out[] = ['ok' => $cust->isEmpty(), 'label' => 'ⓘ في الموقع من غير شرح للعميل: ' . $cust->count(), 'url' => $health,
                'items' => $cust->map(fn ($e) => [$e->title . ' — ' . $e->key, null])->all()];
            $out[] = ['ok' => ! $pages, 'soft' => true, 'label' => 'صفحات لوحة من غير "شرح الصفحة": ' . count($pages), 'url' => $health,
                'items' => collect($pages)->map(fn ($p, $k) => [$p['label'] . ' — ' . $k, $p['url']])->values()->all()];
        }
        $out[] = ['ok' => ! $unused, 'label' => 'شروحات مكتوبة ومش مستخدمة: ' . count($unused), 'detail' => 'ابعت القايمة دي (زرار "انسخ للمطوّر") — هنشيل اللي ملوش لازمة من ملفات الشروحات.',
            'items' => array_map(fn ($k) => [$k, null], $unused), 'copy' => implode("\n", $unused), 'soft' => true];
        $out[] = ['ok' => ! $bad, 'label' => 'شروحات عليها 👎: ' . count($bad), 'detail' => 'من بيانات حقيقية أو تجريبية — بعد demo:clear بيبان الحقيقي بس.',
            'url' => $audit ? rescue(fn () => \Modules\Help\Filament\Pages\HelpFeedbackInbox::getUrl(), null, false) : null,
            'items' => collect($bad)->map(fn ($n, $k) => ["{$k} — {$n} 👎", null])->values()->all(), 'soft' => true];

        return $out;
    }

    // ── ④ الإنتاج
    public static function prod(): array
    {
        $out = [];
        $prodDir = dirname(base_path()) . '/elkhodary';
        $out[] = ['ok' => null, 'label' => 'مجلد الإنتاج ~/elkhodary: ' . (is_dir($prodDir) ? 'موجود' : 'لسه (بيتعمل في جلسة الإطلاق بـ git clone)'), 'detail' => ''];
        $free = @disk_free_space(base_path());
        $out[] = ['ok' => $free === false ? null : $free > 2 * 1024 ** 3, 'label' => 'المساحة الفاضية: ' . ($free === false ? 'مش معروفة' : round($free / 1024 ** 3, 1) . ' GB'), 'detail' => 'محتاجين 2GB على الأقل للنسخة التانية والنسخ الاحتياطي.'];
        $ticks = self::ticks();
        foreach (self::MANUAL as $key => $label) {
            $out[] = ['ok' => isset($ticks[$key]), 'label' => $label, 'detail' => $ticks[$key] ?? 'علّم عليها لما تتأكد', 'tick' => $key];
        }

        return $out;
    }

    /** نسبة الإنجاز (الفحوصات الإجبارية بس — soft ومعلومات مش محسوبة) */
    public static function progress(array $all): array
    {
        $req = collect($all)->flatMap(fn ($s) => $s['checks'])->filter(fn ($c) => $c['ok'] !== null && empty($c['soft']));

        return ['done' => $req->where('ok', true)->count(), 'total' => $req->count()];
    }
}
