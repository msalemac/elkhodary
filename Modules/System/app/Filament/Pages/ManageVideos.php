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

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('yt_sync')->label('اسحب من يوتيوب دلوقتي')->icon('heroicon-o-arrow-path')->color('gray')
                ->visible(fn () => app(VideoSettings::class)->youtube_auto)
                ->action(function () {
                    $r = \Modules\System\Support\YouTubeFeed::sync();
                    \Filament\Notifications\Notification::make()->{$r['ok'] ? 'success' : 'danger'}()->title($r['ok'] ? 'اتسحب ✓ ' . $r['msg'] : 'ما اتسحبش')->body($r['ok'] ? null : $r['msg'])->send();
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
