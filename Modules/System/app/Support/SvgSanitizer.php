<?php

namespace Modules\System\Support;

use Illuminate\Support\Facades\Storage;

/**
 * F-85: تنضيف SVG مرفوع — بيشيل أي كود (script · foreignObject · on…= · javascript: · روابط برّه).
 * الأيقونة بتتعرض كصورة (<image>) فمفيش كود بيشتغل في الموقع، والتنضيف عشان لو حد فتح الملف نفسه من الرابط.
 */
final class SvgSanitizer
{
    private const DROP = ['script', 'foreignobject', 'iframe', 'object', 'embed', 'audio', 'video', 'handler', 'listener'];

    public static function clean(string $svg): ?string
    {
        if (stripos($svg, '<!ENTITY') !== false || stripos($svg, '<!DOCTYPE') !== false) {
            return null;   // XXE / entity bombs
        }
        $dom = new \DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (! $ok || strtolower($dom->documentElement?->localName ?? '') !== 'svg') {
            return null;
        }
        $xp = new \DOMXPath($dom);
        foreach (iterator_to_array($xp->query('//*')) as $el) {
            if (in_array(strtolower($el->localName), self::DROP, true)) {
                $el->parentNode?->removeChild($el);

                continue;
            }
            foreach (iterator_to_array($el->attributes ?? []) as $attr) {
                $name = strtolower($attr->localName);
                $val = strtolower(preg_replace('/\s+/', '', (string) $attr->value));
                $isLink = in_array($name, ['href', 'src', 'action', 'formaction'], true);
                if (str_starts_with($name, 'on') || str_contains($val, 'javascript:') || str_contains($val, 'data:text/html')
                    || ($isLink && ! str_starts_with($val, '#')) || ($name === 'style' && (str_contains($val, 'url(') || str_contains($val, 'expression(')))) {
                    $el->removeAttributeNode($attr);
                }
            }
        }

        return $dom->saveXML($dom->documentElement);
    }

    /** بينضّف الملف مكانه — ولو مش SVG سليم بيتمسح ويرمي خطأ */
    public static function cleanFile(string $disk, string $path): void
    {
        $fs = Storage::disk($disk);
        $clean = self::clean((string) $fs->get($path));
        if ($clean === null) {
            $fs->delete($path);
            throw \Illuminate\Validation\ValidationException::withMessages(['path' => 'ملف SVG مش سليم — جرّب PNG أو احفظه من برنامج تاني.']);
        }
        $fs->put($path, $clean);
    }
}
