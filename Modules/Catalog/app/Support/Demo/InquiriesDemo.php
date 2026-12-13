<?php

namespace Modules\Catalog\Support\Demo;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Customer;
use Modules\Catalog\Models\Inquiry;
use Modules\Catalog\Models\Item;
use Modules\System\Support\Demo;

/**
 * 🧪 مجموعة "inquiries" (CLOSE-2): 40 استفسار على 30 يوم بكل الحالات والقنوات + 60 ضغطة واتساب
 *   php artisan demo:seed --only=inquiries   ·   المسح: php artisan demo:clear
 * الأرقام وهمية (01099xxxxxx) — ما تتبعتش ليها رسايل.
 */
final class InquiriesDemo
{
    private const NAMES = ['أحمد سمير', 'محمود عادل', 'كريم فتحي', 'مصطفى السيد', 'عمرو حسن', 'يوسف إبراهيم', 'هاني رمضان', 'إسلام نبيل',
        'شريف مجدي', 'طارق عبد الله', 'وليد صلاح', 'حسام جمال', 'محمد ربيع', 'أيمن شوقي', 'سامح فاروق', 'رامي عاطف'];

    private const SUBJECTS = ['جنط 17 لتوسان', 'كاوتش 205/55R16 لإلنترا', 'طقم جنوط 18 BBS', 'فلانشات طرد 20 مم', 'كاوتش ميشلان 225/45R17',
        'صواميل جنط مخروطي', 'جنط 15 لفيرنا', 'رينج سنتر 73.1', 'كاوتش استيراد مستعمل', 'تكبير جنط سبورتاج'];

    public static function seed(?\Illuminate\Console\Command $cmd = null): void
    {
        $items = Item::query()->where('status', 'available')->inRandomOrder()->limit(15)->get(['id', 'code', 'title']);
        $users = DB::table('users')->where('is_active', true)->pluck('id')->all() ?: [null];
        $govs = ['الإسماعيلية', 'القاهرة', 'السويس', 'بورسعيد', 'الشرقية', null];
        // التوزيع: 8 جديد · 7 اتكلّمنا · 5 اتسعّر · 11 اتباع · 9 ضاع
        $plan = array_merge(array_fill(0, 8, 'new'), array_fill(0, 7, 'contacted'), array_fill(0, 5, 'priced'), array_fill(0, 11, 'won'), array_fill(0, 9, 'lost'));
        $lost = ['price', 'price', 'not_available', 'elsewhere', 'no_answer', 'just_asking', 'later', 'price', 'other'];
        $channels = ['site', 'site', 'site', 'site', 'whatsapp', 'whatsapp', 'phone', 'phone', 'walkin', 'social'];

        foreach ($plan as $n => $status) {
            $at = now()->subDays(match ($status) { 'new' => random_int(0, 2), 'contacted' => random_int(1, 6), default => random_int(3, 29) })
                ->setTime(random_int(10, 21), random_int(0, 59));
            $phone = '01099' . str_pad((string) (100000 + $n * 137), 6, '0', STR_PAD_LEFT);
            $name = self::NAMES[$n % count(self::NAMES)];
            $customer = Demo::create(Customer::class, ['name' => $name, 'phone' => $phone, 'governorate' => $govs[$n % count($govs)], 'last_contact_at' => $at]);
            $item = $n % 3 === 0 ? null : $items->get($n % max(1, $items->count()));
            $channel = $channels[$n % count($channels)];
            $handler = $status === 'new' ? null : $users[$n % count($users)];
            Demo::create(Inquiry::class, [
                'customer_id' => $customer->id, 'item_id' => $item?->id, 'name' => $name, 'phone' => $phone, 'governorate' => $customer->governorate,
                'subject' => $item ? $item->title . ' (' . $item->code . ')' : self::SUBJECTS[$n % count(self::SUBJECTS)],
                'message' => $n % 4 === 0 ? 'عايز أعرف السعر والمتاح، ولو فيه تركيب في المركز.' : null,
                'preferred_time' => $channel === 'site' ? ['now', 'morning', 'afternoon', 'evening'][$n % 4] : null,
                'source' => $channel === 'site' ? 'callback' : 'panel', 'channel' => $channel, 'status' => $status,
                'handled_by' => $handler,
                'contacted_at' => $status === 'new' ? null : (clone $at)->addHours(random_int(1, 20)),
                'priced_at' => in_array($status, ['priced', 'won'], true) ? (clone $at)->addDay() : null,
                'closed_at' => in_array($status, ['won', 'lost'], true) ? (clone $at)->addDays(random_int(1, 3)) : null,
                'lost_reason' => $status === 'lost' ? $lost[$n % count($lost)] : null,
            ], ['created_at' => $at, 'updated_at' => $at]);
        }

        // 60 ضغطة واتساب (أكتر حاجة من صفحة الطقم)
        $pages = ['item', 'item', 'item', 'item', 'category', 'category', 'home', 'home', 'fitment', 'contact'];
        $ids = [];
        for ($i = 0; $i < 60; $i++) {
            $page = $pages[$i % count($pages)];
            $item = $page === 'item' ? $items->get($i % max(1, $items->count())) : null;
            $ids[] = DB::table('wa_clicks')->insertGetId([
                'page' => $page, 'path' => $page === 'home' ? '/' : ($page === 'fitment' ? '/fitment' : ($page === 'contact' ? '/contact' : null)),
                'item_id' => $item?->id, 'visitor' => substr(sha1('demo' . $i), 0, 16), 'created_at' => now()->subDays(random_int(0, 29))->subMinutes(random_int(0, 600)),
            ]);
        }
        Demo::rows('wa_clicks', $ids);
        $cmd?->line('   40 استفسار · 60 ضغطة واتساب');
    }
}
