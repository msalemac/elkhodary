# D-3 — أدلة md + ملف النقل من الواقع + أمر التأكد من GitHub

- `docs/DEPLOY-MAIN.md` — اتكتب من جديد من النقل الفعلي (21–22 ديسمبر): `elkhodary_main` · Enter بدل yes · مكان ملف النسخ الاحتياطي · demo:clear · Force HTTPS · أرشفة dev · جدول المشاكل وحلولها.
- `docs/guides/CUSTOMER.md` · `STAFF.md` · `MANAGER.md` · `DEVELOPER.md` — من نفس محتوى الـ PDF (ما بيختلفوش). دليل الموظف بالشاشات اللي دور "إدخال البيانات" بيفتحها فعلًا.
- `scripts/check-docs.sh` — بيتأكد إن كل الوثائق والـ PDF موجودة هنا وعلى GitHub ومطابقة، وإن كل ملفات المشروع = main، ومفيش .env أو باسوردات على GitHub.
- `README.md` و`SETUP.md` — روابط وجدول الخطوات.

## الأوامر
```bash
cd ~/elkhodary && bash scripts/check-docs.sh
```
