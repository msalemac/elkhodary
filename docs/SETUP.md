<div dir="rtl">

# 🛠️ تركيب موقع الخضري — من الصفر للإطلاق (والتحديث والنقل)

الملف ده بيمشي معاك **خطوة بخطوة بالترتيب**: سيرفر جديد فاضي ← موقع شغّال على `https://elkhodary.net` ← تحديثه ← نقله.
كل أمر مكتوب زي ما يتنسخ، وجنبه **إزاي تتأكد إنه نجح**.

> **اصطلاحات:**
> - `~` = مجلد الحساب على السيرفر (`/home/elkhodary`).
> - `~/elkhodary` = نسخة الإنتاج · `~/elkhodary-dev` = نسخة التطوير (`dev.elkhodary.net`).
> - على سيرفر cPanel ده **`php` في الترمينال = CGI**، فكل الأوامر بـ **`~/bin/php`** (§3.4).
> - 🔒 = خطوة فيها باسورد: **بتتكتب في الترمينال بس** — عمرها ما بتتكتب في اللوحة ولا الشات ولا zip ولا git.

---

## الفهرس

| # | المرحلة | الوقت تقريبًا |
|---|---|---|
| 0 | [الصورة الكاملة](#0-الصورة-الكاملة) | — |
| 1 | [المتطلبات](#1-المتطلبات) | — |
| 2 | [فحص السيرفر (server-check.php)](#2-فحص-السيرفر) | 15 دقيقة |
| 3 | [تجهيز cPanel وWHM والترمينال](#3-تجهيز-cpanel-وwhm-والترمينال) | 30 دقيقة |
| 4 | [قاعدة البيانات](#4-قاعدة-البيانات) | 5 دقايق |
| 5 | [الكود من GitHub](#5-الكود-من-github) | 10 دقايق |
| 6 | [ملف .env (site:env)](#6-ملف-env) | 3 دقايق |
| 7 | [التركيب — موقع جديد](#7-التركيب--موقع-جديد) | 15 دقيقة |
| 8 | [الدومين وHTTPS وCloudflare](#8-الدومين-وhttps-وcloudflare) | 15 دقيقة |
| 9 | [الـ Cron والطابور والواجهة](#9-الـ-cron-والطابور-والواجهة) | 10 دقايق |
| 10 | [جدار الحماية والنسخ الاحتياطي والإيميل](#10-جدار-الحماية-والنسخ-الاحتياطي-والإيميل) | 20 دقيقة |
| 11 | [أول دخول: المعالج والمحتوى](#11-أول-دخول-المعالج-والمحتوى) | ساعة+ |
| 12 | [النقل لسيرفر أو دومين جديد](#12-النقل-لسيرفر-أو-دومين-جديد) | 30 دقيقة |
| 13 | [قايمة الإطلاق](#13-قايمة-الإطلاق) | — |
| 14 | [التحديثات بعد الإطلاق](#14-التحديثات-بعد-الإطلاق) | — |
| 15 | [نسخة التطوير dev](#15-نسخة-التطوير-dev) | — |
| 16 | [حل المشاكل](#16-حل-المشاكل) | — |
| 17 | [ملحق: أوامر الخطوات الأخيرة بالترتيب](#17-ملحق-أوامر-الخطوات-الأخيرة-بالترتيب) | — |

---

## 0. الصورة الكاملة

```
 ┌──────────── موقع جديد ────────────┐        ┌──────────── نقل موقع شغّال ────────────┐
 │ 2 فحص السيرفر                      │        │ (القديم) site:export                    │
 │ 3 تجهيز الحساب (~/bin/php…)        │        │ 2 فحص السيرفر الجديد                    │
 │ 4 قاعدة utf8mb4                    │        │ 3 تجهيز الحساب · 4 قاعدة فاضية           │
 │ 5 git clone + composer             │        │ 5 git clone + composer                  │
 │ 6 site:env 🔒                      │        │ 6 site:env 🔒 (+ APP_KEY القديم)         │
 │ 7 migrate + الأدوار + site:admin 🔒│        │ 12 site:import <الملف>                  │
 │ 8 الدومين + HTTPS                  │        │ 8 الدومين + HTTPS                       │
 │ 9 cron · 10 الحماية والنسخ         │        │ 9 cron · 10 الحماية والنسخ              │
 │ 11 المعالج ← توليد الموقع ← المحتوى │        │ 13 قايمة الإطلاق                        │
 │ 13 قايمة الإطلاق                   │        └─────────────────────────────────────────┘
 └────────────────────────────────────┘
```

---

## 1. المتطلبات

| الحاجة | المطلوب | ملاحظة |
|---|---|---|
| PHP | **8.4** (8.3 أقل حاجة) — FPM للويب | من WHM ← MultiPHP Manager |
| إضافات PHP | ctype · curl · dom · fileinfo · filter · mbstring · openssl · pdo · **pdo_mysql** · session · tokenizer · xml · xmlwriter · simplexml · **zip** · **intl** · **gd** (أو imagick) · **bcmath** · exif · iconv · json · sodium · **phar** · **zlib** | الفاحص بيقولك الناقص |
| قاعدة البيانات | MariaDB 10.6+ أو MySQL 8 · **utf8mb4** | §4 |
| الحساب | cPanel + **Terminal/SSH** (من غير root) | الحاجات اللي محتاجة root بتتعمل من WHM |
| Git | 2.x | موجود في cPanel |
| Node | 18+ (لبناء الواجهة من الـ cron) | لو مش موجود: ارفع `public/build` جاهز |
| المساحة | 2 GB على الأقل (الصور بتكبر) | |
| الدومين | على Cloudflare | |

---

## 2. فحص السيرفر

**قبل أي حاجة** — ملف واحد بيفحص كل اللي فوق ويطلّعلك **رسالة جاهزة لشركة الاستضافة** بالناقص.

```bash
# من جهازك أو من ريبو موجود: tools/server-check/server-check.php
# ارفعه (File Manager) في public_html للدومين الجديد، وبعدين من الترمينال:
cd ~/public_html
KEY=$(openssl rand -hex 8)
sed -i "s/define('SC_ACCESS_KEY', 'CHANGE-ME');/define('SC_ACCESS_KEY', '$KEY');/" server-check.php
grep -c "define('SC_ACCESS_KEY', 'CHANGE-ME')" server-check.php     # لازم 0
echo "https://الدومين/server-check.php?key=$KEY"
```
1. افتح الرابط ← اقرا التقرير (✕ لازم · ! مستحسن · ✓ سليم).
2. **القاعدة:** اكتب بياناتها في الفورم (للفحص بس — مش بتتحفظ).
3. **الـ cron:** انسخ الأمر من قسم الترمينال ← cPanel ← Cron Jobs ← Once Per Minute ← استنى دقيقتين ← Reload ← **امسح السطر**.
4. ابعت **رسالة الدعم** (إنجليزي/عربي) لشركة الاستضافة لو فيه ✕.
5. **امسح الفاحص** بزرار 🗑️ آخر الصفحة.

> التفاصيل: `tools/server-check/README.md`. المشاكل اللي قابلتنا قبل كده وحلّها: `docs/05` (سجل السيرفر).

---

## 3. تجهيز cPanel وWHM والترمينال

### 3.1 إصدار PHP وإعداداته (WHM أو cPanel)
- **cPanel ← MultiPHP Manager:** الدومين ← **PHP 8.4** · **PHP-FPM: On**.
- **MultiPHP INI Editor** (للـ 8.4):

| الإعداد | القيمة |
|---|---|
| `memory_limit` | 512M |
| `max_execution_time` | 120 |
| `max_input_time` | 120 |
| `upload_max_filesize` | 64M |
| `post_max_size` | 64M |
| `max_input_vars` | 5000 |
| `display_errors` | Off |
| `opcache.enable` | On ⚡ (سرعة اللوحة — النظام ← الصيانة بتقولك شغّال ولا لأ) |
| `opcache.memory_consumption` | 256 |
| `opcache.max_accelerated_files` | 20000 |

### 3.2 الإضافات (WHM ← EasyApache 4 ← PHP Extensions)
فعّل الناقص من القايمة في §1 للـ `ea-php84`. **مش معاك WHM؟** اطلبها من الدعم برسالة الفاحص.

### 3.3 الترمينال
cPanel ← **Terminal** (أو SSH بمفتاح). كل اللي جاي من هنا بيتكتب فيه.

### 3.4 غلاف `~/bin/php` (ضروري)
`php` العادي على cPanel = **CGI** (مابيشغّلش artisan ولا composer صح):
```bash
mkdir -p ~/bin ~/etc/php-cli.d ~/logs
cat > ~/bin/php <<'EOF'
#!/bin/sh
# PHP 8.4 CLI + ini خاص بالحساب (~/etc/php-cli.d)
PHP_INI_SCAN_DIR=":$HOME/etc/php-cli.d" exec /opt/cpanel/ea-php84/root/usr/bin/php "$@"
EOF
chmod 755 ~/bin/php && hash -r
~/bin/php -v | head -1            # ✓ PHP 8.4.x (cli)
```

### 3.5 الدوال اللي الـ CLI محتاجها (للترمينال والـ cron بس — الويب مابيقراهاش)
```bash
# 1) اقرا القايمة المقفولة على السيرفر ده الأول (بتختلف من سيرفر لسيرفر):
/opt/cpanel/ea-php84/root/usr/bin/php -r 'echo ini_get("disable_functions"), PHP_EOL;'
# 2) انسخها، وشيل منها: proc_open proc_close proc_terminate escapeshellarg escapeshellcmd pcntl_signal pcntl_waitpid posix_kill
#    وسيب مقفول: exec system shell_exec passthru popen pcntl_fork pcntl_exec
cat > ~/etc/php-cli.d/zz-elkhodary.ini <<'EOF'
; elkhodary CLI only (terminal + cron). Web/FPM does NOT read this file.
disable_functions = "<القايمة بعد التعديل>"
allow_url_fopen = On
error_log = "${HOME}/logs/php-cli-error.log"
EOF
chmod 644 ~/etc/php-cli.d/zz-elkhodary.ini
# ✓ الفحص: الأربعة الأولى ON والباقي off
~/bin/php -r 'foreach(["proc_open","escapeshellarg","pcntl_signal","posix_kill","exec","system","shell_exec","popen"] as $f) echo str_pad($f,16),(function_exists($f)?"ON":"off"),PHP_EOL;'
```
> ⚠️ `disable_functions` **مابتتجمعش** — آخر ملف بيكسب، فلازم القايمة كاملة.

### 3.6 Composer خاص بالحساب (بفحص البصمة)
```bash
cd ~/bin
curl -fsSLo composer.new https://getcomposer.org/download/latest-stable/composer.phar
EXP=$(curl -fsSL https://getcomposer.org/download/latest-stable/composer.phar.sha256 | awk '{print $1}')
echo "$EXP  composer.new" | sha256sum -c -        # ✓ composer.new: OK
mv composer.new composer && chmod 755 composer && hash -r && cd ~
~/bin/php ~/bin/composer --version
```

### 3.7 مجلد مؤقت خاص (الـ /tmp مشترك وممكن يتملا)
```bash
mkdir -p ~/tmp ~/backups/tmp && chmod 700 ~/tmp ~/backups/tmp
echo 'export TMPDIR=$HOME/tmp' >> ~/.bashrc && export TMPDIR=$HOME/tmp
```

---

## 4. قاعدة البيانات

1. **cPanel ← MySQL® Database Wizard:**
   - القاعدة: `elkhodary_master` (cPanel بيحط اسم الحساب قبلها).
   - المستخدم: `elkhodary_master` · **الباسورد من Password Generator** 🔒 — احفظه في مدير باسوردات.
   - الصلاحيات: **ALL PRIVILEGES**.
2. **الترميز (لازم — السيرفرات بتيجي `latin1`):** cPanel ← **phpMyAdmin** ← القاعدة ← SQL:
   ```sql
   ALTER DATABASE elkhodary_master CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. **التأكد:** `SELECT @@character_set_database;` ← `utf8mb4`.

> نسخة التطوير: قاعدة تانية `elkhodary_dev` بمستخدم تاني (§15).

---

## 5. الكود من GitHub

### 5.1 مفتاح Deploy (قراءة بس للإنتاج)
```bash
mkdir -p ~/.ssh && chmod 700 ~/.ssh
ssh-keygen -t ed25519 -C "elkhodary-prod@server" -f ~/.ssh/github_elkhodary_prod -N ""
cat ~/.ssh/github_elkhodary_prod.pub        # ← انسخ السطر ده (العام بس)
```
> **أو من اللوحة** (لو المشروع شغّال على نفس الحساب): النظام ← الصيانة ← **مفتاح GitHub** ← توليد.

GitHub ← `msalemac/elkhodary` ← **Settings ← Deploy keys ← Add deploy key** ← Title `server-prod` ← الصق ← **من غير** write access.

```bash
cat >> ~/.ssh/config <<'EOF'

Host github-elkhodary-prod
    HostName github.com
    User git
    IdentityFile ~/.ssh/github_elkhodary_prod
    IdentitiesOnly yes
EOF
chmod 600 ~/.ssh/config
ssh -T git@github-elkhodary-prod      # ✓ Hi msalemac/elkhodary! You've successfully authenticated
```
> أول مرة بيسأل عن البصمة — بصمة GitHub (ECDSA): `SHA256:p2QAMXNIC1TJYWeIOttrVc98/R1BUFWu3/LiyKgUfQM`.

### 5.2 السحب والمكتبات
```bash
cd ~
git clone -b main git@github-elkhodary-prod:msalemac/elkhodary.git elkhodary     # التطوير: -b dev
cd ~/elkhodary
~/bin/php ~/bin/composer install --no-dev --optimize-autoloader
chmod -R 775 storage bootstrap/cache
```
✓ آخر سطر: `Generating optimized autoload files` من غير أخطاء حمرا.

---

## 6. ملف .env

🔒 **أمر واحد — الباسوردات بتتكتب مستخبية:**
```bash
cd ~/elkhodary
~/bin/php artisan site:env
```
| السؤال | الإجابة |
|---|---|
| عنوان الموقع | `https://elkhodary.net` (من غير `/` في الآخر) |
| سيرفر القاعدة · البورت | `localhost` · `3306` |
| اسم القاعدة · اليوزر | من §4 |
| باسورد القاعدة 🔒 | مش هيظهر وانت بتكتب |
| APP_KEY القديم 🔒 | **موقع جديد: Enter فاضي** (مفتاح جديد) · **نقل: انسخه من `.env` القديم** (لازم نفسه — §12) |

بيعمل: **يجرّب الاتصال الأول** (لو فشل ولا حاجة بتتكتب) ← `.env` بصلاحية **600** فيه `APP_ENV=production` · `APP_DEBUG=false` · `APP_URL` · `DB_*` · `APP_KEY` — والقديم بيتحفظ `.env.bak-…`.

```bash
~/bin/php artisan config:clear
~/bin/php artisan db:show | head -5          # ✓ MariaDB + اسم القاعدة
```

**قيم تانية في `.env` (اختيارية):**
```dotenv
APP_NAME="الخضري"
LOG_CHANNEL=daily
LOG_LEVEL=warning
QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
FILESYSTEM_DISK=public
ADMIN_PATH=admin20            # رابط اللوحة (غيّره لحاجة مش متوقعة)
```
> الإيميل بيتظبط من **اللوحة ← الإعدادات ← البريد** (مش لازم في .env).
> ⚠️ **عمرك ما تشغّل `key:generate` على موقع شغّال** — بيبوّظ 2FA والتوكنات المتشفّرة والجلسات.

---

## 7. التركيب — موقع جديد

> **بتنقل موقع شغّال؟** اقفز لـ [§12](#12-النقل-لسيرفر-أو-دومين-جديد) — `site:import` بيعمل كل ده.

```bash
cd ~/elkhodary

# 1) الجداول (كل الموديولات + الإعدادات)
~/bin/php artisan migrate --force

# 2) الصلاحيات لكل الشاشات + الأدوار الافتراضية (مطوّر · مدير · إدخال بيانات) + صلاحيات الخانات
~/bin/php artisan shield:generate --all --panel=admin --option=policies_and_permissions -n
~/bin/php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder" --force
~/bin/php artisan reports:sync

# 3) 🔒 حساب المطوّر (الباسورد مرتين ومستخبي — 8 حروف فيها حروف وأرقام)
~/bin/php artisan site:admin

# 4) الشروحات ⓘ والنصوص
~/bin/php artisan help:sync
~/bin/php artisan texts:sync

# 5) لينك الصور
~/bin/php artisan storage:link

# 6) محتوى أساسي اختياري (الخدمات · من نحن · الأسئلة الـ 36) — تقدر تعدّله بعدين
~/bin/php artisan db:seed --class="Modules\Services\Database\Seeders\ServicesSeeder" --force
~/bin/php artisan db:seed --class="Modules\Services\Database\Seeders\AboutSeeder" --force
~/bin/php artisan db:seed --class="Modules\Services\Database\Seeders\FaqSeeder" --force

# 7) بيانات العربيات (ANKUSI ~10,000 عربية) — بتتسحب في الخلفية من الـ cron
~/bin/php artisan fitment:import-ankusi --queued

# 8) التسريع
~/bin/php artisan optimize
~/bin/php artisan filament:optimize
```
✓ **التأكد:** `~/bin/php artisan app:launch-check` — اللي باقي عليه ✘ في الآخر طبيعي لحد §8–§10.

> ⚠️ **ما تشغّلش `db:seed` من غير `--class`** — الـ DatabaseSeeder الافتراضي بيعمل مستخدم تجربة.
> **الكتالوج الأساسي** (كاوتش/جنوط/إكسسوارات بالخصائص والحالات) **والقوايم والرئيسية** بيتعملوا من **المعالج** في §11 (أو `site:generate --apply`).

---

## 8. الدومين وHTTPS وCloudflare

### 8.1 الدومين يشاور على `public`
**elkhodary.net هو الدومين الأساسي للحساب** (بيشاور على `public_html` ومينفعش يتغيّر من الواجهة):
```bash
cd ~
mv public_html public_html_old          # (بعد ما تتأكد إن مفيه حاجة محتاجها)
ln -s /home/elkhodary/elkhodary/public public_html
ls -la | grep public_html                # ✓ public_html -> /home/elkhodary/elkhodary/public
```
**دومين إضافي (Addon)؟** cPanel ← Domains ← Manage ← Document Root = `elkhodary/public`.

### 8.2 SSL
cPanel ← **SSL/TLS Status** ← Run AutoSSL ← ✓ أخضر للدومين و`www`.

### 8.3 إجبار HTTPS ومن غير www
في `public/.htaccess` بعد `RewriteEngine On`:
```apache
    # إجبار https ومن غير www — للدومين الأساسي بس (عشان dev ما يتحوّلش)
    RewriteCond %{HTTP_HOST} ^(www\.)?elkhodary\.net$ [NC]
    RewriteCond %{HTTPS} off [OR]
    RewriteCond %{HTTP_HOST} ^www\. [NC]
    RewriteRule ^ https://elkhodary.net%{REQUEST_URI} [L,R=301]
```

### 8.4 Cloudflare
- **DNS:** `A @` و`A www` على IP السيرفر.
- **البداية رمادي (DNS only)** لحد ما SSL السيرفر يشتغل ← بعدها برتقالي (Proxied) + **SSL/TLS: Full (strict)**.
- **Caching:** ما تعملش Cache Everything (اللوحة وLivewire لازم يوصلوا للسيرفر).

✓ `https://elkhodary.net` بيفتح · `http://` و`www.` بيحوّلوا.

---

## 9. الـ Cron والطابور والواجهة

### 9.1 سطر الـ cron (cPanel ← Cron Jobs ← Add New — كل دقيقة `* * * * *`)
```bash
* * * * * cd $HOME/elkhodary && TMPDIR=$HOME/tmp $HOME/bin/php artisan schedule:run >> /dev/null 2>&1
```
> لازم `$HOME/bin/php` (مش `php` ولا `/usr/bin/php`).

ده بيشغّل لوحده: الطابور (الصور والعلامة المائية والإيميلات) · فك الحجوزات · قلة المخزون · الفيديوهات (يوتيوب/إنستجرام/تيك توك) · بيانات العربيات · تنضيف السجلات و404 · بناء الواجهة — الجدول كامل في `README.md §8`.

✓ **التأكد:** بعد دقيقتين — اللوحة ← النظام ← الصيانة ← "الـ cron" ✅ (أو `cat storage/framework/scheduler-heartbeat`).

### 9.2 بناء الواجهة (CSS/JS اللوحة)
npm مابيشتغلش من الترمينال على السيرفر ده (حد الذاكرة) — بيتبني من الـ cron:
```bash
~/bin/php artisan assets:build
tail -f storage/logs/build-assets.log       # ✓ في الآخر: ok
```
> مفيش Node؟ ابني `public/build` على جهازك (`npm ci && npm run build`) وارفعه.

---

## 10. جدار الحماية والنسخ الاحتياطي والإيميل

### 10.1 ModSecurity — استثناء Livewire (مرة واحدة على السيرفر، من WHM)
من غيره أزرار ونوافذ في اللوحة بتطلّع "حدث خطأ" (404). **WHM ← ModSecurity™ Tools ← Rules List ← Edit Rules** ← آخر الملف:
```apache
# elkhodary: Livewire (Filament) payloads trip CRS XSS rules — exclude on the Livewire endpoint only
<LocationMatch "^/livewire-[0-9a-f]+/update">
    SecRuleRemoveById 941130 941160
</LocationMatch>
```
← **Deploy and Restart Apache**. (مفيش WHM؟ ابعته للدعم.) — اللوحة ← الصيانة بتكشف المشكلة لو حصلت.

### 10.2 النسخ الاحتياطي اليومي
🔒 ملف بيانات الدخول (انت بتكتب الباسورد فيه بـ nano — مش في الشات):
```bash
cat > ~/.elkhodary-backup.cnf <<'EOF'
[client]
user=elkhodary_master
password=
default-character-set=utf8mb4
EOF
chmod 600 ~/.elkhodary-backup.cnf
nano ~/.elkhodary-backup.cnf                # اكتب الباسورد بعد password= واحفظ (Ctrl+O ثم Ctrl+X)
echo "elkhodary_master" > ~/.elkhodary-backup.db
bash ~/elkhodary/scripts/backup-db.sh        # ✓ القاعدة ← ~/backups/elkhodary/db-….sql.gz
```
**سطر cron تاني** (3:15 الصبح):
```bash
15 3 * * * bash $HOME/elkhodary/scripts/backup-db.sh >> $HOME/backups/backup.log 2>&1
```
القاعدة كل يوم، والصور والملفات يوم الجمعة، والاحتفاظ 14 يوم. **انزّل نسخة على جهازك كل أسبوع** (GitHub مش نسخة احتياطية).

### 10.3 الإيميل
1. cPanel ← **Email Accounts** ← `noreply@elkhodary.net` (باسورد قوي 🔒).
2. اللوحة ← **الإعدادات ← البريد** ← SMTP (السيرفر من cPanel ← Connect Devices، بورت 465 SSL) ← **"ابعت رسالة تجربة"**.
3. **عشان ما يروحش سبام:** cPanel ← **Email Deliverability** ← SPF وDKIM ✓ (وعلى Cloudflare لو الـ DNS هناك) + DMARC `v=DMARC1; p=none`.

### 10.4 حماية `.env`
```bash
chmod 600 ~/elkhodary/.env && ls -la ~/elkhodary/.env     # -rw-------
```

---

## 11. أول دخول: المعالج والمحتوى

1. افتح `https://elkhodary.net/admin20` ← ادخل بحساب المطوّر.
2. **المعالج بيفتح لوحده** (موقع جديد):
   1. **الهوية والتواصل:** الاسم · اللوجو · اللونين · الخط · التليفونات · واتساب · العنوان · الخريطة · السوشيال.
   2. **المديولات:** اختار لعربيتك · أدوات المقاسات · الحجز · الأساطيل · التريد إن · سجل العربية · الفحص · وضع الأسعار · الفيديوهات.
   3. **الأقسام والماركات:** الظاهر · أقسام جديدة · ماركات.
   4. **المراجعة ← "احفظ وولّد الموقع":** القوايم · الصفحات الأساسية (مسودة) · الرئيسية (بتتنشر لو أول مرة).
3. **راجع وكمّل:**
   | فين | إيه |
   |---|---|
   | المحتوى ← الصفحات | من نحن · الضمان · الخصوصية · **الشروط** · **الشحن** ← اكتب الكلام الحقيقي ← انشر |
   | المحتوى ← الرئيسية | معاينة على الموبايل والكمبيوتر ← نشر |
   | الخدمات · فريق العمل · الأسئلة · شغل ركّبناه | البيانات الحقيقية |
   | المظهر ← الموقع والتطبيق | PWA · شريط الموبايل · **السعر وكود التاجر للعميل** · لينك تقييم جوجل |
   | المحتوى ← الفيديوهات | يوتيوب (رابط القناة) · إنستجرام وتيك توك (المفاتيح — الخطوات في ⓘ) |
   | السيو والتتبع | الوصف · صورة المشاركة · القوالب · Schema · GA4/Pixel · تحقق جوجل · **الأرشفة: افتحها يوم الإطلاق** |
   | النظام ← المستخدمين | حسابات الموظفين وأدوارهم |
   | النظام ← صلاحيات الخانات · الأمان (2FA) · إشعارات الموظفين | حسب احتياجك |
   | المعرض ← الأصناف | إدخال الأصناف الحقيقية (إضافة سريعة 📱 من الموبايل) |
4. **البيانات التجريبية:** لو شغّلت `demo:seed` للتدريب ← قبل الإطلاق `demo:clear --yes` ثم `stock:rebuild`. على الموقع الأساسي الإضافة مقفولة لحد ما المطوّر يدوس "تشغيل الإضافة" في النظام ← البيانات التجريبية (FIX-78) — واقفلها بعد التجربة.

> ⏪ أي حاجة المعالج عملها ليها رجوع: زرار **"رجوع لنسخة سابقة"** فوق المعالج.

---

## 12. النقل لسيرفر أو دومين جديد

### على السيرفر القديم
```bash
cd ~/elkhodary
~/bin/php artisan site:export
#   ✓ storage/app/exports/elkhodary-export-التاريخ.tar.gz  (القاعدة + الصور + بصمة لكل ملف — من غير .env ولا باسوردات)
grep ^APP_KEY .env        # 🔒 انسخ المفتاح ده (هتحتاجه في site:env) — ما تبعتهوش في شات
git log -1 --format=%h    # رقم الكود — الجديد لازم يبقى نفسه أو أحدث
```

### على السيرفر الجديد
1. **§2 فحص السيرفر · §3 تجهيز الحساب · §4 قاعدة فاضية utf8mb4.**
2. **§5 الكود:** `git clone` + `composer install` (نفس رقم الكود أو أحدث).
3. **§6:** `~/bin/php artisan site:env` 🔒 ← بالدومين الجديد **وAPP_KEY القديم** ← `config:clear`.
4. ارفع ملف التصدير (File Manager) لـ `~/elkhodary/storage/app/exports/` وبعدين:
   ```bash
   ~/bin/php artisan site:import storage/app/exports/elkhodary-export-….tar.gz
   ```
   بيعمل: ① فحص (PHP · الإضافات · الكتابة · المساحة · القاعدة) ② فك الملف **والتأكد من بصمة كل ملف** ③ القاعدة ④ الصور ⑤ **تبديل الدومين القديم بالجديد** في كل الإعدادات والقوايم والصفحات ⑥ `storage:link` + `migrate` + الشروحات ⑦ **مقارنة عدد صفوف كل جدول** ⑧ يطبعلك اللي فاضل.
   > القاعدة فيها بيانات؟ بيرفض — مع `--force` بياخد نسخة منها الأول.
5. **§8 الدومين وHTTPS · §9 cron + `assets:build` · §10 الحماية والنسخ.**
6. `~/bin/php artisan app:launch-check` ✓ ← افتح الموقع واللوحة ← **امسح ملف التصدير من السيرفرين**.

> **الحسابات والباسوردات و2FA** بتتنقل زي ما هي (لأن APP_KEY نفسه).
> **بروفة الأول؟** انقل لقاعدة تجربة على نفس السيرفر: `docs/steps/T-3-server-check-transfer-test.md`.

---

## 13. قايمة الإطلاق

```bash
cd ~/elkhodary
~/bin/php artisan launch:todo          # المحتوى المطلوب (العربيات · الشروط والشحن · الفريق…)
~/bin/php artisan app:launch-check     # البيئة والأمان والنسخ — لازم ✘ = 0
~/bin/php artisan help:check           # ✓ كل ⓘ ليه شرح
```
| ✓ | البند |
|---|---|
| ☐ | `APP_ENV=production` · `APP_DEBUG=false` · `APP_URL=https://…` · `.env` 600 |
| ☐ | الـ cron شغّال (الصيانة ✅) · النسخ الاحتياطي اتعمل مرة · استثناء ModSecurity |
| ☐ | SSL أخضر · http/www بيحوّلوا · Cloudflare Full (strict) |
| ☐ | الإيميل: رسالة تجربة وصلت (مش سبام) |
| ☐ | `demo:clear --yes` + `stock:rebuild` (لو كان فيه تجريبي) |
| ☐ | الصفحات الحقيقية منشورة (الشروط والشحن مش فيهم "اكتب هنا") |
| ☐ | 10 أصناف ظاهرة على الأقل بصور حقيقية |
| ☐ | السيو: الأرشفة **مفتوحة** · تحقق جوجل · GA4 · sitemap في Search Console |
| ☐ | تجربة من موبايل: استفسار ← وصل في اللوحة + الإشعار |
| ☐ | تجربة "اختار لعربيتك" لعربية مشهورة |
| ☐ | حسابات الموظفين اتعملت وأدوارهم صح (وصلاحيات الخانات) |

---

## 14. التحديثات بعد الإطلاق

### 14.1 تحديث بملف zip (طريقة المشروع)
```bash
cd ~/elkhodary-dev                       # الأول على نسخة التطوير
unzip -o XXX-files.zip && rm XXX-files.zip
~/bin/php artisan migrate --force
~/bin/php artisan help:sync && ~/bin/php artisan optimize:clear
# لو الخطوة فيها شاشات جديدة:
~/bin/php artisan shield:generate --all --panel=admin --option=permissions -n
~/bin/php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder" --force
git add -A && git commit -m "XXX: …" && git push origin dev
```
**جرّب على dev** ← بعدين على GitHub: Pull Request من `dev` لـ `main` ← على الإنتاج:
```bash
cd ~/elkhodary
bash scripts/backup-db.sh                 # نسخة قبل أي تحديث
git pull origin main
~/bin/php ~/bin/composer install --no-dev --optimize-autoloader   # لو composer.lock اتغيّر
~/bin/php artisan migrate --force
~/bin/php artisan help:sync && ~/bin/php artisan texts:sync
~/bin/php artisan optimize:clear && ~/bin/php artisan optimize && ~/bin/php artisan filament:optimize
~/bin/php artisan assets:build            # لو ملفات الواجهة (resources/css|js) اتغيّرت
```
> **ملف الخطوة** في `docs/steps/` بيقولك أوامرها بالظبط. طبّق الخطوات **بالترتيب** (ملفات مشتركة زي `SystemServiceProvider.php` و`help/ar.php` بتتحدّث في أكتر من خطوة).

### 14.2 تحديث بيانات العربيات
اللوحة ← بيانات العربيات ← 🔄 (أو `~/bin/php artisan fitment:import-ankusi --queued`) — والرجوع: `fitment:restore`.

---

## 15. نسخة التطوير dev

| | الإنتاج | التطوير |
|---|---|---|
| المجلد | `~/elkhodary` | `~/elkhodary-dev` |
| الدومين | `elkhodary.net` | `dev.elkhodary.net` (Subdomain ← Document Root `elkhodary-dev/public`) |
| الفرع | `main` | `dev` |
| القاعدة | `elkhodary_master` | `elkhodary_dev` |
| Deploy key | قراءة | **كتابة** (push) |
| `.env` | production · debug false | local · debug true (بعد الباسورد) |
| الأرشفة | مفتوحة | **مقفولة دايمًا** (noindex تلقائي) |

**قفل dev بباسورد** (Basic Auth) — من الترمينال (واجهة cPanel مابتحفظش أحيانًا):
```bash
mkdir -p ~/.htpasswds/elkhodary-dev && chmod 750 ~/.htpasswds/elkhodary-dev
htpasswd -c ~/.htpasswds/elkhodary-dev/passwd elkhodary      # 🔒 بيسألك الباسورد مستخبي
```
وفي أول `~/elkhodary-dev/public/.htaccess`:
```apache
AuthType Basic
AuthName "elkhodary dev"
AuthUserFile "/home/elkhodary/.htpasswds/elkhodary-dev/passwd"
Require valid-user
```
> أو من اللوحة: **حسابي ← قفل نسخة التجربة**.

---

## 16. حل المشاكل

| المشكلة | السبب | الحل |
|---|---|---|
| `php -v` بيقول `cgi-fcgi` / artisan بيقع | `php` = CGI | استخدم `~/bin/php` (§3.4) |
| composer: `proc_open` disabled | الدوال مقفولة للـ CLI | §3.5 |
| "حدث خطأ أثناء تحميل الصفحة" في اللوحة (404 على `/livewire-…/update`) | ModSecurity | §10.1 |
| الصور مش ظاهرة | لينك الصور | `~/bin/php artisan storage:link` أو الصيانة ← "إصلاح لينك الصور" |
| الصور المصغّرة/العلامة المائية ما بتتعملش | الطابور مش شغّال | سطر الـ cron (§9.1) |
| عربي بيظهر `????` | ترميز القاعدة latin1 | §4 الخطوة 2 (قبل أي import) |
| "تم الحفظ" ومفيش حاجة اتغيّرت | كاش الإعدادات | `~/bin/php artisan optimize:clear` (ولو اتكرر: `tests/Feature/PanelRegressionTest.php`) |
| تعديل ما ظهرش بعد unzip | الكاش/opcache | `optimize:clear` + Ctrl+F5 |
| `deploy.sh` بيرفض: ملفات متغيّرة | ملف متتبّع في git اتعدّل على السيرفر | `git status` ← `git checkout -- <file>` أو `git rm --cached` |
| ما بيدخلش بعد تفعيل 2FA (الموبايل ضاع) | — | كود احتياطي · أو المطوّر: المستخدمين ← "إلغاء 2FA" · أو `site:admin` |
| نسيت باسورد المطوّر | — | `~/bin/php artisan site:admin` (نفس اليوزر) |
| إنستجرام/تيك توك ⚠ في "آخر سحب" | التوكن خلص/اتسحب | توكن جديد / "اربط حساب تيك توك" |
| `site:import` بيرفض | القاعدة مش فاضية | ده قاصد — `--force` لو متأكد (بياخد نسخة الأول) |
| `site:import`: "ملف باظ" | النقل قطع الملف | انقله تاني (File Manager بيقطع الملفات الكبيرة أحيانًا — جرّب scp) |
| الإيميل بيروح سبام | SPF/DKIM | §10.3 |
| الأرشفة مقفولة في الإنتاج | الإعداد | السيو والتتبع ← الأرشفة |

**السجلات:** `storage/logs/laravel-YYYY-MM-DD.log` · `~/logs/php-cli-error.log` · اللوحة ← النظام ← الصيانة (حالة السيرفر) · سجل العمليات.

---

## 17. ملحق: أوامر الخطوات الأخيرة بالترتيب

> طبّقهم **بالترتيب ده** على `~/elkhodary-dev`، وجرّب، وبعدين ادمج في `main`.
> بعد كل zip: `unzip -o <الملف> && rm <الملف>`.

| # | الخطوة | الأوامر بعد الفك |
|---|---|---|
| 1 | FIX-69 · FIX-70 (اختار لعربيتك + شريط الأدوات) | `migrate --force` · `help:sync` · `optimize:clear` |
| 2 | PV-1 (السعر وكود التاجر للعميل) | `migrate --force` · `help:sync` · `optimize:clear` |
| 3 | W-1 (site:generate) | `optimize:clear` |
| 4 | W-2 (معالج الإعداد) | `migrate --force` · `help:sync` · `optimize:clear` |
| 5 | W-3 (site:admin) | `optimize:clear` |
| 6 | T-1 · T-2 · T-3 (النقل + الفاحص) | `optimize:clear` |
| 7 | O-1 (العروض) | `migrate --force` · `shield:generate --all --panel=admin --option=permissions -n` · `RolesSeeder` · `help:sync` · `optimize:clear` |
| 8 | A-1 (2FA) | `migrate --force` · `shield:generate …` · `RolesSeeder` · `help:sync` · `optimize:clear` |
| 9 | F-1 (صلاحيات الخانات) | `RolesSeeder` · `help:sync` · `optimize:clear` |
| 10 | N-1 (إشعارات الموظفين) | `migrate --force` · `shield:generate …` · `RolesSeeder` · `help:sync` · `optimize:clear` |
| 11 | V-3 (إنستجرام وتيك توك) | `migrate --force` · `help:sync` · `optimize:clear` |
| 12 | SEO-1 (السيو الكامل) | `migrate --force` · `shield:generate …` · `RolesSeeder` · `help:sync` · `optimize:clear` |
| 13 | D-1 (الوثائق + دليل PDF) | `view:clear` |
| 14 | H-1 (شرح الصفحات الجديدة) | `help:sync` · `optimize:clear` |
| 15 | TR-1 (التدريب لكل الأقسام) | `migrate --force` · `help:sync` · `optimize:clear` |
| 16 | PERF-1 (سرعة اللوحة) | `optimize:clear` · `optimize` · `filament:optimize` |
| 17 | FIX-71 (optimize عند views) | `optimize:clear` · `optimize` · `filament:optimize` |
| 18 | UI-1 (النهاري والليلي والأيقونات) | `optimize:clear` · `view:clear` |
| 19 | D-2 (دليلين PDF + ملف النقل) | `git rm docs/elkhodary-guide.pdf` |
| 20 | FIX-72 (ملف الـ heartbeat) | `git rm --cached storage/framework/scheduler-heartbeat` |
| 21 | FIX-73 (مسح التجريبي) | — |
| 22 | FIX-74 (نسخ الصور في النسخ الاحتياطي) | — |
| 23 | FIX-75 (ستايل الموبايل) | `view:clear` |
| 24 | FIX-76 (الفوتر) | `migrate --force` · `help:sync` · `optimize:clear` |
| 25 | D-3 (أدلة md + ملف النقل الفعلي + check-docs) | `bash scripts/check-docs.sh` |
| 26 | FIX-77 (منع الملفات المخفية والحساسة) | `git rm --cached public/.elkhodary-main-backup.cnf` · غيّر باسورد القاعدة |
| 27 | FIX-78 (تشغيل/إيقاف التجريبي + مسح مجموعة) | `migrate --force` · `help:sync` · `optimize:clear` |
| 28 | FIX-79 (أدوات المقاسات + صورة القسم + رينج) | `help:sync` · `texts:sync` · `optimize:clear` |
| 29 | F-80 (صفحة وبوكس أدوات المقاسات) | `help:sync` · `texts:sync` · `db:seed --class=…FitmentMenuSeeder --force` · `optimize:clear` |
| 30 | F-81 (نتيجة العربية + نوع التثبيت وطول المسمار) | `migrate --force` · `help:sync` · `texts:sync` · `optimize:clear` |
| 31 | F-82 (صفحات أقسام الخدمات + روابط إنجليزي) | `help:sync` · `texts:sync` · `services:english-links --yes` · `optimize:clear` |
| 32 | F-83 (صفحة خاصة بباسورد) | `migrate --force` · `help:sync` · `texts:sync` · `optimize:clear` |
| 33 | F-84 (القفل + أقصى خصم + منع البيع تحته) | `migrate --force` · `db:seed --class=…RolesSeeder --force` · `help:sync` · `texts:sync` · `optimize:clear` |
| 34 | F-85 (أيقوناتي) | `migrate --force` · `shield:generate --all --panel=admin --option=permissions -n` · `db:seed --class=…RolesSeeder --force` · `help:sync` · `optimize:clear` |
| 35 | D-4 (ⓘ في كل حتة + شرح الصفحات + تجريبي + الأدلة) | `help:sync` · `optimize:clear` · `bash scripts/check-docs.sh` |
| 36 | FIX-86 (صور الأصناف 404 في الموقع) | `optimize:clear` · `media:to-public --yes` · `media-library:regenerate --only-missing --force` |
| 37 | F-87 (فلتر بأكتر من مقاس + أصناف تجريبية) | `help:sync` · `optimize:clear` · `optimize` · `filament:optimize` · (اختياري) `demo:seed --only=items --force` |
| 38 | FIX-88 (www → elkhodary.net · https · هيدرز أمان · H1 /fitment) | `view:clear` · `optimize` · افحص بـ `curl -sI` — وبعد أسبوع HSTS لسنة |
| 39 | FIX-89 (ضغط/كاش · contact · تباين · مساحات ضغط · label · RTL · ⓘ · مكان زرار واتساب) | `migrate --force` · `help:sync` · `optimize:clear` · `optimize` · `filament:optimize` |
| 40 | FIX-90 (الجداول كروت على الموبايل) | `view:clear` · `optimize` |
| 41 | FIX-91 (تصغير صور الواجهة WebP + `media:slim`) | `migrate --force` · `help:sync` · `optimize:clear` · `optimize` · `filament:optimize` · `media:slim` ثم `media:slim --yes` |
| 42 | FIX-92 (BreadcrumbList · كانونيكال · /index.php · مقاسات الصور · سطر اختار لعربيتك) | `migrate --force` · `help:sync` · `optimize:clear` · `optimize` · `filament:optimize` |
| 43 | FIX-93 (كل JSON-LD آمن من @context) | `optimize:clear` · `optimize` · `filament:optimize` |

> بعد آخر خطوة: النقل للدومين الرئيسي في [`DEPLOY-MAIN.md`](DEPLOY-MAIN.md).

`RolesSeeder` = `~/bin/php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder" --force`

</div>
