# FIX-48 — CLOSE-4: `help:check` ومجموعة `help` ما اتسجّلوش

**السبب:** وقت تجهيز CLOSE-4، تعديل `SystemServiceProvider` (تسجيل الأمر + مجموعة البيانات التجريبية) و`Maintenance` (زرار "فحص الشروحات") ما اتكتبش في الملفات — اتلغى من غير ما يبان لأن خطوة قبله فشلت في السكريبت. باقي CLOSE-4 سليم.
**الحل:** الملفين بالتعديل.
**درس (لينا):** أي سكريبت تجهيز بيتحقق إن كل تعديل اتكتب (grep على الملف) قبل الـ zip.

## الأوامر
```bash
cd ~/elkhodary-dev
php artisan optimize:clear
php artisan help:check --unused
php artisan demo:seed --only=help
```
