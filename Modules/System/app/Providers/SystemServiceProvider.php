<?php

namespace Modules\System\Providers;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\ServiceProvider;
use Modules\System\Console\DemoClearCommand;
use Modules\System\Console\DemoSeedCommand;
use Modules\System\Console\LaunchCheckCommand;
use Modules\System\Console\SyncHelpCommand;
use Modules\System\Console\SyncTextsCommand;
use Modules\System\Support\Brand;
use Modules\System\Support\Help;
use Modules\System\Support\Nav;
use Modules\System\Support\PanelTheme;
use Modules\System\Support\Site;
use Modules\System\Support\Tour;
use Modules\System\Settings\GeneralSettings;
use Modules\System\Settings\MailSettings;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * مزوّد موديول System — متسجّل في Modules/System/module.json (providers).
 */
class SystemServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // قوالب الموديول: view('system::...') + routes (زرار وضع التدريب)
        $this->loadViewsFrom(dirname(__DIR__, 2) . '/resources/views', 'system');
        $this->loadRoutesFrom(dirname(__DIR__, 2) . '/routes/web.php');

        // 🎓 وضع التدريب: زرار في شريط اللوحة + شريط برتقالي وهو شغّال (أسماء الـ hooks كنص)
        FilamentView::registerRenderHook('panels::user-menu.before', fn (): string => view('system::training.toggle')->render());
        FilamentView::registerRenderHook('panels::body.start', fn (): string => view('system::training.banner')->render());
        \Modules\System\Support\TrainingGuard::register();   // TR-1: التدريب لكل الأقسام

        // الموقع العام: كل views الموقع بتاخد $site (الإعدادات مجهّزة للعرض)
        View::composer(['layouts.site', 'site.*', 'errors.*'], fn ($view) => $view->with('site', Site::data()));

        if ($this->app->runningInConsole()) {
            $this->commands([SyncTextsCommand::class, SyncHelpCommand::class, DemoSeedCommand::class, DemoClearCommand::class, LaunchCheckCommand::class,
                \Modules\System\Console\HelpCheckCommand::class,   // CLOSE-4
                \Modules\System\Console\YouTubeSyncCommand::class,   // H-1
                \Modules\System\Console\PreLaunchCommand::class,   // PRE-1
                \Modules\System\Console\HomeNewDesignCommand::class,   // FIX-97
                \Modules\System\Console\BackupDriveCommand::class,   // FIX-123
                \Modules\System\Console\ApplyLookCommand::class,   // LOOK-1
                \Modules\System\Console\GenerateSiteCommand::class,   // W-1
                \Modules\System\Console\CreateAdminCommand::class,   // W-3
                \Modules\System\Console\ExportSiteCommand::class,   // T-1
                \Modules\System\Console\ImportSiteCommand::class,   // T-2
                \Modules\System\Console\EnvCommand::class,   // T-2
                \Modules\System\Console\MediaSlimCommand::class,   // FIX-91
                \Modules\System\Console\LastErrorsCommand::class]);   // FIX-134
        }

        // ▶ H-1: آخر فيديوهات يوتيوب كل 6 ساعات
        $this->callAfterResolving(\Illuminate\Console\Scheduling\Schedule::class, function (\Illuminate\Console\Scheduling\Schedule $schedule) {
            $schedule->command('videos:youtube-sync')->everySixHours()->withoutOverlapping();
            // SEO-1: سجل 404 — المتجاهل والقديم (90 يوم من غير طلب) بيتمسح
            $schedule->call(fn () => rescue(fn () => \Illuminate\Support\Facades\DB::table('not_found_logs')
                ->where(fn ($q) => $q->where('status', 'ignored')->orWhere('last_seen_at', '<', now()->subDays(90)))->delete(), report: false))
                ->name('seo:prune-404')->dailyAt('03:50');
            // FIX-123: نسخة برّه السيرفر — بعد نسخة 3:15
            $schedule->command('backup:drive')->dailyAt('04:00')->withoutOverlapping();
        });

        // 🧪 مجموعة "help" للبيانات التجريبية (CLOSE-4): فتحات وتقييمات للشروحات
        if (method_exists(\Modules\System\Support\Demo::class, 'group')) {
            \Modules\System\Support\Demo::group('icons', 'أيقوناتي (3 أيقونات SVG)', fn ($cmd) => \Modules\System\Support\IconsDemo::seed($cmd));   // D-4
            \Modules\System\Support\Demo::group('help', 'الشروحات (500 فتحة + 120 تقييم)', fn ($cmd) => \Modules\System\Support\HelpDemo::seed($cmd));
        }

        // ⓘ الشروحات: أي خانة ← ->withHelp('key') · أي صفحة ← زرار "شرح الصفحة" لو فيه شرح page.{اسم_الصفحة}
        // 📐 FIX-54: أي Section في اللوحة بياخد عرض الصفحة كله افتراضيًا (كانت بتقف جنب بعض وتضيّق الخانات —
        // الكلام بينزل حرف تحت حرف). اللي محتاج يقف جنب التاني يكتب ->columnSpan(1) صريح بعدها.
        \Filament\Schemas\Components\Section::configureUsing(fn (\Filament\Schemas\Components\Section $s) => $s->columnSpanFull());

        Field::macro('withHelp', function (string $key) {
            /** @var Field $this */
            $action = Help::fieldAction($key);
            if ($action) {
                \Modules\System\Support\HelpAuto::markExplicit($this);
            }

            return $action ? $this->hintAction($action) : $this;
        });
        // D-4: ⓘ لكل خانة ملهاش withHelp (الشرح من f.{الشاشة}.{الخانة} ← f.{الخانة} ← بيتكتب لوحده) — HelpAuto
        Field::configureUsing(fn (Field $f) => $f->hintAction(fn (Field $component) => \Modules\System\Support\HelpAuto::forField($component)));

        // FIX-92: @imgsize($url) ← width/height الحقيقيين للصورة (منع تنطيط الصفحة وهي بتحمّل)
        \Illuminate\Support\Facades\Blade::directive('imgsize', fn ($e) => "<?php echo \\Modules\\System\\Support\\ImageSlim::attrs({$e}); ?>");

        // FIX-91: ->slim(عرض, ارتفاع) على أي رفع صورة واجهة ← بتتصغّر وتتحوّل WebP قبل ما تتحفظ
        \Filament\Forms\Components\FileUpload::macro('slim', function (int $maxW, int $maxH) {
            /** @var \Filament\Forms\Components\FileUpload $this */
            return $this->saveUploadedFileUsing(
                fn (\Filament\Forms\Components\FileUpload $component, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile $file) => \Modules\System\Support\ImageSlim::shrink($component->getDisk(), $component->saveUploadedFile($file), $maxW, $maxH)
            );
        });
        // D-4: ⓘ جنب عنوان كل عمود في الجداول (الشرح بيظهر بالوقوف أو الضغط)
        \Filament\Tables\Columns\Column::configureUsing(fn (\Filament\Tables\Columns\Column $c) => $c
            ->headerTooltip(fn (\Filament\Tables\Columns\Column $column) => \Modules\System\Support\HelpAuto::columnTooltip($column))
            ->extraHeaderAttributes(fn (\Filament\Tables\Columns\Column $column) => \Modules\System\Support\HelpAuto::forColumn($column) ? ['class' => 'elk-col-help'] : []));
        // اسم الـ hook كنص (لو اتغيّر في إصدار Filament، الزرار بس هيختفي من غير أخطاء)
        FilamentView::registerRenderHook('panels::page.header.actions.before', function (array $scopes = []): string {
            foreach ($scopes as $scope) {
                if (is_string($scope) && ($h = Help::get(Help::pageKey($scope)))) {
                    return view('system::help.page-button', ['h' => $h])->render();
                }
            }

            return '';
        });

        // ألوان اللوحة من الإعدادات ← المظهر (آخر الـ head، فبتكسب على ألوان الـ Panel)
        FilamentView::registerRenderHook(PanelsRenderHook::HEAD_END, fn (): string => Brand::panelStyle());

        // 🧭 STEP 12a: مجموعات اللوحة (Nav) + الخط + طي القائمة مع كل طلب، وشكل اللوحة (CSS) آخر الـ head
        Filament::serving(fn () => rescue(fn () => PanelTheme::apply(), report: true));
        FilamentView::registerRenderHook(PanelsRenderHook::HEAD_END, fn (): string => PanelTheme::css());
        // D-4: علامة ⓘ جنب عنوان العمود اللي ليه شرح (الشرح نفسه tooltip — HelpAuto::columnTooltip)
        FilamentView::registerRenderHook(PanelsRenderHook::HEAD_END, fn (): string => '<style>.elk-col-help .fi-ta-header-cell-tooltip{cursor:help}'
            . '.elk-col-help .fi-ta-header-cell-tooltip::after{content:"i";display:inline-grid;place-items:center;width:15px;height:15px;margin-inline-start:5px;'
            . 'border-radius:50%;border:1px solid currentColor;font:italic 700 10px/1 Georgia,serif;opacity:.5;vertical-align:1px}'
            . '.elk-col-help .fi-ta-header-cell-tooltip:hover::after{opacity:1}</style>');

        // خطوات وأرقام موديول النظام في لوحة البداية
        Nav::stat('system', fn () => auth()->user()?->can('ViewAny:User')
            ? ['label' => 'مستخدمين مفعّلين', 'value' => User::where('is_active', true)->count(),
                'url' => \Modules\System\Filament\Resources\Users\UserResource::getUrl()]
            : null);

        $this->registerTour();

        // آخر دخول (من غير ما يتسجّل كتعديل ولا يغيّر updated_at)
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                rescue(fn () => User::withoutTimestamps(
                    fn () => $event->user->forceFill(['last_login_at' => now()])->saveQuietly()
                ), report: false);
            }
        });

        // حذف أي مستخدم (من اللوحة، الحذف الجماعي، أو الكود) بيتسجّل
        User::deleted(function (User $user): void {
            activity('users')
                ->causedBy(auth()->user())
                ->withProperties(['user' => $user->only(['id', 'name', 'username', 'email'])])
                ->log('حذف مستخدم: ' . $user->name);
        });

        // إعدادات البريد من اللوحة بتتطبّق لحظة الإرسال (مش وقت تشغيل التطبيق)
        // ← مفيش استعلام زيادة في كل طلب، ومفيش مشكلة لو جدول الإعدادات لسه مش موجود
        Event::listen(MessageSending::class, function (MessageSending $event): void {
            $message = $event->message;
            if (! $message instanceof Email) {
                return;
            }

            try {
                $mail = app(MailSettings::class);
                $siteName = app(GeneralSettings::class)->site_name;
            } catch (\Throwable) {
                return;
            }

            // اسم المرسل: بيتغيّر بس لو الرسالة طالعة من العنوان الافتراضي
            $fromAddress = (string) config('mail.from.address');
            $name = $mail->from_name ?: ($siteName ?: (string) config('mail.from.name'));
            foreach ($message->getFrom() as $from) {
                if (strcasecmp($from->getAddress(), $fromAddress) === 0) {
                    $message->from(new Address($fromAddress, $name));
                    break;
                }
            }

            // الرد: بس لو الرسالة نفسها ما حددتش reply-to
            if ($mail->reply_to && $message->getReplyTo() === []) {
                $message->replyTo($mail->reply_to);
            }
        });
    }

    /** 🧭 خطوات الجولة التعريفية العامة (STEP 13) — النصوص في help/ar.php (tour.*) وتتعدّل من مركز الشروحات */
    private function registerTour(): void
    {
        $page = fn (string $class) => fn () => $class::canAccess() ? $class::getUrl() : null;
        $resource = fn (string $class) => fn () => $class::canViewAny() ? $class::getUrl() : null;

        Tour::step('tour.welcome', null, null, 10);
        Tour::step('tour.training', null, ['data_entry', 'manager'], 70);
        Tour::step('tour.help', null, null, 80);
        Tour::step('tour.bell', null, null, 85);
        Tour::step('tour.users', $resource(\Modules\System\Filament\Resources\Users\UserResource::class), ['manager'], 90);
        Tour::step('tour.appearance', $page(\Modules\System\Filament\Pages\ManageAppearance::class), ['manager'], 95);
        Tour::step('tour.done', null, null, 99);
    }
}
