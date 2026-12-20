<?php

namespace Modules\System\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Settings\VideoSettings;
use Modules\System\Support\Nav;

class ManageVideos extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = VideoSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'الفيديوهات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('content');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('video');
    }

    public static function getNavigationSort(): ?int
    {
        return 3;
    }

    public function getTitle(): string
    {
        return 'فيديوهات المركز';
    }

    public function mount(): void
    {
        parent::mount();
        if ($m = session('tt')) {   // V-3: نتيجة ربط تيك توك
            \Filament\Notifications\Notification::make()->title($m)->{str_starts_with($m, '✔') ? 'success' : 'warning'}()->persistent()->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('tt_connect')->label('اربط حساب تيك توك')->icon('heroicon-o-link')->color('gray')
                ->visible(fn () => ($s = app(VideoSettings::class))->tiktok_auto && filled($s->tiktok_client_key))
                ->url(fn () => route('system.tiktok.connect')),
            \Filament\Actions\Action::make('yt_sync')->label('اسحب دلوقتي')->icon('heroicon-o-arrow-path')->color('gray')
                ->visible(fn () => ($s = app(VideoSettings::class))->youtube_auto || $s->instagram_auto || $s->tiktok_auto)
                ->action(function () {
                    $all = \Modules\System\Support\SocialFeeds::syncAll();   // V-3
                    $on = array_filter($all, fn ($r) => ! str_contains($r['msg'], 'مقفول'));
                    $lines = array_map(fn ($p, $r) => ($r['ok'] ? '✔ ' : '✘ ') . ['youtube' => 'يوتيوب', 'instagram' => 'إنستجرام', 'tiktok' => 'تيك توك'][$p] . ': ' . $r['msg'], array_keys($on), $on);
                    $ok = ! array_filter($on, fn ($r) => ! $r['ok']);
                    \Filament\Notifications\Notification::make()->{$ok ? 'success' : 'warning'}()->title($ok ? 'اتسحب ✓' : 'فيه منصة ما اتسحبتش')->body(implode("\n", $lines))->persistent(! $ok)->send();
                    $this->redirect(static::getUrl());
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        $isFile = fn (Get $get): bool => $get('source') === 'file';

        return $schema->components([
            Section::make('القسم')
                ->columns(2)
                ->schema([
                    Toggle::make('section_enabled')->label('قسم الفيديوهات يظهر في الموقع')->inline(false),
                    TextInput::make('section_title')->label('عنوان القسم')->maxLength(100)->placeholder('فيديوهات'),
                ]),

            // H-1: يوتيوب أوتوماتيك
            Section::make('▶ يوتيوب أوتوماتيك')->columns(['default' => 1, 'md' => 3])
                ->description('آخر فيديوهات القناة بتتضاف لوحدها كل 6 ساعات (من غير API key) — وبتظهر قبل اللي متضاف بإيدك')
                ->schema([
                    Toggle::make('youtube_auto')->label('شغال')->inline(false)->live()->withHelp('videos.youtube_auto'),
                    TextInput::make('youtube_channel')->label('القناة')->maxLength(200)->placeholder('https://www.youtube.com/@elkhodary أو UC…')
                        ->required(fn (Get $get) => (bool) $get('youtube_auto'))->withHelp('videos.youtube_channel'),
                    TextInput::make('youtube_limit')->label('كام فيديو')->numeric()->minValue(1)->maxValue(15)->default(6),
                    \Filament\Forms\Components\Placeholder::make('yt_status')->label('آخر سحب')->columnSpanFull()
                        ->content(fn () => ($s = app(VideoSettings::class))->youtube_synced_at
                            ? $s->youtube_synced_at . ' · ' . count($s->youtube_latest) . ' فيديو' . ($s->youtube_latest ? ' — آخرهم: ' . ($s->youtube_latest[0]['title'] ?? '') : '')
                            : 'لسه — احفظ ودوس "اسحب دلوقتي"'),
                ]),

            // V-3: إنستجرام أوتوماتيك
            Section::make('📸 إنستجرام أوتوماتيك')->columns(['default' => 1, 'md' => 3])->collapsible()
                ->description('آخر الريلز/الفيديوهات من حساب Business أو Creator — محتاج توكن من Meta (الخطوات في ⓘ). بيتسحب كل 6 ساعات، والتوكن بيتجدد لوحده.')
                ->schema([
                    Toggle::make('instagram_auto')->label('شغال')->inline(false)->live()->withHelp('videos.instagram_auto'),
                    TextInput::make('instagram_token')->label('Access token (طويل المدى)')->password()->revealable()->maxLength(500)
                        ->required(fn (Get $get) => (bool) $get('instagram_auto'))->helperText('بيتخزن متشفّر'),
                    TextInput::make('instagram_limit')->label('كام فيديو')->numeric()->minValue(1)->maxValue(15)->default(6),
                    \Filament\Forms\Components\Placeholder::make('instagram_status')->label('آخر سحب')->columnSpanFull()
                        ->content(fn () => ($s = app(VideoSettings::class))->instagram_error ? '⚠ ' . $s->instagram_error
                            : ($s->instagram_synced_at ? $s->instagram_synced_at . ' · ' . count($s->instagram_latest) . ' فيديو' : 'لسه — احفظ ودوس "اسحب دلوقتي"')),
                ]),

            // V-3: تيك توك أوتوماتيك
            Section::make('🎵 تيك توك أوتوماتيك')->columns(['default' => 1, 'md' => 3])->collapsible()
                ->description('آخر فيديوهات الحساب عن طريق TikTok Display API — محتاج تطبيق في TikTok for Developers متوافق عليه (الخطوات في ⓘ).')
                ->schema([
                    Toggle::make('tiktok_auto')->label('شغال')->inline(false)->live()->withHelp('videos.tiktok_auto'),
                    TextInput::make('tiktok_client_key')->label('Client key')->maxLength(100)->required(fn (Get $get) => (bool) $get('tiktok_auto')),
                    TextInput::make('tiktok_client_secret')->label('Client secret')->password()->revealable()->maxLength(200)->required(fn (Get $get) => (bool) $get('tiktok_auto')),
                    TextInput::make('tiktok_refresh_token')->label('Refresh token')->password()->revealable()->maxLength(500)
                        ->helperText('بيتملا لوحده من زرار "اربط حساب تيك توك" فوق (صالح سنة، وبيتجدد مع كل سحب)'),
                    \Filament\Forms\Components\Placeholder::make('tt_redirect')->label('Redirect URI (اكتبه في تطبيق تيك توك)')->columnSpanFull()
                        ->content(fn () => new \Illuminate\Support\HtmlString('<code dir="ltr">' . e(\Modules\System\Http\Controllers\TikTokConnectController::redirectUri()) . '</code>')),
                    TextInput::make('tiktok_limit')->label('كام فيديو')->numeric()->minValue(1)->maxValue(15)->default(6),
                    \Filament\Forms\Components\Placeholder::make('tiktok_status')->label('آخر سحب')->columnSpanFull()
                        ->content(fn () => ($s = app(VideoSettings::class))->tiktok_error ? '⚠ ' . $s->tiktok_error
                            : ($s->tiktok_synced_at ? $s->tiktok_synced_at . ' · ' . count($s->tiktok_latest) . ' فيديو' : 'لسه — احفظ ودوس "اسحب دلوقتي"')),
                ]),

            Section::make('الفيديوهات')
                ->description('روابط (يوتيوب، تيك توك…) أو ملف MP4 لحد 10MB · اسحب للترتيب')
                ->schema([
                    Repeater::make('items')
                        ->hiddenLabel()
                        ->schema([
                            TextInput::make('title')->label('العنوان')->required()->maxLength(150),
                            Select::make('source')->label('المصدر')->options(VideoSettings::sources())
                                ->required()->native(false)->live()->default('youtube'),
                            TextInput::make('url')->label('الرابط')->url()->maxLength(500)
                                ->placeholder('https://...')
                                ->required(fn (Get $get) => ! $isFile($get))
                                ->visible(fn (Get $get) => ! $isFile($get))
                                ->rule(fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                                    if ($get('source') === 'youtube' && $value && ! VideoSettings::youtubeId($value)) {
                                        $fail('رابط يوتيوب مش مفهوم — انسخ لينك الفيديو نفسه');
                                    }
                                }),
                            FileUpload::make('file')->label('ملف الفيديو (MP4)')
                                ->disk('public')->directory('videos')->visibility('public')
                                ->acceptedFileTypes(['video/mp4'])
                                ->maxSize(10240)
                                ->required(fn (Get $get) => $isFile($get))
                                ->visible(fn (Get $get) => $isFile($get)),
                            Toggle::make('visible')->label('يظهر')->default(true)->inline(false),
                        ])
                        ->columns(4)
                        ->reorderable()
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                        ->defaultItems(0)
                        ->addActionLabel('إضافة فيديو'),
                ]),
        ]);
    }
}
