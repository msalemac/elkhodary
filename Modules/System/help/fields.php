<?php

/**
 * D-4: شروحات ⓘ للخانات والأعمدة (f.{الشاشة}.{الخانة} · f.{الخانة}) — اتولّدت مرة واحدة وبتتعدّل من مركز الشروحات.
 * ar.php في نفس الفولدر بيكسب لو فيه نفس المفتاح. HelpAuto بيختار الشرح لكل خانة لوحده.
 */
return [
    'f.name' => [
        'title' => 'الاسم',
        'short' => 'الاسم زي ما هيظهر في اللوحة (والموقع لو ليه صفحة)',
        'staff' => 'اكتبه واضح وقصير — هو اللي بيتدوّر بيه في البحث وبيظهر في القوايم والتقارير.',
    ],
    'f.title' => [
        'title' => 'العنوان',
        'short' => 'العنوان اللي بيظهر فوق',
        'staff' => 'قصير وواضح — أول حاجة الزائر أو الموظف بيقراها.',
    ],
    'f.label' => [
        'title' => 'الاسم الظاهر',
        'short' => 'الكلمة اللي بتظهر للي بيستخدم الشاشة أو الموقع',
        'staff' => 'اكتبها زي ما عايزها تتقري بالظبط (بالعربي).',
    ],
    'f.label_ar' => [
        'title' => 'الاسم بالعربي',
        'short' => 'الاسم اللي بيظهر للعميل',
        'staff' => 'زي ما الناس بتقوله في المحل.',
    ],
    'f.notes' => [
        'title' => 'ملاحظات',
        'short' => 'ملاحظات داخلية للفريق',
        'staff' => 'العميل عمره ما بيشوفها. اكتب أي حاجة تفيد اللي بعدك (اتفاق، تنبيه، تفاصيل).',
    ],
    'f.note' => [
        'title' => 'ملاحظة',
        'short' => 'ملاحظة داخلية',
        'staff' => 'للفريق بس — مش بتظهر للعميل.',
    ],
    'f.staff_notes' => [
        'title' => 'ملاحظات الفريق',
        'short' => 'ملاحظات داخلية على الطلب',
        'staff' => 'للفريق بس: اتكلمت معاه؟ اتفقتوا على إيه؟ — بتفضل مع الطلب.',
    ],
    'f.internal_notes' => [
        'title' => 'ملاحظات داخلية',
        'short' => 'ما بتظهرش للعميل',
        'staff' => 'للفريق بس.',
    ],
    'f.phone' => [
        'title' => 'الموبايل',
        'short' => 'رقم موبايل مصري (11 رقم)',
        'staff' => '01xxxxxxxxx من غير مسافات أو +2. نفس الرقم = نفس العميل في الاستفسارات والحجوزات.',
    ],
    'f.whatsapp' => [
        'title' => 'واتساب',
        'short' => 'رقم الواتساب (11 رقم)',
        'staff' => 'لو نفس الموبايل سيبه زي ما هو.',
    ],
    'f.email' => [
        'title' => 'الإيميل',
        'short' => 'إيميل صحيح',
        'staff' => 'name@example.com — بيستخدم في الإشعارات والتواصل.',
    ],
    'f.is_visible' => [
        'title' => 'ظاهر',
        'short' => 'ظاهر في الموقع / القوايم ولا مستخبي',
        'staff' => 'مقفول = مستخبي من غير ما يتمسح (ترجّعه وقت ما تحب). البيانات بتفضل زي ما هي.',
    ],
    'f.visible' => [
        'title' => 'ظاهر',
        'short' => 'ظاهر ولا مستخبي',
        'staff' => 'مقفول = مستخبي من غير مسح.',
    ],
    'f.is_active' => [
        'title' => 'فعّال',
        'short' => 'شغّال ولا متوقف',
        'staff' => 'المتوقف ما بيستخدمش في أي حاجة جديدة، بس سجله بيفضل.',
    ],
    'f.is_published' => [
        'title' => 'منشور',
        'short' => 'منشور للزوار ولا مسودة',
        'staff' => 'المسودة بتشوفها في اللوحة بس.',
    ],
    'f.is_featured' => [
        'title' => 'مميز',
        'short' => 'بيظهر في الأماكن المميزة (الرئيسية)',
        'staff' => 'استخدمه للأهم بس عشان المميز يفضل مميز.',
    ],
    'f.sort_order' => [
        'title' => 'الترتيب',
        'short' => 'الأصغر بيظهر الأول',
        'staff' => '1 قبل 2. أو اسحب السطر في الجدول (لو فيه ⇅).',
    ],
    'f.sort' => [
        'title' => 'الترتيب',
        'short' => 'الأصغر بيظهر الأول',
        'staff' => 'أو اسحب السطر في الجدول.',
    ],
    'f.url' => [
        'title' => 'الرابط',
        'short' => 'رابط كامل (https://…) أو داخلي (/…)',
        'staff' => 'الداخلي أحسن لصفحات الموقع: /services · /fitment. الخارجي لازم يبدأ بـ https://.',
    ],
    'f.link' => [
        'title' => 'الرابط',
        'short' => 'اضغط عليه يتنسخ',
        'staff' => 'الرابط ثابت — ابعته على الواتساب أو حطه في إعلان.',
    ],
    'f.slug' => [
        'title' => 'الرابط (إنجليزي)',
        'short' => 'جزء الرابط بعد اسم الموقع',
        'staff' => 'فاضي = بيتعمل من الاسم. ما تغيّروش بعد ما تنشره (اللينكات القديمة).',
    ],
    'f.description' => [
        'title' => 'الوصف',
        'short' => 'وصف يظهر للعميل',
        'staff' => 'جملتين تلاتة بيشرحوا الحاجة ببساطة — وبيساعدوا جوجل.',
    ],
    'f.summary' => [
        'title' => 'ملخص',
        'short' => 'سطر أو اتنين',
        'staff' => 'بيظهر في الكروت والقوايم.',
    ],
    'f.intro' => [
        'title' => 'المقدمة',
        'short' => 'الكلام اللي في أول الصفحة/البوكس',
        'staff' => 'قصير ويشد.',
    ],
    'f.text' => [
        'title' => 'النص',
        'short' => 'الكلام اللي هيظهر',
        'staff' => 'بسيط ومباشر.',
    ],
    'f.caption' => [
        'title' => 'التعليق',
        'short' => 'سطر تحت الصورة/الفيديو',
        'staff' => 'اختياري.',
    ],
    'f.image' => [
        'title' => 'الصورة',
        'short' => 'صورة واضحة',
        'staff' => 'JPG/PNG/WebP — الكبيرة بتتصغّر لوحدها.',
    ],
    'f.images' => [
        'title' => 'الصور',
        'short' => 'صور',
        'staff' => 'أول صورة هي الأساسية — اسحب عشان ترتّب.',
    ],
    'f.icon' => [
        'title' => 'الأيقونة',
        'short' => 'أيقونة من المكتبة أو أيقوناتي',
        'staff' => 'دوّر بالعربي أو بالإنجليزي.',
    ],
    'f.color' => [
        'title' => 'اللون',
        'short' => 'لون العلامة/الشارة',
        'staff' => 'اختار لون واضح على الأبيض والأسود.',
    ],
    'f.address' => [
        'title' => 'العنوان',
        'short' => 'العنوان بالتفصيل',
        'staff' => 'الشارع والمنطقة وعلامة مميزة — بيستخدم للتوصيل والزيارات.',
    ],
    'f.governorate' => [
        'title' => 'المحافظة',
        'short' => 'المحافظة',
        'staff' => 'بتستخدم في الفلترة والتقارير (منين الطلبات بتيجي).',
    ],
    'f.city' => [
        'title' => 'المدينة / المنطقة',
        'short' => 'المدينة',
        'staff' => 'للفلترة والتوصيل.',
    ],
    'f.year' => [
        'title' => 'السنة',
        'short' => 'سنة الصنع',
        'staff' => '4 أرقام (2018).',
    ],
    'f.year_from' => [
        'title' => 'من سنة',
        'short' => 'أول سنة',
        'staff' => 'الموديل ده من سنة كام.',
    ],
    'f.year_to' => [
        'title' => 'لحد سنة',
        'short' => 'آخر سنة',
        'staff' => 'فاضي = لسه بيتصنع.',
    ],
    'f.make' => [
        'title' => 'الماركة',
        'short' => 'ماركة العربية',
        'staff' => 'اختار من الماركات (تويوتا، هيونداي…).',
    ],
    'f.car_make_id' => [
        'title' => 'الماركة',
        'short' => 'ماركة العربية',
        'staff' => 'اختار من الماركات.',
    ],
    'f.model' => [
        'title' => 'الموديل',
        'short' => 'موديل العربية',
        'staff' => 'زي ما مكتوب عليها (إلنترا، كورولا…).',
    ],
    'f.plate' => [
        'title' => 'رقم اللوحة',
        'short' => 'لوحة العربية',
        'staff' => 'زي ما مكتوبة — بتسهّل تلاقي العربية في سجل الزيارات.',
    ],
    'f.code' => [
        'title' => 'الكود',
        'short' => 'كود فريد',
        'staff' => 'بيتعمل لوحده — بيتطبع على الملصق وبيتدوّر بيه.',
    ],
    'f.sku' => [
        'title' => 'كود النسخة',
        'short' => 'كود فريد لكل نسخة/مقاس',
        'staff' => 'بيتعمل لوحده من كود الصنف.',
    ],
    'f.number' => [
        'title' => 'الرقم',
        'short' => 'الرقم المسلسل',
        'staff' => 'بيتعمل لوحده — استخدمه في المتابعة مع العميل.',
    ],
    'f.key' => [
        'title' => 'المفتاح',
        'short' => 'اسم داخلي ثابت',
        'staff' => 'للنظام — ما تغيّروش.',
    ],
    'f.status' => [
        'title' => 'الحالة',
        'short' => 'المرحلة اللي هو فيها دلوقتي',
        'staff' => 'غيّرها مع تقدّم الشغل — والتقارير بتعتمد عليها.',
    ],
    'f.type' => [
        'title' => 'النوع',
        'short' => 'النوع',
        'staff' => 'اختار المناسب.',
    ],
    'f.source' => [
        'title' => 'المصدر',
        'short' => 'جه منين',
        'staff' => 'بيساعد تعرف أنهي قناة بتجيب شغل.',
    ],
    'f.reason' => [
        'title' => 'السبب',
        'short' => 'السبب باختصار',
        'staff' => 'بيتسجّل للمتابعة والتقارير.',
    ],
    'f.value' => [
        'title' => 'القيمة',
        'short' => 'القيمة',
        'staff' => 'اكتبها بالشكل المطلوب.',
    ],
    'f.amount' => [
        'title' => 'المبلغ',
        'short' => 'بالجنيه',
        'staff' => 'رقم بالجنيه المصري.',
    ],
    'f.price' => [
        'title' => 'السعر',
        'short' => 'بالجنيه',
        'staff' => 'رقم بالجنيه المصري.',
    ],
    'f.total' => [
        'title' => 'الإجمالي',
        'short' => 'بالجنيه',
        'staff' => 'بيتحسب لوحده.',
    ],
    'f.qty' => [
        'title' => 'الكمية',
        'short' => 'العدد',
        'staff' => 'بالوحدة المختارة.',
    ],
    'f.unit' => [
        'title' => 'الوحدة',
        'short' => 'فردة · طقم · علبة…',
        'staff' => 'السعر والكمية بيتحسبوا بيها.',
    ],
    'f.stock_qty' => [
        'title' => 'المخزون',
        'short' => 'الكمية الموجودة',
        'staff' => 'بتتحسب من الحركات (شراء/بيع/جرد).',
    ],
    'f.from' => [
        'title' => 'من',
        'short' => 'البداية',
        'staff' => 'تاريخ/رابط البداية حسب الشاشة.',
    ],
    'f.to' => [
        'title' => 'إلى',
        'short' => 'النهاية',
        'staff' => 'تاريخ/رابط النهاية حسب الشاشة.',
    ],
    'f.starts_at' => [
        'title' => 'يبدأ',
        'short' => 'من إمتى يظهر/يشتغل',
        'staff' => 'فاضي = من دلوقتي.',
    ],
    'f.ends_at' => [
        'title' => 'ينتهي',
        'short' => 'لحد إمتى',
        'staff' => 'فاضي = من غير نهاية. بعد التاريخ ده بيستخبى لوحده.',
    ],
    'f.expires_at' => [
        'title' => 'ينتهي',
        'short' => 'تاريخ الانتهاء',
        'staff' => 'بعده ما بيشتغلش.',
    ],
    'f.date' => [
        'title' => 'التاريخ',
        'short' => 'التاريخ',
        'staff' => 'اختار من النتيجة.',
    ],
    'f.created_at' => [
        'title' => 'اتعمل',
        'short' => 'إمتى اتسجّل',
        'staff' => 'وقت الإضافة.',
    ],
    'f.updated_at' => [
        'title' => 'آخر تعديل',
        'short' => 'إمتى اتعدّل آخر مرة',
        'staff' => 'مين عدّل إيه: سجل العمليات.',
    ],
    'f.last_seen_at' => [
        'title' => 'آخر ظهور',
        'short' => 'آخر مرة اتشاف/اتستخدم',
        'staff' => 'لمعرفة النشاط.',
    ],
    'f.user' => [
        'title' => 'المستخدم',
        'short' => 'الموظف',
        'staff' => 'مين عمل/مسؤول.',
    ],
    'f.user_id' => [
        'title' => 'الموظف',
        'short' => 'الموظف المسؤول',
        'staff' => 'من المستخدمين.',
    ],
    'f.customer_id' => [
        'title' => 'العميل',
        'short' => 'العميل',
        'staff' => 'دوّر بالاسم أو الموبايل — أو ضيف عميل جديد.',
    ],
    'f.customer' => [
        'title' => 'العميل',
        'short' => 'العميل',
        'staff' => 'من العملاء.',
    ],
    'f.current' => [
        'title' => 'كلمة مرورك الحالية',
        'short' => 'للتأكيد إنه إنت',
        'staff' => 'كلمة مرور حسابك في اللوحة.',
    ],
    'f.password' => [
        'title' => 'كلمة المرور',
        'short' => '10 حروف على الأقل (حروف وأرقام)',
        'staff' => 'ما تستخدمش نفس باسورد حساب تاني.',
    ],
    'f.password_confirmation' => [
        'title' => 'تأكيد كلمة المرور',
        'short' => 'نفس اللي فوق',
        'staff' => 'اكتبها تاني بالظبط.',
    ],
    'f.hits' => [
        'title' => 'مرات الاستخدام',
        'short' => 'كام مرة اتفتح',
        'staff' => 'بيزيد لوحده.',
    ],
    'f.path' => [
        'title' => 'المسار',
        'short' => 'الرابط جوه الموقع',
        'staff' => 'يبدأ بـ /.',
    ],
    'f.technician' => [
        'title' => 'الفني',
        'short' => 'الفني اللي اشتغل',
        'staff' => 'للمتابعة والتقييم.',
    ],
    'f.done_at' => [
        'title' => 'اتعمل في',
        'short' => 'تاريخ التنفيذ',
        'staff' => 'إمتى الشغل خلص.',
    ],
    'f.next_due_date' => [
        'title' => 'الميعاد الجاي',
        'short' => 'إمتى الخدمة الجاية',
        'staff' => 'بيتحسب من آخر زيارة.',
    ],
    'f.cars' => [
        'title' => 'العربيات',
        'short' => 'العربيات المرتبطة',
        'staff' => 'اختار العربيات اللي ينطبق عليها.',
    ],
    'f.area' => [
        'title' => 'الجزء',
        'short' => 'فين بيظهر (اللوحة / الموقع)',
        'staff' => 'للتنظيم.',
    ],
    'f.modified' => [
        'title' => 'متعدّل',
        'short' => 'اتعدّل من اللوحة',
        'staff' => 'التعديل بتاعك بيفضل حتى مع التحديثات.',
    ],
    'f.mode' => [
        'title' => 'الطريقة',
        'short' => 'طريقة الشغل',
        'staff' => 'اختار المناسب.',
    ],
    'f.items' => [
        'title' => 'العناصر',
        'short' => 'السطور',
        'staff' => 'أضف واحد لكل عنصر.',
    ],
    'f.hours' => [
        'title' => 'المواعيد',
        'short' => 'مواعيد الشغل',
        'staff' => 'لكل يوم.',
    ],
    'f.map' => [
        'title' => 'الخريطة',
        'short' => 'رابط جوجل ماب',
        'staff' => 'افتح المكان في جوجل ماب ← مشاركة ← انسخ الرابط.',
    ],
    'f.meta_title' => [
        'title' => 'عنوان جوجل',
        'short' => 'العنوان في نتيجة جوجل (لحد 60 حرف)',
        'staff' => 'فاضي = العنوان العادي.',
    ],
    'f.meta_description' => [
        'title' => 'وصف جوجل',
        'short' => 'الوصف تحت العنوان في جوجل (120–160 حرف)',
        'staff' => 'جملة بتشجع على الضغط.',
    ],
    'f.content' => [
        'title' => 'المحتوى',
        'short' => 'الكلام الأساسي',
        'staff' => 'المحرر بيدعم عناوين وقوايم وصور ولينكات.',
    ],
    'f.blocks' => [
        'title' => 'البلوكات',
        'short' => 'أجزاء إضافية للصفحة',
        'staff' => 'نص · صور · فيديو · أسئلة — اسحب عشان ترتّب.',
    ],
    'f.video_url' => [
        'title' => 'فيديو',
        'short' => 'رابط يوتيوب/تيك توك',
        'staff' => 'انسخه من زرار مشاركة.',
    ],
    'f.brand_id' => [
        'title' => 'الماركة',
        'short' => 'ماركة المنتج',
        'staff' => 'من الماركات.',
    ],
    'f.category_id' => [
        'title' => 'القسم',
        'short' => 'القسم',
        'staff' => 'من الأقسام.',
    ],
    'f.lines_count' => [
        'title' => 'السطور',
        'short' => 'عدد السطور',
        'staff' => 'كام صنف في الفاتورة.',
    ],
    'f.repairs' => [
        'title' => 'التصليحات',
        'short' => 'اللي اتعمل',
        'staff' => 'سطر لكل تصليح.',
    ],
    'f.visits_max_visited_at' => [
        'title' => 'آخر زيارة',
        'short' => 'آخر مرة العربية جت',
        'staff' => 'من سجل الزيارات.',
    ],
    'f.bolt_pattern' => [
        'title' => 'PCD',
        'short' => 'عدد المسامير × قطر الدايرة',
        'staff' => '5x114.3 مثلًا.',
    ],
    'f.tire_sizes' => [
        'title' => 'مقاسات الكاوتش',
        'short' => 'الأصلية',
        'staff' => '205/55R16.',
    ],
    'f.code_prefix' => [
        'title' => 'بادئة الكود',
        'short' => 'الحروف اللي قبل رقم الكود',
        'staff' => 'مثلًا RIM ← RIM-0001.',
    ],
    'f.is_locked' => [
        'title' => 'مقفول من التحديث',
        'short' => 'الاستيراد ما بيغيّرش بياناته',
        'staff' => 'بيتقفل لوحده لما تعدّل بإيدك.',
    ],
    'f.activity_log.causer_name' => [
        'title' => 'بواسطة',
        'short' => 'الموظف اللي عمل التعديل',
        'staff' => 'فاضي = النظام نفسه (أمر أو جدولة).',
    ],
    'f.activity_log.changes_list' => [
        'title' => 'اللي اتغيّر',
        'short' => 'القيمة القديمة ← الجديدة',
        'staff' => 'الباسوردات عمرها ما بتتسجّل.',
    ],
    'f.activity_log.log_name' => [
        'title' => 'النوع',
        'short' => 'الجزء اللي اتعدّل (أصناف · صفحات · مخزون…)',
        'staff' => 'فلتر بيه عشان توصل بسرعة.',
    ],
    'f.manage_appearance.copyright_text' => [
        'title' => 'سطر الحقوق',
        'short' => 'آخر سطر في الفوتر',
        'staff' => 'فاضي = © السنة + اسم الموقع.',
    ],
    'f.manage_appearance.font' => [
        'title' => 'خط الموقع',
        'short' => 'الخط اللي الموقع كله مكتوب بيه',
        'staff' => 'كلهم بيدعموا العربي.',
    ],
    'f.manage_appearance.footer_show_hours' => [
        'title' => 'مواعيد العمل في الفوتر',
        'short' => 'كارت المواعيد',
        'staff' => 'المواعيد نفسها من الإعدادات ← التواصل.',
    ],
    'f.manage_appearance.footer_show_map' => [
        'title' => 'زرار الخريطة',
        'short' => 'زرار "افتح الخريطة" في الفوتر',
        'staff' => 'محتاج رابط Google Maps في التواصل.',
    ],
    'f.manage_appearance.footer_show_payments' => [
        'title' => 'طرق الدفع',
        'short' => 'شرايح طرق الدفع في الفوتر',
    ],
    'f.manage_appearance.footer_show_review' => [
        'title' => 'قيّمنا على جوجل',
        'short' => 'زرار دهبي في الفوتر',
        'staff' => 'محتاج "لينك تقييم جوجل" في إعدادات المتجر.',
    ],
    'f.manage_appearance.panel_brand_colors' => [
        'title' => 'ألوان الموقع في اللوحة',
        'short' => 'الأزرار والروابط في اللوحة بلون الموقع',
    ],
    'f.manage_appearance.panel_font' => [
        'title' => 'خط اللوحة',
        'short' => 'خط اللوحة',
    ],
    'f.manage_appearance.panel_icon_weight' => [
        'title' => 'ستايل أيقونات اللوحة',
        'short' => 'خط · مليانة · طبقتين',
    ],
    'f.manage_appearance.panel_radius' => [
        'title' => 'حواف اللوحة',
        'short' => 'استدارة الكروت والأزرار',
    ],
    'f.manage_appearance.panel_shadow' => [
        'title' => 'ظلال اللوحة',
        'short' => 'ظلال اللوحة',
    ],
    'f.manage_appearance.panel_sidebar_collapsible' => [
        'title' => 'تصغير القائمة',
        'short' => 'زرار يخلي القايمة أيقونات بس (كمبيوتر)',
    ],
    'f.manage_appearance.primary_color' => [
        'title' => 'اللون الأساسي',
        'short' => 'لون الأزرار والعلامات المهمة',
        'staff' => 'النظام بيظبط درجة أغمق للكلام لوحده عشان يبقى مقروء.',
    ],
    'f.manage_appearance.secondary_color' => [
        'title' => 'اللون الثانوي',
        'short' => 'اللون التاني في التدرّجات',
    ],
    'f.manage_appearance.site_radius' => [
        'title' => 'حواف الموقع',
        'short' => 'استدارة الكروت والأزرار',
    ],
    'f.manage_appearance.site_shadow' => [
        'title' => 'ظلال الموقع',
        'short' => 'ظلال الموقع',
    ],
    'f.manage_appearance.theme_mode' => [
        'title' => 'الوضع الافتراضي',
        'short' => 'فاتح · غامق · زي الجهاز',
        'staff' => 'أول زيارة بس — الزائر يقدر يغيّر.',
    ],
    'f.manage_appearance.theme_toggle' => [
        'title' => 'زرار الوضع للزائر',
        'short' => 'زرار 🌙/☀️ فوق',
    ],
    'f.manage_appearance.top_bar_enabled' => [
        'title' => 'الشريط العلوي',
        'short' => 'شريط رسالة فوق الهيدر',
        'staff' => 'للعروض والإعلانات القصيرة.',
    ],
    'f.manage_appearance.top_bar_link' => [
        'title' => 'رابط الشريط',
        'short' => 'اختياري',
    ],
    'f.manage_appearance.top_bar_text' => [
        'title' => 'نص الشريط',
        'short' => 'سطر واحد قصير',
    ],
    'f.manage_contact.day' => [
        'title' => 'اليوم',
        'short' => 'اليوم',
    ],
    'f.manage_contact.default_message' => [
        'title' => 'رسالة الواتساب الافتراضية',
        'short' => 'الكلام اللي بيتكتب لوحده لما العميل يفتح واتساب',
        'staff' => 'السلام عليكم، عايز أستفسر عن…',
    ],
    'f.manage_contact.emails' => [
        'title' => 'الإيميلات',
        'short' => 'إيميلات التواصل',
        'staff' => 'بتظهر في صفحة التواصل والفوتر.',
    ],
    'f.manage_contact.hours_note' => [
        'title' => 'ملاحظة المواعيد',
        'short' => 'سطر تحت المواعيد',
        'staff' => 'مثلًا: الجمعة بعد الصلاة.',
    ],
    'f.manage_contact.map_embed_url' => [
        'title' => 'الخريطة المدمجة',
        'short' => 'رابط "تضمين خريطة" من جوجل ماب',
        'staff' => 'جوجل ماب ← مشاركة ← تضمين خريطة ← انسخ الرابط اللي جوه src.',
    ],
    'f.manage_contact.map_url' => [
        'title' => 'رابط Google Maps',
        'short' => 'رابط مكان المحل',
        'staff' => 'جوجل ماب ← مشاركة ← نسخ الرابط. بيفتح الاتجاهات للعميل.',
    ],
    'f.manage_contact.open' => [
        'title' => 'مفتوح',
        'short' => 'المحل شغال اليوم ده',
        'staff' => 'مقفول = "مقفول" في الموقع.',
    ],
    'f.manage_contact.phones' => [
        'title' => 'التليفونات',
        'short' => 'أرقام الاتصال',
        'staff' => 'أول رقم هو الأساسي.',
    ],
    'f.manage_contact.whatsapp_button_enabled' => [
        'title' => 'زرار الواتساب العائم',
        'short' => 'الزرار الأخضر تحت في الموقع',
        'staff' => 'بيختفي لوحده لما الفوتر يبان.',
    ],
    'f.manage_contact.whatsapp_numbers' => [
        'title' => 'أرقام الواتساب',
        'short' => 'أول رقم هو اللي الأزرار بتفتحه',
    ],
    'f.manage_contact.working_hours' => [
        'title' => 'مواعيد العمل',
        'short' => 'يوم يوم — من / إلى',
        'staff' => 'بتحدد "مفتوح الآن" في الهيدر.',
    ],
    'f.manage_identity.favicon' => [
        'title' => 'أيقونة المتصفح',
        'short' => 'الصورة الصغيرة في التاب',
        'staff' => 'مربعة PNG (512×512).',
    ],
    'f.manage_identity.logo_dark' => [
        'title' => 'لوجو الوضع الغامق',
        'short' => 'نسخة فاتحة من اللوجو',
        'staff' => 'PNG شفاف.',
    ],
    'f.manage_identity.logo_light' => [
        'title' => 'لوجو الوضع الفاتح',
        'short' => 'اللوجو الأساسي',
        'staff' => 'PNG شفاف — عرضه 2–4 أضعاف طوله.',
    ],
    'f.manage_identity.site_name' => [
        'title' => 'اسم الموقع',
        'short' => 'بيظهر في العناوين وجوجل والإيميلات',
    ],
    'f.manage_identity.tagline' => [
        'title' => 'الشعار المختصر',
        'short' => 'سطر تحت الاسم',
        'staff' => 'الخضري بتاع الزوايا · الإسماعيلية.',
    ],
    'f.manage_mail.from_name' => [
        'title' => 'اسم المرسل',
        'short' => 'الاسم اللي بيظهر في الإيميل',
    ],
    'f.manage_mail.notify_emails' => [
        'title' => 'إيميلات الإشعارات',
        'short' => 'مين يوصله إيميل بالجديد',
        'staff' => 'إيميل ← Enter.',
    ],
    'f.manage_mail.reply_to' => [
        'title' => 'الرد يروح على',
        'short' => 'لما العميل يرد على الإيميل',
    ],
    'f.manage_seo.bing_verification' => [
        'title' => 'تحقق Bing',
        'short' => 'الكود من Bing Webmaster',
        'staff' => 'المحتوى بس (من غير <meta>).',
    ],
    'f.manage_seo.business_type' => [
        'title' => 'نوع النشاط',
        'short' => 'لجوجل (بيانات منظّمة)',
        'staff' => 'مركز سيارات / محل قطع غيار.',
    ],
    'f.manage_seo.default_description' => [
        'title' => 'الوصف الافتراضي',
        'short' => 'لأي صفحة من غير وصف',
        'staff' => '120–160 حرف.',
    ],
    'f.manage_seo.extra_schema' => [
        'title' => 'بيانات منظّمة إضافية',
        'short' => 'JSON-LD زيادة (للمتقدم)',
    ],
    'f.manage_seo.facebook_pixel_id' => [
        'title' => 'Meta Pixel',
        'short' => 'رقم البيكسل (أرقام بس)',
        'staff' => 'لإعلانات فيسبوك وانستجرام.',
    ],
    'f.manage_seo.ga4_id' => [
        'title' => 'Google Analytics 4',
        'short' => 'G-XXXXXXXXXX',
    ],
    'f.manage_seo.geo_lng' => [
        'title' => 'خط الطول',
        'short' => 'مكان المحل على الخريطة',
        'staff' => 'من جوجل ماب (الرقم التاني).',
    ],
    'f.manage_seo.google_verification' => [
        'title' => 'تحقق Google',
        'short' => 'الكود من Search Console',
        'staff' => 'المحتوى بس.',
    ],
    'f.manage_seo.gtm_id' => [
        'title' => 'Google Tag Manager',
        'short' => 'GTM-XXXXXXX',
    ],
    'f.manage_seo.home_title' => [
        'title' => 'عنوان الرئيسية',
        'short' => 'عنوان الرئيسية في جوجل',
        'staff' => 'فيه أهم كلمة + المدينة.',
    ],
    'f.manage_seo.indexing_enabled' => [
        'title' => 'الأرشفة',
        'short' => 'جوجل يقدر يأرشف الموقع',
        'staff' => 'اقفلها بس وإنت لسه بتجهّز.',
    ],
    'f.manage_seo.noindex_filtered' => [
        'title' => 'صفحات الفلاتر',
        'short' => 'نتايج الفلاتر ما تتأرشفش',
        'staff' => 'بيمنع صفحات مكررة في جوجل.',
    ],
    'f.manage_seo.og_image' => [
        'title' => 'صورة المشاركة',
        'short' => 'الصورة لما حد يشارك اللينك (1200×630)',
    ],
    'f.manage_seo.title_format' => [
        'title' => 'شكل العنوان',
        'short' => ':title — :site',
    ],
    'f.manage_seo.where' => [
        'title' => 'فين',
        'short' => 'الكود ده يتحط فين',
    ],
    'f.manage_social.links' => [
        'title' => 'السوشيال',
        'short' => 'رابط لكل منصة',
        'staff' => 'بيظهر في الفوتر وصفحة التواصل.',
    ],
    'f.manage_social.platform' => [
        'title' => 'المنصة',
        'short' => 'المنصة',
    ],
    'f.manage_staff_notifications.event' => [
        'title' => 'الحدث',
        'short' => 'إيه اللي حصل (استفسار · حجز · قلة مخزون…)',
    ],
    'f.manage_store.callback_time_enabled' => [
        'title' => 'ميعاد المكالمة',
        'short' => '"اطلب مكالمة" فيها اختيار الميعاد',
    ],
    'f.manage_store.help_bar_text' => [
        'title' => 'نص الملحوظة',
        'short' => 'الشريط اللي تحت الهيدر',
    ],
    'f.manage_store.price_date' => [
        'title' => 'تاريخ السعر',
        'short' => '"محدّث بتاريخ…" جنب السعر',
    ],
    'f.manage_store.pwa_background_color' => [
        'title' => 'لون شاشة البداية',
        'short' => 'لون شاشة البداية',
    ],
    'f.manage_store.pwa_icon' => [
        'title' => 'أيقونة التطبيق',
        'short' => 'PNG مربعة 512×512',
    ],
    'f.manage_store.pwa_install_prompt' => [
        'title' => 'رسالة "سطّب التطبيق"',
        'short' => 'بعد تاني زيارة',
    ],
    'f.manage_store.pwa_name' => [
        'title' => 'اسم التطبيق',
        'short' => 'اسم التطبيق',
    ],
    'f.manage_store.pwa_short_name' => [
        'title' => 'الاسم تحت الأيقونة',
        'short' => 'لحد 12 حرف',
    ],
    'f.manage_store.pwa_theme_color' => [
        'title' => 'لون الشريط',
        'short' => 'لون شريط الموبايل فوق',
    ],
    'f.manage_store.review_url' => [
        'title' => 'لينك تقييم جوجل',
        'short' => 'رابط "اكتب تقييم" من ملف المحل في جوجل',
        'staff' => 'Google Business ← "اطلب تقييمات" ← انسخ.',
    ],
    'f.manage_videos.file' => [
        'title' => 'ملف الفيديو',
        'short' => 'MP4',
    ],
    'f.manage_videos.instagram_limit' => [
        'title' => 'عدد فيديوهات انستجرام',
        'short' => 'عدد فيديوهات انستجرام',
    ],
    'f.manage_videos.instagram_token' => [
        'title' => 'توكن انستجرام',
        'short' => 'Long-lived access token',
        'staff' => 'بيتحفظ مشفّر.',
    ],
    'f.manage_videos.section_enabled' => [
        'title' => 'قسم الفيديوهات',
        'short' => 'يظهر في الموقع',
    ],
    'f.manage_videos.section_title' => [
        'title' => 'عنوان القسم',
        'short' => 'عنوان القسم',
    ],
    'f.manage_videos.tiktok_client_key' => [
        'title' => 'TikTok Client key',
        'short' => 'من TikTok for Developers',
    ],
    'f.manage_videos.tiktok_client_secret' => [
        'title' => 'TikTok Client secret',
        'short' => 'بيتحفظ مشفّر',
    ],
    'f.manage_videos.tiktok_limit' => [
        'title' => 'عدد فيديوهات تيك توك',
        'short' => 'عدد فيديوهات تيك توك',
    ],
    'f.manage_videos.tiktok_refresh_token' => [
        'title' => 'Refresh token',
        'short' => 'بيتعمل لوحده من "اربط تيك توك"',
    ],
    'f.manage_videos.youtube_limit' => [
        'title' => 'عدد فيديوهات يوتيوب',
        'short' => 'عدد فيديوهات يوتيوب',
    ],
    'f.setup_wizard.brands' => [
        'title' => 'الماركات',
        'short' => 'ماركات بتبيعها',
        'staff' => 'اسم ← Enter.',
    ],
    'f.setup_wizard.file' => [
        'title' => 'النسخة',
        'short' => 'شكل جاهز تبدأ منه',
    ],
    'f.setup_wizard.font' => [
        'title' => 'الخط',
        'short' => 'الخط',
    ],
    'f.setup_wizard.home' => [
        'title' => 'رئيسية جديدة',
        'short' => 'يعمل رئيسية من النسخة المختارة',
        'staff' => 'القديمة بتفضل في النسخ.',
    ],
    'f.setup_wizard.links' => [
        'title' => 'السوشيال',
        'short' => 'السوشيال',
    ],
    'f.setup_wizard.logo_light' => [
        'title' => 'اللوجو',
        'short' => 'اللوجو',
    ],
    'f.setup_wizard.map_url' => [
        'title' => 'لينك الخريطة',
        'short' => 'جوجل ماب ← مشاركة',
    ],
    'f.setup_wizard.new_categories' => [
        'title' => 'أقسام جديدة',
        'short' => 'أقسام جديدة',
    ],
    'f.setup_wizard.parent_id' => [
        'title' => 'جوه قسم',
        'short' => 'القسم اللي فوقه',
    ],
    'f.setup_wizard.phones' => [
        'title' => 'التليفونات',
        'short' => 'التليفونات',
    ],
    'f.setup_wizard.platform' => [
        'title' => 'المنصة',
        'short' => 'المنصة',
    ],
    'f.setup_wizard.primary_color' => [
        'title' => 'اللون الأساسي',
        'short' => 'اللون الأساسي',
    ],
    'f.setup_wizard.rebuild_menus' => [
        'title' => 'القوايم من جديد',
        'short' => 'حتى لو فيها روابط بتاعتك',
        'staff' => '⚠ بيمسح اللي عملته في القوايم.',
    ],
    'f.setup_wizard.secondary_color' => [
        'title' => 'اللون التاني',
        'short' => 'اللون التاني',
    ],
    'f.setup_wizard.whatsapp_numbers' => [
        'title' => 'واتساب',
        'short' => 'واتساب',
    ],
    'f.text.default' => [
        'title' => 'النص الافتراضي',
        'short' => 'الكلام اللي في الكود',
        'staff' => 'لو كتبت نص تحت هو اللي بيظهر.',
    ],
    'f.text.effective' => [
        'title' => 'النص الظاهر',
        'short' => 'اللي الزائر بيشوفه دلوقتي',
    ],
    'f.text.group' => [
        'title' => 'المجموعة',
        'short' => 'الجزء من الموقع',
    ],
    'f.text.in_code' => [
        'title' => 'مستخدم',
        'short' => 'لسه مستخدم في الكود',
        'staff' => '✗ = اتشال من الموقع (ممكن تمسحه).',
    ],
    'f.user.app_authentication_secret' => [
        'title' => '2FA',
        'short' => 'التحقق بخطوتين مفعّل',
    ],
    'f.user.last_login_at' => [
        'title' => 'آخر دخول',
        'short' => 'آخر دخول',
    ],
    'f.user.roles_name' => [
        'title' => 'الدور',
        'short' => 'مدير · مدخل بيانات · …',
        'staff' => 'الصلاحيات من إدارة الوصول.',
    ],
    'f.user.username' => [
        'title' => 'اسم المستخدم',
        'short' => 'بيدخل بيه اللوحة (إنجليزي)',
        'staff' => 'من غير مسافات.',
    ],
];
