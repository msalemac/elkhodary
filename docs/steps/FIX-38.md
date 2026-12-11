# FIX #38 — is_training cannot be null

**العَرَض:** زرار "توليد بيانات تجريبية" ← `Column 'is_training' cannot be null` في `item_variants`.

**السبب:** الصنف اتعمل من غير ما `is_training` يتحدد (القيمة الافتراضية في قاعدة البيانات، لكن في الموديل = null)،
وبعدين `ensureDefaultVariant()` و`VariantGenerator` بيبعتوا `null` صريح للنسخة.

**الحل (3 طبقات):**
- `HasTrainingFlag`: وقت الإنشاء دايماً قيمة bool صريحة.
- `Item::ensureDefaultVariant()` و`VariantGenerator`: `(bool)` cast.

**قاعدة:** أي عمود NOT NULL له default في القاعدة — ماتبعتلوش `$model->attr` من موديل لسه متعملّش refresh؛ اعمل cast أو قيمة صريحة.
