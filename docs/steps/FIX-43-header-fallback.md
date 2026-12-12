# FIX-43 — الهيدر على الموبايل
- الهيدر لونه كان `color-mix(...)` — على أجهزة آيفون اللي ما بتدعمهوش بيطلع شفاف، فملحوظة الشرح والمحتوى بيبانوا وراه وإنت بتنزل. بقى لون مصمت.
- بدائل لنفس الدالة في باقي الأماكن (الفوتر، الواجهة، الأيقونات، الفلتر المختار).
- `store.css` فيه FIX-40 و FIX-41.

## الأوامر
```bash
cd ~/elkhodary-dev
php artisan optimize:clear
```
بعدها على الكمبيوتر **Ctrl + F5**. لو لسه القديم ظاهر: Cloudflare ← Caching ← Purge ← Custom: `https://dev.elkhodary.net/css/store.css`
