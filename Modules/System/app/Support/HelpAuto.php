<?php

namespace Modules\System\Support;

use Filament\Forms\Components\Field;
use Filament\Tables\Columns\Column;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * D-4: ⓘ لكل خانة وعمود في اللوحة — من غير ما حد يكتب withHelp في كل حتة.
 *
 * الترتيب: withHelp('key') الصريح ← f.{الشاشة}.{الخانة} ← f.{الخانة} (شرح عام) ← شرح بيتكتب لوحده من اسم الخانة ونوعها.
 * الأعمدة: c.{الشاشة}.{العمود} ← f.{الشاشة}.{العمود} ← f.{العمود} ← لوحده.
 * الشروحات المتولّدة متسجّلة في Modules/{X}/help/fields.php (help:fields) — بتتعدّل من مركز الشروحات زي أي شرح.
 */
final class HelpAuto
{
    /** الخانات اللي اتعملها withHelp صريح (عشان ما يبقاش فيه ⓘ اتنين) */
    private static ?\WeakMap $explicit = null;

    public static function markExplicit(object $component): void
    {
        self::$explicit ??= new \WeakMap;
        self::$explicit[$component] = true;
    }

    public static function isExplicit(object $component): bool
    {
        return isset(self::$explicit[$component]);
    }

    /** اسم الشاشة كمفتاح: ItemResource ← item · ManageStore ← manage_store · VariantsRelationManager ← variants_relation_manager */
    public static function ctxFromClass(?string $class): ?string
    {
        if (! $class) {
            return null;
        }
        if (method_exists($class, 'getResource')) {
            $class = $class::getResource();
        }

        return Str::snake(preg_replace('/Resource$/', '', class_basename($class)));
    }

    /** شاشات المشروع بس (Modules\ و App\) */
    public static function ours(?string $class): bool
    {
        return $class !== null && (str_starts_with($class, 'Modules\\') || str_starts_with($class, 'App\\'));
    }

    public static function normalize(string $name): string
    {
        return str_replace(['.', '-'], '_', $name);
    }

    /** @return string[] */
    public static function fieldKeys(?string $ctx, string $name): array
    {
        $n = self::normalize($name);
        $last = self::normalize(Str::afterLast($name, '.'));

        return array_values(array_unique(array_filter([$ctx ? "f.{$ctx}.{$n}" : null, "f.{$n}", $last !== $n ? "f.{$last}" : null])));
    }

    // ───────────────────────────── الخانات

    public static function forField(Field $field): ?\Filament\Actions\Action
    {
        // hintActions تانية غير بتاعتنا (من غير ما نقيّمها — وإلا بتلف على نفسها)
        $others = (fn () => count($this->hintActions))->call($field) > 1;
        if ($others || self::isExplicit($field) || $field instanceof \Filament\Forms\Components\Hidden || $field->isLabelHidden()) {
            return null;
        }
        $label = trim(strip_tags((string) $field->getLabel()));
        if ($label === '') {
            return null;
        }
        $lw = rescue(fn () => $field->getLivewire()::class, null, false);
        if (! self::ours($lw)) {
            return null;   // شاشات الباكدجات (Shield…) بتلف على الخانات وما بتستحملش أكشن زيادة
        }
        $ctx = self::ctxFromClass($lw);
        foreach (self::fieldKeys($ctx, $field->getName()) as $key) {
            if (($h = Help::get($key)) !== null) {
                return Help::actionFor($h, $key);
            }
        }

        $key = 'auto.' . ($ctx ?? 'x') . '.' . self::normalize($field->getName());

        return Help::actionFor(self::compose(class_basename($field), $label, $field->getName()) + ['key' => $key], $key);
    }

    // ───────────────────────────── الأعمدة

    /** [title, short, staff] للعمود أو null */
    public static function forColumn(Column $column): ?array
    {
        $label = trim(strip_tags((string) $column->getLabel()));
        if ($label === '' || $column->isHidden()) {
            return null;
        }
        $lw = rescue(fn () => $column->getTable()->getLivewire()::class, null, false);
        if (! self::ours($lw)) {
            return null;
        }
        $ctx = self::ctxFromClass($lw);
        $n = self::normalize($column->getName());
        foreach (array_merge($ctx ? ["c.{$ctx}.{$n}"] : [], self::fieldKeys($ctx, $column->getName()), ["c.{$n}"]) as $key) {
            if (($h = Help::get($key)) !== null) {
                return $h;
            }
        }

        return self::compose(class_basename($column), $label, $column->getName());
    }

    public static function columnTooltip(Column $column): ?HtmlString
    {
        $h = self::forColumn($column);
        if (! $h) {
            return null;
        }
        $body = trim((string) ($h['short'] ?? ''));
        $more = trim((string) ($h['body_staff'] ?? ''));

        return new HtmlString('<b>' . e($h['title']) . '</b>' . ($body !== '' ? '<br>' . e($body) : '')
            . ($more !== '' && $more !== $body ? '<br><span style="opacity:.8">' . nl2br(e(Str::limit($more, 260))) . '</span>' : ''));
    }

    // ───────────────────────────── الكتابة لوحدها (آخر حل)

    /** شرح من نوع الخانة واسمها — بنفس شكل Help::get() */
    public static function compose(string $type, string $label, string $name): array
    {
        $n = Str::afterLast(strtolower($name), '.');
        $isDate = str_ends_with($n, '_at') || str_contains($n, 'date') || in_array($n, ['from', 'to', 'starts_at', 'ends_at'], true);
        [$short, $staff] = match (true) {
            (str_contains($type, 'Toggle') && ! str_contains($type, 'Buttons')) || $type === 'Checkbox' || ($type === 'IconColumn' && str_starts_with($n, 'is_'))
                => ["شغّال = أيوه · مقفول = لأ", "«{$label}»: علّمها لو الكلام ده ينطبق، وسيبها مقفولة لو لأ. التغيير بيسري بعد الحفظ."],
            $type === 'IconColumn' => ["✓ = أيوه · ✗ أو فاضي = لأ", "عمود «{$label}» — بيتغيّر من شاشة التعديل."],
            str_contains($type, 'Select') || $type === 'Radio' || $type === 'ToggleButtons' => ["اختار {$label} من القايمة", "«{$label}»: اختار من الموجود — لو مش لاقي اللي عايزه، ضيفه الأول من شاشته."],
            $type === 'CheckboxList' => ["علّم كل اللي ينطبق", "«{$label}»: ممكن تختار أكتر من واحد."],
            str_contains($type, 'FileUpload') || str_contains($type, 'MediaLibrary') => ["ارفع {$label}", "«{$label}»: صورة واضحة (JPG/PNG/WebP). الحجم الكبير بيتصغّر لوحده."],
            $type === 'Repeater' || $type === 'Builder' => ["أضف سطر لكل واحد", "«{$label}»: \"إضافة\" لسطر جديد، واسحب السطور عشان ترتّبها."],
            in_array($type, ['RichEditor', 'Textarea', 'MarkdownEditor'], true) => ["اكتب {$label}", "«{$label}»: اكتب بالعربي ببساطة. سطر جديد بـ Enter."],
            $type === 'TagsInput' => ["اكتب وبعدين Enter", "«{$label}»: كل قيمة لوحدها — اكتبها واضغط Enter."],
            $isDate => ["اختار التاريخ", "«{$label}»: اختار من النتيجة."],
            str_contains($n, 'phone') || str_contains($n, 'mobile') || str_contains($n, 'whatsapp') => ["رقم موبايل (11 رقم)", "«{$label}»: 01xxxxxxxxx — من غير مسافات أو +2."],
            str_contains($n, 'email') => ["الإيميل", "«{$label}»: إيميل صحيح زي name@example.com."],
            str_contains($n, 'url') || str_contains($n, 'link') => ["رابط كامل", "«{$label}»: يبدأ بـ https:// — أو رابط داخلي يبدأ بـ /."],
            str_contains($n, 'price') || str_contains($n, 'total') || str_contains($n, 'amount') || str_contains($n, 'cost') => ["بالجنيه", "«{$label}»: رقم بالجنيه المصري."],
            str_contains($n, 'qty') || str_ends_with($n, '_count') || str_contains($n, 'count') => ["العدد", "«{$label}»: رقم."],
            str_contains($n, 'sort') || $n === 'position' => ["الترتيب — الأصغر الأول", "«{$label}»: 1 بيظهر قبل 2. أو اسحب السطر في الجدول."],
            str_contains($n, 'note') => ["ملاحظات داخلية", "«{$label}»: للفريق بس — العميل ما بيشوفهاش."],
            str_contains($n, 'slug') => ["الرابط (إنجليزي)", "«{$label}»: فاضي = من الاسم. ما تغيّروش بعد ما تنشر اللينك."],
            str_starts_with($type, 'Text') && str_ends_with($type, 'Column') => ["عمود {$label}", "عمود «{$label}» في الجدول — اضغط على العنوان عشان ترتّب (لو متاح)، والبحث فوق بيدوّر فيه (لو متاح)."],
            default => ["اكتب {$label}", "«{$label}»: اكتبه زي ما هو — والحفظ تحت."],
        };

        return ['area' => 'panel', 'title' => $label, 'short' => $short, 'body_staff' => $staff, 'body_customer' => null,
            'examples_ok' => [], 'examples_bad' => [], 'image' => null, 'is_visible' => true];
    }
}
