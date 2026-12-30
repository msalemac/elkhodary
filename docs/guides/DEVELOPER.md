<div dir="rtl">

# 🛠️ دليل المطوّر — طريقة العمل
> 📚 الأدلة: [العميل](CUSTOMER.md) · [الموظف](STAFF.md) · [المدير](MANAGER.md) · [المطوّر](DEVELOPER.md) · [المشروع](../../README.md) · [التركيب](../SETUP.md) · [النقل](../DEPLOY-MAIN.md)

النسخة المصوّرة (كل الشاشات): [`elkhodary-guide-developer.pdf`](../elkhodary-guide-developer.pdf) · التركيب من الصفر: [`SETUP.md`](../SETUP.md) · النقل: [`DEPLOY-MAIN.md`](../DEPLOY-MAIN.md) · سجل كل خطوة اتعملت: [`docs/steps/`](../steps)

## طريقة الشغل (المعتمدة)
1. كل تعديل ← **ملف zip لوحده** + أوامره (موجودة في `docs/steps/<الخطوة>.md`).
2. بيتطبّق على **dev** الأول ← تجربة ← `git push origin dev`.
3. لما dev يبقى تمام ← `main` (بعد التأكد إن main مافيهوش حاجة مش في dev):
   ```bash
   git fetch origin && git merge-base --is-ancestor origin/main dev && git push origin dev:main
   ```
4. على الإنتاج: `cd ~/elkhodary && ./deploy.sh` + أي أوامر زيادة في ملف الخطوة (shield · RolesSeeder · reports:sync · help:sync).
5. **قبل أي تحديث على الإنتاج:** نسخة احتياطية
   ```bash
   BACKUP_CNF=$HOME/.elkhodary-main-backup.cnf bash ~/elkhodary/scripts/backup-db.sh elkhodary_main
   ```

## قواعد ثابتة
- بيانات القاعدة بتتكتب في الترمينال بس — عمرها ما تتحط في اللوحة أو zip أو GitHub. `.env` ما يترفعش.
- أي شاشة أو خانة جديدة ← ⓘ في `help/ar.php` + "شرح الصفحة" (`page.<اسم_الكلاس>`) ← `help:sync` ثم `help:check`.
- أي كلام في الموقع من `t('key', 'الافتراضي')` (بيتعدّل من النصوص).
- الاختبارات على قاعدة اسمها بيخلص بـ `_test` بس (حارس في كل اختبار):
  ```bash
  DB_CONNECTION=mysql DB_DATABASE=elk_test DB_USERNAME=... DB_PASSWORD=... vendor/bin/phpunit
  ```
- ملء المحتوى ما يكتبش فوق بيانات حقيقية، وبياخد نسخة الأول.

## 🧱 التقنيات والبنية

**الأساس**

- Laravel 13 · PHP 8.4 · MariaDB (utf8mb4) · Livewire 4 · Filament 5 (اللوحة) · Blade + CSS خفيف (الموقع).
- مديولات nwidart: كل مديول فيه app/ (Models · Filament · Support · Settings · Providers) و database/ و routes/ و help/ar.php.
- spatie: settings (كل الإعدادات) · permission + Filament Shield (الأدوار) · medialibrary (الصور) · activitylog (سجل العمليات).
- الطابور والكاش والجلسات على القاعدة (database) — مفيش Redis.

**المديولات**

| المديول | فيه إيه |
|---|---|
| System | الإعدادات · المظهر · المستخدمين والأدوار · 2FA · الصيانة · المعالج · التدريب · الإشعارات · السيو |
| Catalog | الأصناف والنسخ · الأقسام · الماركات · الخصائص · العروض · الاستفسارات والعملاء · التجار · اختار لعربيتك |
| Stock | فواتير الشراء · البيع والمرتجع · الحجوزات · الدفعات FIFO · حركة المخزون · بطاقة الصنف |
| Content | الرئيسية (الشبكة) · الصفحات · القوايم · التحويلات · سجل 404 |
| Services | الخدمات · الفريق · الأسئلة · شغل ركّبناه · أماكن الإعلانات |
| Reports | مركز التقارير · وضع الأسعار في المعرض |
| Help | الشروحات ⓘ وصحتها وملاحظات 👎 |
| Booking · Fleet · TradeIn · Visits | مديولات اختيارية: الحجز · الأساطيل · بيع طقمك · عربيات العملاء والزيارات |

**قواعد ثابتة في الكود**

- كل كلمة في الموقع من النصوص (texts:sync) · كل خانة ليها ⓘ من help/ar.php (help:check).
- الحساس (التكلفة · التاجر · الربح · تعديل السعر) بصلاحيات خانات (Fields::can) — والمطوّر بيعدّي كل حاجة (Gate::before).
- وضع التدريب: HasTrainingFlag على الجداول التشغيلية + TrainingGuard (منع تعديل الحقيقي والإعدادات) + StockLedger::trainingGuard.
- الاختبارات على قاعدة اسمها لازم يخلص بـ _test (حارس في كل اختبار).

## 🖥️ السيرفر والنسخ

**النسختين**

|   | الإنتاج | التطوير |
|---|---|---|
| المجلد | ~/elkhodary | ~/elkhodary-dev |
| الدومين | elkhodary.net | dev.elkhodary.net |
| الفرع | main | dev |
| الكاش | optimize + filament:optimize | من غير كاش |
| الأرشفة | مفتوحة | مقفولة دايمًا + باسورد |

**ثوابت السيرفر**

- PHP في الترمينال: ~/bin/php دايمًا (php العادي = CGI).
- الويب: exec/proc_open مقفولين ← النقل والتصدير PHP صافي.
- سطر cron كل دقيقة لكل نسخة: schedule:run (الطابور · الصور · بناء الواجهة · السحب · التنبيهات).
- بيانات القاعدة بتتكتب في الترمينال بس (site:env) — عمرها ما تتحط في اللوحة أو zip.
- OPcache لازم يبقى شغّال (النظام ← الصيانة بتقولك).

## ⓘ الشروحات في كل حتة (D-4)

**إزاي بتشتغل**

- أي خانة في اللوحة ملهاش withHelp بتاخد ⓘ لوحدها (Field::configureUsing ← HelpAuto::forField).
- الترتيب: withHelp('key') الصريح ← f.{الشاشة}.{الخانة} ← f.{الخانة} (عام) ← شرح بيتكتب لوحده من الاسم والنوع.
- الأعمدة: ⓘ جنب العنوان والشرح بالوقوف/الضغط (headerTooltip) — c.{الشاشة}.{العمود} ← f.{الشاشة}.{العمود} ← f.{العمود}.
- الشاشة = اسم الـ Resource أو الصفحة بالـ snake: ItemResource ← item · ManageStore ← manage_store.
- الشروحات المتولّدة في Modules/{X}/help/fields.php — و ar.php بيكسب عليها. الاتنين بيتعدّلوا من مركز الشروحات.
- شاشات الباكدجات (Shield) مستثناة عشان ما تقعش — شرح الصفحة نفسه موجود.
- خانة جديدة؟ مش لازم تعمل حاجة — بس الأحسن تكتبلها شرح في ar.php (f.{الشاشة}.{الخانة}) وتعمل help:sync.

## ⌨️ أوامر مهمة

| الأمر | بيعمل إيه |
|---|---|
| ./deploy.sh | تحديث النسخة من GitHub: pull + composer + migrate + كاش (بيرفض لو فيه تعديلات مش commit) |
| site:env | كتابة .env (الدومين + القاعدة) من الترمينال |
| site:admin | حساب المطوّر أو تغيير باسورده أو فك 2FA |
| site:export / site:import | نقل الموقع كله (القاعدة + الصور) بملف واحد مع فحص البصمة |
| migrate --force | جداول وإعدادات جديدة |
| shield:generate --all --panel=admin --option=permissions -n | صلاحيات الشاشات الجديدة |
| db:seed --class=…RolesSeeder --force | توزيع الصلاحيات على الأدوار (بعد أي شاشة أو تقرير جديد) |
| reports:sync | صلاحيات التقارير الجديدة |
| help:sync · help:check | الشروحات ⓘ: مزامنة · التأكد إن كل ⓘ ليها شرح |
| texts:sync | نصوص الموقع |
| optimize:clear · optimize · filament:optimize | مسح الكاش وبناؤه |
| app:launch-check | قايمة الإطلاق |
| demo:seed --only=X · demo:clear --only=X | البيانات التجريبية: إضافة/مسح مجموعة لوحدها (demo:seed --list = المجموعات). على الأساسي محتاج "تشغيل الإضافة" من اللوحة الأول |
| fitment:import-ankusi --queued | بيانات العربيات |
| assets:build | طلب بناء الواجهة (بيتنفّذ من الـ cron) |

## 🆕 إضافات FIX-94 → 138 (للمطوّر)
> الجدول الكامل: [docs/steps/FIX-94-138.md](../steps/FIX-94-138.md)

- **إعدادات جديدة (spatie):** `DashboardSettings` (group `dashboard`: أزرار صفحة البداية) · `BackupSettings` (group `backup`: Drive + `health_key`) · `FitmentSettings`: `tools_locked`, `tools_password` (bcrypt), `tools_unlock_hours` · `StoreSettings`: `grid_*`, `cat_bar_*`, `header_tabs_mobile` · `Category.size_bar` (json، بيتورث من الأب: `sizeBarConfig()`).
- **أوامر:** `backup:drive {--force}` (مجدول 04:00) · `log:errors {--n=5}` · زرار الصيانة بيسجّل أوامر الموديولات من `Maintenance::CLASSES`.
- **Routes:** `/_health/{key}` (throttle 30/min) · `/_system/google-drive/connect|callback` · `/our-work/{job}` · `POST /fitment/tools/unlock` (throttle 6/10).
- **Support:** `SizeBar` · `CatBar` · `QuickLinks` (الظهور = `canAccess()` + `shouldRegisterNavigation()`) · `DriveBackup` · `Widget::toolsLocked()` (الأدوات مقفولة = `Widget::tools()` فاضية للزائر ← كل اللينكات بتستخبى).
- **سجل الإعدادات** (`LogsSettingsChanges`) بيخفي أي مفتاح فيه `password|secret|token|_key`.
- **اختبار اللوحة** `PanelSmokeTest` بيفتح كل الشاشات — شغّله بعد أي شاشة جديدة.

## 🚀 التحديث والنقل

**تحديث بملف zip (طريقة المشروع)**

1. فك الملف في ~/elkhodary-dev: unzip -o X-files.zip
2. أوامر الخطوة (موجودة في docs/steps/ وجدول SETUP §17)
3. جرّب على dev.elkhodary.net
4. git add -A && git commit && git push origin dev
5. لما dev يبقى تمام: انقله لـ main (docs/DEPLOY-MAIN.md)
6. على الإنتاج: ./deploy.sh

**البيانات التجريبية على الموقع الأساسي (FIX-78)**

1. النظام ← البيانات التجريبية ← "تشغيل الإضافة" (الصفحة للمطوّر بس).
2. أضف المجموعة اللي عايز تجربها بزرار "أضف" (أو demo:seed --only=اسمها).
3. جرّب — البيانات هتظهر في الموقع للزوار لحد ما تمسحها.
4. امسح المجموعة بزرار "امسح" جنبها (المعتمدة الأول: sales قبل purchases) أو "مسح البيانات التجريبية" للكل.
5. "إيقاف الإضافة" ← والإضافة تتقفل تاني.

**النقل لسيرفر أو دومين جديد**

- التفاصيل كاملة في docs/DEPLOY-MAIN.md و SETUP §12: site:export ← site:env (نفس APP_KEY) ← site:import ← launch-check.

## 🛠️ حل المشاكل

| المشكلة | الحل |
|---|---|
| "حدث خطأ أثناء تحميل الصفحة" في اللوحة | الصيانة ← **آخر أخطاء الموقع** (`log:errors`) — لو الخطأ مش متسجّل بوقته: ModSecurity، استثناء Livewire من WHM (SETUP §10.1) |
| `MissingSettings ... properties were missing` | ملف في `database/settings` ما وصلش السيرفر أو `migrate --force` ما اتشغلش (FIX-133) |
| زرار في الصيانة: `command ... does not exist` | أمر موديول متسجّل للترمينال بس — ضيفه في `Maintenance::CLASSES` (FIX-135) |
| `Placeholder::withHelp does not exist` | `withHelp` على `Field` بس — استخدم TextInput readOnly (FIX-127) |
| CheckboxList: "الاختيار ... مش صحيح" وهو مش متعلّم | قيمة قديمة اتشالت من options — نضّفها في `afterStateHydrated` (FIX-131) |
| الصور مش ظاهرة | storage:link أو الصيانة ← "إصلاح لينك الصور" |
| الصور المصغّرة مش بتتعمل | سطر الـ cron |
| "تم الحفظ" ومفيش حاجة اتغيّرت | optimize:clear |
| optimize بيقع عند views | فولدر views مسجّل ومش موجود (اتصلّح في FIX-71) |
| deploy.sh بيرفض | ملف اتعدّل على السيرفر: git status ثم git checkout -- الملف |
| ما بيدخلش بعد 2FA | كود احتياطي · المستخدمين ← "إلغاء 2FA" · site:admin |
| المدير مش شايف تقرير | reports:sync ثم RolesSeeder |
| عربي بيظهر ???? | القاعدة لازم utf8mb4 قبل أي استيراد |
| اللوحة بطيئة | OPcache + optimize + filament:optimize |

## التأكد إن الوثائق والكود على GitHub
```bash
cd ~/elkhodary && bash scripts/check-docs.sh
```

</div>
