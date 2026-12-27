<?php

namespace Modules\System\Filament\Pages;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Modules\Catalog\Models\Category;
use Modules\System\Settings\AppearanceSettings;
use Modules\System\Settings\SocialSettings;
use Modules\System\Support\Nav;
use Modules\System\Support\SiteGenerator;

/**
 * W-2: معالج الإعداد — 4 خطوات + زرار "توليد الموقع". للمطوّر بس.
 * بيفتح لوحده أول مرة على موقع جديد (setup.completed = false) — RedirectToSetup.
 * كل خانة بتتكتب في الإعدادات اللي موجودة أصلًا (مفيش مكان جديد للبيانات).
 */
class SetupWizard extends Page
{
    protected string $view = 'system::filament.setup-wizard';

    public ?array $data = [];

    /** نتيجة آخر توليد (بتظهر تحت المعالج) */
    public array $result = [];

    /** مفاتيح المديولات: [group.name => الاسم] */
    public const MODULES = [
        'fitment.finder_enabled' => '🚗 "اختار لعربيتك" (البحث بالعربية)',
        'fitment.tools_enabled' => '📏 أدوات المقاسات (اقرا كاوتشك · الحاسبة · قارن)',
        'booking.enabled' => '📅 الحجز أونلاين',
        'fleet.enabled' => '🚚 الشركات والأساطيل',
        'trade_in.enabled' => '♻️ بيع طقمك القديم (تريد إن)',
        'visits.enabled' => '🧾 سجل العربية والزيارات',
        'inspection.enabled' => '🔍 تقرير الفحص للأطقم',
        'price_mode.enabled' => '💰 وضع الأسعار في المعرض',
        'videos.section_enabled' => '▶️ قسم الفيديوهات',
    ];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isDeveloper();
    }

    public static function completed(): bool
    {
        return (bool) SiteGenerator::setting('setup', 'completed', true);
    }

    public static function getNavigationLabel(): string
    {
        return 'معالج الإعداد';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('system');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('magic-wand');
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public function getTitle(): string
    {
        return 'معالج الإعداد وتوليد الموقع';
    }

    public function getSubheading(): ?string
    {
        return self::completed() ? null : 'أهلًا! 4 خطوات وموقعك يبقى جاهز — تقدر ترجع لأي خانة بعدين من الإعدادات.';
    }

    public function mount(): void
    {
        if (! Category::query()->exists()) {   // موقع جديد: الكتالوج الأساسي لازم يبقى موجود عشان تختار منه
            Artisan::call('db:seed', ['--class' => 'Modules\Catalog\Database\Seeders\CatalogSeeder', '--force' => true]);
        }
        $s = fn (string $g, string $n, mixed $d = null) => SiteGenerator::setting($g, $n, $d);
        $this->form->fill([
            'site_name' => $s('general', 'site_name'), 'logo_light' => $s('general', 'logo_light'),
            'primary_color' => $s('appearance', 'primary_color', '#E31E24'), 'secondary_color' => $s('appearance', 'secondary_color', '#0D0E10'),
            'font' => $s('appearance', 'font', 'cairo'),
            'phones' => $s('contact', 'phones', []), 'whatsapp_numbers' => $s('contact', 'whatsapp_numbers', []),
            'address' => $s('contact', 'address'), 'map_url' => $s('contact', 'map_url'), 'links' => $s('social', 'links', []),
            'modules' => array_keys(array_filter(array_combine(array_keys(self::MODULES), array_map(fn ($k) => (bool) $s(...explode('.', $k)), array_keys(self::MODULES))))),
            'visible' => Category::query()->where('is_visible', true)->pluck('id')->map(fn ($id) => (string) $id)->all(),
            'new_categories' => [], 'brands' => [],
            'rebuild_menus' => false, 'home' => true,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Wizard::make([
                Step::make('الهوية والتواصل')->icon('heroicon-o-identification')->schema([
                    Section::make('الهوية')->columns(['default' => 1, 'md' => 2])->schema([
                        TextInput::make('site_name')->label('اسم الموقع')->required()->maxLength(80)->withHelp('system.setup'),
                        FileUpload::make('logo_light')->label('اللوجو')->image()->slim(600, 300)->disk('public')->directory('branding')->visibility('public')
                            ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])->maxSize(2048),
                        ColorPicker::make('primary_color')->label('اللون الأساسي')->required(),
                        ColorPicker::make('secondary_color')->label('اللون التاني')->required(),
                        Select::make('font')->label('الخط')->options(AppearanceSettings::fonts())->native(false)->required(),
                    ]),
                    Section::make('التواصل')->columns(['default' => 1, 'md' => 2])->schema([
                        Repeater::make('phones')->label('التليفونات')->columnSpanFull()->defaultItems(0)->columns(3)->addActionLabel('إضافة رقم')->schema([
                            TextInput::make('label')->label('اسم الرقم')->required()->maxLength(50),
                            TextInput::make('number')->label('الرقم')->tel()->required()->regex('/^[0-9+\s\-]{6,20}$/'),
                            Toggle::make('visible')->label('يظهر')->default(true)->inline(false),
                        ]),
                        Repeater::make('whatsapp_numbers')->label('واتساب')->columnSpanFull()->defaultItems(0)->columns(3)->addActionLabel('إضافة رقم واتساب')->schema([
                            TextInput::make('label')->label('اسم الرقم')->required()->maxLength(50),
                            TextInput::make('number')->label('الرقم')->tel()->required()->regex('/^\d{10,15}$/')
                                ->dehydrateStateUsing(fn (?string $state) => preg_match('/^0(1\d{9})$/', (string) $state, $m) ? '20' . $m[1] : $state)
                                ->helperText('010… بيتحوّل لوحده لـ 2010…'),
                            Toggle::make('visible')->label('يظهر')->default(true)->inline(false),
                        ]),
                        TextInput::make('address')->label('العنوان')->maxLength(250),
                        TextInput::make('map_url')->label('لينك الخريطة (جوجل ماب)')->url()->maxLength(500),
                        Repeater::make('links')->label('السوشيال')->columnSpanFull()->defaultItems(0)->columns(3)->addActionLabel('إضافة منصة')->schema([
                            Select::make('platform')->label('المنصة')->options(SocialSettings::platforms())->required()->native(false),
                            TextInput::make('url')->label('الرابط')->required()->maxLength(500)->regex('~^(#|https?://\S+)$~')
                                ->validationMessages(['regex' => 'اكتب الرابط كامل (https://…) أو # لو لسه مفيش'])->helperText('# = لسه مفيش رابط'),
                            Toggle::make('visible')->label('يظهر')->default(true)->inline(false),
                        ]),
                    ]),
                ]),

                Step::make('المديولات')->icon('heroicon-o-puzzle-piece')->schema([
                    CheckboxList::make('modules')->label('اللي هيشتغل في الموقع')->options(self::MODULES)->columns(['default' => 1, 'md' => 2])
                        ->withHelp('system.setup_modules')
                        ->helperText('المخزون والمشتريات والتقارير شغالين دايمًا (الأسعار ووضع الأسعار معتمدين عليهم). أي مديول تقدر تفتحه أو تقفله بعدين من شاشته.'),
                ]),

                Step::make('الأقسام والماركات')->icon('heroicon-o-squares-2x2')->schema([
                    CheckboxList::make('visible')->label('الأقسام اللي تظهر في الموقع')->options(fn () => self::categoryOptions())
                        ->columns(['default' => 1, 'md' => 3])->bulkToggleable()->withHelp('system.setup_catalog'),
                    Repeater::make('new_categories')->label('أقسام جديدة')->defaultItems(0)->columns(2)->addActionLabel('إضافة قسم')->schema([
                        TextInput::make('name')->label('اسم القسم')->required()->maxLength(100),
                        Select::make('parent_id')->label('جوه قسم')->placeholder('قسم رئيسي')->native(false)
                            ->options(fn () => Category::query()->whereNull('parent_id')->orderBy('sort_order')->pluck('name', 'id')),
                    ]),
                    TagsInput::make('brands')->label('ماركات (اكتب واضغط Enter)')->placeholder('Michelin')
                        ->helperText('اللي موجود قبل كده ما بيتكررش.'),
                ]),

                Step::make('المراجعة والتوليد')->icon('heroicon-o-sparkles')->schema([
                    Toggle::make('rebuild_menus')->label('ابني القوايم من جديد (حتى لو فيها روابط)')->inline(false)->live()
                        ->helperText('مقفولة = القايمة اللي فيها روابط ما بتتلمسش.'),
                    Toggle::make('home')->label('اعمل رئيسية جديدة')->inline(false)->live()
                        ->helperText('بتتعمل مسودة تراجعها وتنشرها — إلا لو مفيش رئيسية منشورة خالص.'),
                    Placeholder::make('plan')->label('اللي هيتعمل لما تضغط "احفظ وولّد الموقع"')->columnSpanFull()
                        ->content(fn (Get $get) => self::planHtml($this->options(['rebuild_menus' => $get('rebuild_menus'), 'home' => $get('home'), 'modules' => $get('modules'),
                            'visible' => $get('visible'), 'new_categories' => $get('new_categories'), 'brands' => $get('brands')]))),
                ]),
            ])->submitAction(new HtmlString(Blade::render('<x-filament::button type="submit" size="lg" icon="heroicon-o-sparkles">احفظ وولّد الموقع</x-filament::button>')))
                ->skippable(fn () => self::completed()),
        ]);
    }

    /** "جنوط ← أستوكات" … */
    public static function categoryOptions(): array
    {
        $all = Category::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'parent_id', 'name'])->groupBy(fn ($c) => (int) $c->parent_id);
        $out = [];
        $walk = function (int $parent, string $prefix) use (&$walk, &$out, $all) {   // كل المستويات: "جنوط ← أستوكات ← …"
            foreach ($all[$parent] ?? [] as $c) {
                $out[$c->id] = $prefix . $c->name;
                $walk($c->id, $prefix . $c->name . ' ← ');
            }
        };
        $walk(0, '');

        return $out;
    }

    /** الخيارات للمحرك من حالة الفورم */
    private function options(array $d): array
    {
        return [
            'rebuild_menus' => (bool) ($d['rebuild_menus'] ?? false),
            'home' => (bool) ($d['home'] ?? true),
            'settings' => array_combine(array_keys(self::MODULES), array_map(fn ($k) => in_array($k, $d['modules'] ?? [], true), array_keys(self::MODULES))),
            'categories' => ['visible' => $d['visible'] ?? [], 'new' => array_values(array_filter($d['new_categories'] ?? [], fn ($c) => filled($c['name'] ?? null)))],
            'brands' => array_values($d['brands'] ?? []),
        ];
    }

    private static function planHtml(array $opt): HtmlString
    {
        $rows = array_map(fn ($r) => '<li style="margin:.2rem 0">' . ($r[0] === 'do' ? '✚ ' : '<span style="opacity:.6">· ') . e($r[1]) . ($r[0] === 'do' ? '' : '</span>') . '</li>', SiteGenerator::plan($opt));

        return new HtmlString('<ul style="list-style:none;padding:0;margin:0">' . implode('', $rows) . '</ul>'
            . '<p style="margin-top:.6rem;opacity:.75">قبل أي تغيير بتتاخد نسخة احتياطية، وتقدر ترجع منها من هنا.</p>');
    }

    private function put(string $group, string $name, mixed $value): void
    {
        DB::table('settings')->updateOrInsert(['group' => $group, 'name' => $name],
            ['payload' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'locked' => false]);
    }

    public function finish(): void
    {
        $d = $this->form->getState();
        DB::transaction(function () use ($d) {
            foreach (['site_name', 'logo_light'] as $k) {
                $this->put('general', $k, $d[$k] ?? null);
            }
            if (blank(SiteGenerator::setting('general', 'logo_dark'))) {
                $this->put('general', 'logo_dark', $d['logo_light'] ?? null);
            }
            foreach (['primary_color', 'secondary_color', 'font'] as $k) {
                $this->put('appearance', $k, $d[$k]);
            }
            foreach (['phones', 'whatsapp_numbers', 'address', 'map_url'] as $k) {
                $this->put('contact', $k, $d[$k] ?? ($k === 'phones' || $k === 'whatsapp_numbers' ? [] : null));
            }
            $this->put('social', 'links', array_map(fn ($l) => $l + ['label' => null], $d['links'] ?? []));
            foreach (array_keys(self::MODULES) as $k) {
                [$g, $n] = explode('.', $k);
                $this->put($g, $n, in_array($k, $d['modules'] ?? [], true));
            }
        });

        try {
            $r = SiteGenerator::run($this->options($d));
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->danger()->title('الإعدادات اتحفظت، بس التوليد ما كملش')->body($e->getMessage())->persistent()->send();

            return;
        }
        $this->put('setup', 'completed', true);
        $this->result = ['backup' => $r['backup'], 'log' => $r['log'], 'layout' => $r['layout']?->id, 'published' => (bool) $r['layout']?->is_published];
        Notification::make()->success()->title('✨ الموقع اتولّد')->body('الإعدادات اتحفظت والهيكل اتبنى — شوف التفاصيل تحت.')->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('skip')->label('تخطّي المعالج')->color('gray')->icon('heroicon-o-forward')
                ->visible(fn () => ! self::completed())
                ->requiresConfirmation()->modalDescription('المعالج مش هيفتح لوحده تاني. تقدر ترجعله في أي وقت من النظام ← معالج الإعداد.')
                ->action(function () {
                    $this->put('setup', 'completed', true);
                    $this->redirect(filament()->getUrl());
                }),
            Action::make('restore')->label('رجوع لنسخة سابقة')->color('gray')->icon('heroicon-o-arrow-uturn-left')
                ->visible(fn () => count(self::backups()) > 0)
                ->schema([Select::make('file')->label('النسخة')->options(fn () => self::backups())->required()->native(false)])
                ->requiresConfirmation()->modalDescription('القوايم وظهور الأقسام يرجعوا زي ما كانوا، واللي اتعمل جديد يتمسح (لو مش مستخدم).')
                ->action(function (array $data) {
                    try {
                        $kept = SiteGenerator::restore(base_path(SiteGenerator::BACKUP_DIR . '/' . basename((string) $data['file'])));
                    } catch (\InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }
                    Notification::make()->success()->title('رجعت ✓')->body($kept ? 'ما اتمسحش: ' . implode('، ', $kept) : null)->send();
                    $this->result = [];
                }),
        ];
    }

    /** [ملف => تاريخ] الأحدث الأول */
    public static function backups(): array
    {
        $files = glob(base_path(SiteGenerator::BACKUP_DIR . '/generate-*.json')) ?: [];
        rsort($files);

        return collect($files)->mapWithKeys(fn ($f) => [basename($f) => date('Y-m-d H:i:s', filemtime($f))])->all();
    }
}
