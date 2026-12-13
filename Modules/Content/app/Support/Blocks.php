<?php

namespace Modules\Content\Support;

use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\HtmlString;

/**
 * 🧱 البلوكات المرتبة (S-2 — 01 §21): للخدمات والصفحات و"من نحن" — كلها اختيارية، والفاضي بيستخبى.
 *   Blocks::builder('blocks')        ← في فورم اللوحة
 *   Blocks::render($model->blocks)   ← في الموقع (view: site.blocks.render)
 * أنواع جديدة = سطر في TYPES + Block في builder() + @case في الـ view.
 */
final class Blocks
{
    public const TYPES = [
        'heading' => 'عنوان', 'text' => 'فقرة', 'bullets' => 'نقط', 'image' => 'صورة', 'image_text' => 'صورة جنب نص',
        'before_after' => 'قبل وبعد', 'video' => 'فيديو', 'faq' => 'سؤال وجواب', 'cta' => 'زرار تواصل',
    ];

    /** @var array<string, \Closure> أنواع زيادة من الموديولات (S-3: الأرقام · الفريق …) — name => fn (): Block */
    private static array $extra = [];

    public static function extend(string $type, string $label, \Closure $block): void
    {
        self::$extra[$type] = [$label, $block];
    }

    public static function builder(string $name = 'blocks'): Builder
    {
        $img = fn (string $field, string $label) => FileUpload::make($field)->label($label)->image()->disk('public')->directory('blocks')
            ->visibility('public')->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(4096);

        $blocks = [
            Block::make('heading')->label('عنوان')->icon('heroicon-o-h1')->schema([
                TextInput::make('text')->label('العنوان')->required()->maxLength(150),
                Select::make('level')->label('الحجم')->options(['h2' => 'كبير', 'h3' => 'متوسط'])->default('h2')->native(false),
            ]),
            Block::make('text')->label('فقرة')->icon('heroicon-o-bars-3-bottom-right')->schema([
                RichEditor::make('html')->label('النص')->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList', 'h3', 'blockquote', 'undo', 'redo']),
            ]),
            Block::make('bullets')->label('نقط')->icon('heroicon-o-list-bullet')->schema([
                TextInput::make('title')->label('عنوان (اختياري)')->maxLength(150),
                Textarea::make('items')->withHelp('content.blocks.bullets')->label('النقط — كل سطر نقطة')->rows(5)->required(),
                Select::make('style')->label('الشكل')->options(['check' => '✓ علامات صح', 'steps' => '① خطوات مرقّمة', 'dot' => '• نقط'])->default('check')->native(false),
            ]),
            Block::make('image')->label('صورة')->icon('heroicon-o-photo')->schema([
                $img('image', 'الصورة')->required(),
                TextInput::make('caption')->label('تعليق (اختياري)')->maxLength(200),
            ]),
            Block::make('image_text')->label('صورة جنب نص')->icon('heroicon-o-view-columns')->columns(2)->schema([
                $img('image', 'الصورة')->required(),
                Select::make('side')->label('الصورة')->options(['start' => 'يمين', 'end' => 'شمال'])->default('start')->native(false),
                TextInput::make('title')->label('عنوان')->maxLength(150)->columnSpanFull(),
                RichEditor::make('html')->label('النص')->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'undo', 'redo'])->columnSpanFull(),
            ]),
            Block::make('before_after')->label('قبل وبعد')->icon('heroicon-o-arrows-right-left')->columns(2)->schema([
                $img('before', 'قبل')->required()->withHelp('content.blocks.before_after'),
                $img('after', 'بعد')->required(),
                TextInput::make('caption')->label('تعليق')->maxLength(200)->columnSpanFull(),
            ]),
            Block::make('video')->label('فيديو')->icon('heroicon-o-play-circle')->schema([
                TextInput::make('url')->withHelp('content.blocks.video')->label('رابط يوتيوب')->url()->required()->maxLength(300)->placeholder('https://www.youtube.com/watch?v=…'),
                TextInput::make('caption')->label('عنوان (اختياري)')->maxLength(150),
            ]),
            Block::make('faq')->label('سؤال وجواب')->icon('heroicon-o-question-mark-circle')->schema([
                TextInput::make('title')->label('عنوان (اختياري)')->maxLength(150)->placeholder('أسئلة'),
                Repeater::make('items')->withHelp('content.blocks.faq')->label('الأسئلة')->defaultItems(1)->schema([
                    TextInput::make('q')->label('السؤال')->required()->maxLength(250),
                    Textarea::make('a')->label('الجواب')->rows(3)->required(),
                ]),
            ]),
            Block::make('cta')->label('زرار تواصل')->icon('heroicon-o-chat-bubble-left-right')->schema([
                TextInput::make('title')->label('العنوان')->maxLength(150)->placeholder('محتاج الخدمة دي؟'),
                TextInput::make('text')->label('سطر تحت')->maxLength(250),
                TextInput::make('button')->label('نص الزرار')->maxLength(40)->placeholder('كلّمنا على واتساب'),
                TextInput::make('url')->withHelp('content.blocks.cta')->label('رابط (اختياري)')->maxLength(300)->helperText('فاضي = واتساب برسالة باسم الصفحة'),
            ]),
        ];
        foreach (self::$extra as $type => [$label, $make]) {
            $blocks[] = $make();
        }

        return Builder::make($name)->label('البلوكات')->blocks($blocks)->collapsible()->cloneable()->blockNumbers(false)
            ->addActionLabel('+ بلوك')->reorderableWithButtons()->columnSpanFull();
    }

    /** @param  array<int, array{type:string, data:array}>|null  $blocks */
    public static function render(?array $blocks, array $context = []): HtmlString
    {
        $blocks = array_values(array_filter((array) $blocks, fn ($b) => is_array($b) && ! empty($b['type'])));
        if (! $blocks) {
            return new HtmlString('');
        }

        return new HtmlString(view('site.blocks.render', ['blocks' => $blocks, 'ctx' => $context])->render());
    }

    /** أسئلة البلوكات (لـ Schema FAQPage) */
    public static function faqs(?array $blocks): array
    {
        return collect((array) $blocks)->where('type', 'faq')->flatMap(fn ($b) => (array) ($b['data']['items'] ?? []))
            ->filter(fn ($i) => filled($i['q'] ?? null) && filled($i['a'] ?? null))->values()->all();
    }

    /** HTML المحرر بعد التنضيف — نفس طريقة الصفحات (Page::safeContent) */
    public static function html(?string $html): HtmlString
    {
        $html = (string) $html;
        $clean = \Illuminate\Support\Str::hasMacro('sanitizeHtml')
            ? (string) \Illuminate\Support\Str::of($html)->sanitizeHtml()
            : strip_tags($html, '<p><br><h2><h3><h4><strong><b><em><i><u><s><a><ul><ol><li><blockquote><img><hr><figure><figcaption>');
        // من غير أي on*= أو javascript: (المحتوى من اللوحة، بس احتياط)
        $clean = preg_replace(['/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '/(href|src)\s*=\s*([\'"])\s*javascript:[^\2]*?\2/i'], ['', '$1="#"'], $clean);

        return new HtmlString($clean);
    }

    public static function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $text))));
    }

    public static function storageUrl(?string $path): ?string
    {
        return $path ? \Illuminate\Support\Facades\Storage::disk('public')->url($path) : null;
    }
}
