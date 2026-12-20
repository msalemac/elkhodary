# T-3 — تجربة `server-check.php` على السيرفر + بروفة نقل

## ① الفاحص على سيرفر الخضري (dev.elkhodary.net)
```bash
cd ~/elkhodary-dev
cp tools/server-check/server-check.php public/server-check.php
KEY=$(openssl rand -hex 8)
sed -i "s/define('SC_ACCESS_KEY', 'CHANGE-ME');/define('SC_ACCESS_KEY', '$KEY');/" public/server-check.php
grep -c "define('SC_ACCESS_KEY', 'CHANGE-ME')" public/server-check.php   # لازم 0
echo "https://dev.elkhodary.net/server-check.php?key=$KEY"
```
1. افتح الرابط (لو الموقع عليه باسورد حماية، هيطلبه الأول — عادي).
2. **القاعدة:** اكتب بياناتها في الفورم (مش بتتحفظ).
3. **الـ cron:** انسخ الأمر من قسم الترمينال ← cPanel ← Cron Jobs ← Once Per Minute ← استنى دقيقتين ← Reload ← **امسح السطر**.
4. ابعتلي التقرير (أو رسالة الدعم اللي في آخره) — أي ✕ أو ! نصلّحه ونسجّله في `docs/05`.
5. **امسح الفاحص** بزرار 🗑️ في آخر الصفحة (أو `rm public/server-check.php public/server-check-state.php; rm -rf public/server-check-rw`).

> v1.0.7: الـ CLI بقى بيفحص `phar` و`zlib` كمان (أداة النقل معتمدة عليهم). اتجرّب محليًا على PHP 8.4.28 (ويب + CLI): من غير المفتاح ← 404، وبالمفتاح التقرير كامل.

## ② بروفة نقل (من غير ما تلمس الموقع)
بتتأكد إن التصدير والاستيراد شغالين على السيرفر نفسه، في قاعدة تانية فاضية:
1. cPanel ← MySQL Databases: اعمل قاعدة فاضية (مثلًا `elkhodary_trial`) ويوزر ليها.
2. انسخ المشروع لمجلد تجربة واعمل له `.env` بالقاعدة دي:
   ```bash
   cd ~/elkhodary-dev && ~/bin/php artisan site:export
   cd ~ && git clone -b dev git@github-elkhodary-prod:msalemac/elkhodary.git elkhodary-trial && cd elkhodary-trial
   ~/bin/php ~/bin/composer install --no-dev --optimize-autoloader
   ~/bin/php artisan site:env          # الدومين: https://dev.elkhodary.net (أو أي دومين تجربة) · القاعدة: elkhodary_trial · APP_KEY: من ~/elkhodary-dev/.env
   ~/bin/php artisan config:clear
   ~/bin/php artisan site:import ~/elkhodary-dev/storage/app/exports/elkhodary-export-….tar.gz
   ```
3. لازم تشوف "✔ كل الجداول بنفس العدد أو أكتر" و"✔ النقل خلص".
4. التنضيف: `rm -rf ~/elkhodary-trial` + امسح القاعدة واليوزر من cPanel + امسح ملف التصدير.

**اتجرّب محليًا:** نقل كامل لنسخة تانية بدومين مختلف وdriver `mariadb` — 97 جدول، 3626 ملف (76 MB)، checksum الجداول متطابق، الصفحات والصور واللوحة شغالين، والرفض من غير `--force`، والملف الضارب بيترفض.

## ③ التوثيق
`docs/05 §6.1` (قائمة النقل) اتحدثت بالأوامر الجديدة بدل mysqldump اليدوي، واتسجّلت في سجل التغييرات.
