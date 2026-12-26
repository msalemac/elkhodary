<?php

namespace Modules\Services\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * F-82: روابط الخدمات وأقسامها بالإنجليزي + ثابتة:
 *   - رابط جديد ← إنجليزي من الاسم (أو اللي المدير كتبه)
 *   - أي تغيير في الرابط ← تحويل 301 تلقائي من القديم للجديد (جدول redirects — بيبان في المحتوى ← التحويلات)
 *   - services:english-links ← تحويل الروابط العربي القديمة لإنجليزي (مرة واحدة)
 */
final class ServiceLinks
{
    /** الرابط العربي القديم ← الإنجليزي (الخدمات والأقسام اللي جت مع الموقع) */
    public const SERVICES = [
        'ضبط-زوايا-hunter' => 'wheel-alignment-hunter',
        'عفشة' => 'suspension',
        'خرط-طنابير' => 'drum-machining',
        'خرط-طنابير-وديسكات-الفرامل' => 'brake-drum-disc-machining',
        'فتح-وقفل-الشاسيه' => 'chassis-adjustment',
        'استعدال-الأكس-الخلفي' => 'rear-axle-straightening',
        'ترصيص-hunter' => 'wheel-balancing-hunter',
        'فك-وتركيب' => 'tire-mounting',
        'لحام-كاوتش' => 'tire-repair',
        'البلوف' => 'tire-valves',
        'استعدال-جنوط' => 'rim-straightening',
        'لحام-أرجون' => 'argon-welding',
        'تشكيل-هاند-ميد' => 'handmade-rim-reshaping',
        'إزالة-خرابيش' => 'rim-scratch-removal',
        'دهان-فرن' => 'oven-painting',
        'تكويد-حساسات' => 'tpms-coding',
        'برمجة-حساسات' => 'tpms-programming',
        'صيانة-حساسات' => 'tpms-maintenance',
    ];

    public const CATEGORIES = [
        'الزوايا-والعفشة' => 'alignment-suspension',
        'الكاوتش' => 'tires',
        'تجديد-الجنوط' => 'rim-refurbishing',
        'الحساسات-tpms' => 'tpms-sensors',
    ];

    /** الطريقة القديمة (عربي زي ما هو) — للبحث عن السجلات القديمة وأقسام الأسئلة (روابط داخلية #) */
    public static function legacy(?string $s): string
    {
        $s = trim(preg_replace('/[^\p{Arabic}\p{L}\p{N}]+/u', '-', mb_strtolower((string) $s)), '-');

        return $s !== '' ? mb_substr($s, 0, 150) : 'service-' . substr(md5((string) microtime()), 0, 6);
    }

    /** الرابط الإنجليزي لاسم (من القايمة لو موجود، وإلا من الاسم) */
    public static function english(string $name, array $map): string
    {
        return $map[self::legacy($name)] ?? self::slug($name);
    }

    /** السجل بالاسم القديم أو الجديد (الـ seeders ما يعملوش مكرر بعد التحويل) */
    public static function find(string $class, string $name, array $map): ?Model
    {
        return $class::query()->whereIn('slug', [self::legacy($name), self::english($name, $map)])->first();
    }

    /** إنجليزي صغير وأرقام وشرطة (العربي بيتحوّل حروف لاتيني) */
    public static function slug(?string $s, string $fallback = 'service'): string
    {
        $out = mb_substr(Str::slug((string) $s), 0, 150);

        return $out !== '' ? $out : $fallback . '-' . substr(md5((string) microtime()), 0, 6);
    }

    /** بعد الحفظ: الرابط اتغيّر ← تحويل من القديم للجديد (والعكس لو كان موجود يتشال عشان ما يبقاش لف) */
    public static function remember(Model $m, string $prefix): void
    {
        if (! $m->wasChanged('slug') || blank($old = $m->getOriginal('slug')) || ! Schema::hasTable('redirects')) {
            return;
        }
        $redirect = \Modules\Content\Models\Redirect::class;
        if (! class_exists($redirect)) {
            return;
        }
        $from = $redirect::normalizePath($prefix . $old);
        $to = $redirect::normalizePath($prefix . $m->slug);
        $redirect::query()->where('from_path', $to)->delete();
        $redirect::query()->updateOrCreate(['from_path' => $from], ['to_url' => $to, 'status_code' => 301, 'is_active' => true]);
        $redirect::query()->where('to_url', $from)->update(['to_url' => $to]);   // تحويلات أقدم بتشاور على القديم ← على طول للجديد
    }

    /** الرابط مش موجود ← فيه تحويل ليه؟ (المسار متطابق مع route فالـ fallback مابيشتغلش) */
    public static function redirectFor(string $path): ?\Illuminate\Http\RedirectResponse
    {
        $redirect = \Modules\Content\Models\Redirect::class;
        if (! class_exists($redirect)) {
            return null;
        }
        $r = $redirect::active()->where('from_path', $redirect::normalizePath($path))->first();

        return $r ? redirect()->to(str_starts_with($r->to_url, '/') ? url($r->to_url) : $r->to_url, $r->status_code === 302 ? 302 : 301) : null;
    }
}
