# FIX-55 — H-3 وقّع كل أوامر artisan

**الخطأ:** `Cannot redeclare static Filament\Pages\Page::$layout as non static …HomeDevices::$layout`
**السبب:** صفحة "معاينة بالأجهزة" كان فيها خاصية اسمها `$layout` (رقم النسخة)، والاسم ده محجوز في `Filament\Pages\Page` كخاصية static. PHP بيرفض الملف، فأي أمر artisan وأي صفحة في اللوحة بيوقع.
**الحل:** الخاصية بقت `$lid` بـ `#[Url(as: 'layout')]`، فالرابط فضل زي ما هو (`?layout=5`).
**اتعلّمنا:** في صفحات Filament ما نستخدمش أسماء خصائص زي `$layout` أو `$view` أو `$title` أو `$slug` أو `$icon` (محجوزة).
