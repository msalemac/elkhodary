# STEP 04c — إخفاء زرار الحذف على حسابك وآخر مطوّر

Filament بيحدد ظهور أزرار الجدول من الـ Policy بس، فقواعد `canDelete`/`canEdit` في `UserResource` ما كانتش بتخفي الزرار (الحذف نفسه كان بيترفض من الموديل).
التعديل: `->visible()` صريح على EditAction وDeleteAction في الجدول وصفحة التعديل.
