# FIX-88 — www → elkhodary.net · https · هيدرز أمان · H1 في /fitment

## اللي اتعمل
- `public/.htaccess`:
  - `www.elkhodary.net` (http أو https) ← 301 ← `https://elkhodary.net` في خطوة واحدة.
  - `http://` ← 301 ← `https://`.
  - `/.well-known/` مستثناة (تجديد شهادة AutoSSL).
  - هيدرز: nosniff · X-Frame-Options SAMEORIGIN · Referrer-Policy · Permissions-Policy · HSTS (5 دقايق بس، وعلى https بس).
- `/fitment`: عنوان "اختار لعربيتك" بقى H1 (الرئيسية والأقسام فاضل H2).

اتجرّب على Apache محلي (http/https · apex/www · .well-known · .env 403 · الهيدرز).

## الأوامر
```
cd ~/elkhodary
~/bin/php artisan view:clear && ~/bin/php artisan optimize
curl -sI http://www.elkhodary.net/rims | grep -iE "^HTTP|location"     # 301 → https://elkhodary.net/rims
curl -sI https://www.elkhodary.net/rims | grep -iE "^HTTP|location"    # 301 → https://elkhodary.net/rims
curl -sI https://elkhodary.net/ | grep -iE "^HTTP|strict|x-frame|x-content|referrer|permissions"
```

## بعد أسبوع من غير مشاكل
في `public/.htaccess` غيّر `max-age=300` لـ `max-age=31536000` (سنة) — ومن غير `preload`.

## لو حصلت مشكلة
- التحويل بيلف (too many redirects): ابعت ناتج `curl -sI` — وشيل سطور FIX-88 من أول `RewriteEngine On` مؤقتًا.
- لو "Force HTTPS Redirect" متفعّل في cPanel ← Domains: ممكن تسيبه، أو تقفله (التحويل بقى من الـ .htaccess).
