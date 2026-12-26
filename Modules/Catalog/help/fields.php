<?php

/**
 * D-4: شروحات ⓘ للخانات والأعمدة (f.{الشاشة}.{الخانة} · f.{الخانة}) — اتولّدت مرة واحدة وبتتعدّل من مركز الشروحات.
 * ar.php في نفس الفولدر بيكسب لو فيه نفس المفتاح. HelpAuto بيختار الشرح لكل خانة لوحده.
 */
return [
    'f.insp_checks' => [
        'title' => 'بنود الفحص',
        'short' => 'كل بند: سليم ولا فيه ملاحظة',
        'staff' => 'البنود نفسها من الكتالوج ← إعدادات الفحص. بتظهر للعميل في "تقرير الفحص" على صفحة الصنف.',
    ],
    'f.insp_dot_photo' => [
        'title' => 'صورة كود DOT',
        'short' => 'صورة واضحة للأرقام اللي بعد DOT على جنب الكاوتش',
        'staff' => 'اختياري — بتأكد للعميل سنة الصنع. لو "كود DOT إجباري" في إعدادات الفحص لازم تتكتب.',
    ],
    'f.insp_notes' => [
        'title' => 'ملاحظات الفحص',
        'short' => 'بتظهر للعميل في تقرير الفحص',
        'staff' => 'اكتب الحقيقة ببساطة (خدش خفيف في فردة، اتلحمت مرة…) — الصراحة بتبني ثقة.',
    ],
    'f.insp_overall_grade' => [
        'title' => 'التقييم العام',
        'short' => 'تقييم الطقم كله (ممتاز · جيد جدًا · …)',
        'staff' => 'التقييمات نفسها من إعدادات الفحص. بيظهر كشارة على كارت الصنف.',
    ],
    'f.insp_repairs' => [
        'title' => 'إصلاحات / ملاحظات سريعة',
        'short' => 'علّم اللي اتعمل في الطقم',
        'staff' => 'استعدال · لحام · دهان … — بتظهر في تقرير الفحص.',
    ],
    'f.insp_wheels' => [
        'title' => 'المداس لكل فردة',
        'short' => 'عمق المداس بالمللي لكل فردة',
        'staff' => 'سطر لكل فردة. النسبة بتتحسب لوحدها من عمق الكاوتش الجديد (إعدادات الفحص).',
    ],
    'f.tread_mm' => [
        'title' => 'العمق',
        'short' => 'عمق المداس بالمللي',
        'staff' => 'قيسه بالمقياس في أقل نقطة. الجديد غالبًا 8 مم.',
    ],
    'f.tread_pct' => [
        'title' => 'النسبة',
        'short' => 'نسبة الباقي من المداس',
        'staff' => 'بتتحسب لوحدها من العمق ÷ عمق الجديد.',
    ],
    'f.attributes_relation_manager.is_required' => [
        'title' => 'إجبارية',
        'short' => 'لازم تتكتب قبل ما الصنف يتنشر',
        'staff' => '✓ = الصنف مش هيتنشر من غيرها.',
    ],
    'f.attributes_relation_manager.is_variant_axis' => [
        'title' => 'بتعمل نسخ',
        'short' => 'كل قيمة = نسخة لوحدها (مقاس/لون)',
        'staff' => 'مثلًا القطر في الكاوتش: كل مقاس نسخة ليها سعر ومخزون.',
    ],
    'f.catalog_attribute.categories_count' => [
        'title' => 'أقسام',
        'short' => 'كام قسم بيستخدم الخاصية دي',
    ],
    'f.catalog_attribute.decimals' => [
        'title' => 'عدد الكسور',
        'short' => 'كام رقم بعد العلامة العشرية',
        'staff' => '0 = رقم صحيح (16) · 1 = 114.3.',
    ],
    'f.catalog_attribute.help_text' => [
        'title' => 'شرح للموظف',
        'short' => 'سطر يظهر تحت الخانة وهو بيضيف الصنف',
        'staff' => 'مثلًا: "مكتوب على ضهر الجنط".',
    ],
    'f.catalog_attribute.options' => [
        'title' => 'الاختيارات',
        'short' => 'القيم اللي ينفع تتختار',
        'staff' => 'سطر لكل قيمة — اسحب عشان ترتّب. القيمة المستخدمة في أصناف ما ينفعش تتمسح.',
    ],
    'f.catalog_attribute.options_count' => [
        'title' => 'اختيارات',
        'short' => 'عدد القيم',
    ],
    'f.catalog_attribute.show_in_card' => [
        'title' => 'على كارت الصنف',
        'short' => 'بتظهر على الكارت في القايمة',
        'staff' => 'استخدمها للأهم بس (المقاس، القطر) — الكارت صغير.',
    ],
    'f.catalog_attribute.show_in_filter' => [
        'title' => 'فلتر في الموقع',
        'short' => 'العميل يقدر يفلتر بيها في صفحة القسم',
        'staff' => 'الفلتر بيظهر بس لو فيه أكتر من قيمة في الأصناف.',
    ],
    'f.catalog_attribute.show_in_specs' => [
        'title' => 'في جدول المواصفات',
        'short' => 'بتظهر في جدول المواصفات في صفحة الصنف',
    ],
    'f.category.catalog_attributes_count' => [
        'title' => 'خصائص خاصة',
        'short' => 'خصائص متعرّفة للقسم ده بالذات',
        'staff' => 'غير الخصائص اللي جاية من القسم اللي فوقه.',
    ],
    'f.category.children_count' => [
        'title' => 'أقسام فرعية',
        'short' => 'كام قسم تحته',
    ],
    'f.category.conditions_name' => [
        'title' => 'الحالات',
        'short' => 'الحالات المسموحة في القسم (جديد · استيراد · أستوكات…)',
    ],
    'f.category.seo_text' => [
        'title' => 'نص تحت المنتجات',
        'short' => 'كلام لجوجل يظهر تحت قايمة الأصناف',
        'staff' => '150–300 كلمة عن القسم — بيظهر في أول صفحة بس ومن غير فلاتر.',
    ],
    'f.condition.inspection_enabled' => [
        'title' => 'فحص',
        'short' => 'الأصناف بالحالة دي ليها تقرير فحص',
        'staff' => 'المستعمل والاستيراد غالبًا آه.',
    ],
    'f.condition.is_unique_set' => [
        'title' => 'طقم فريد',
        'short' => 'كل صنف قطعة واحدة (مش مخزون بالكمية)',
        'staff' => 'الاستيراد/الأستوكات: كل طقم ليه صوره وتقريره.',
    ],
    'f.brand.country' => [
        'title' => 'البلد',
        'short' => 'بلد الماركة',
        'staff' => 'بيظهر في صفحة الماركة والصنف.',
    ],
    'f.brand.logo' => [
        'title' => 'اللوجو',
        'short' => 'لوجو الماركة (PNG شفاف)',
        'staff' => 'بيظهر في صفحة الماركة والأصناف.',
    ],
    'f.car.chassis_code' => [
        'title' => 'كود الشاسيه',
        'short' => 'كود الجيل (AD · E210 …)',
        'staff' => 'بيفرّق بين أجيال نفس الموديل.',
    ],
    'f.car.flush_wheel' => [
        'title' => 'جنط "فلاش" مرجعي',
        'short' => 'أكبر جنط بيطلع على مستوى الرفرف',
        'staff' => 'مرجع للمستشار — 18x8J ET40 مثلًا.',
    ],
    'f.car.has_tpms' => [
        'title' => 'حساسات ضغط (TPMS)',
        'short' => 'العربية فيها حساسات هوا جوه الجنط',
        'staff' => 'بيظهر للعميل ويفكّرنا ننقلها مع الجنط الجديد.',
    ],
    'f.car.max_wheel' => [
        'title' => 'أقصى جنط مرجعي',
        'short' => 'أكبر جنط ممكن (بتعديل بسيط)',
        'staff' => 'المستشار بيعلّم اللي أكبر منه "يُفضّل معاينة".',
    ],
    'f.car.model_ar' => [
        'title' => 'الموديل بالعربي',
        'short' => 'زي ما الناس بتقوله',
        'staff' => 'إلنترا · كورولا — بيتدوّر بيه.',
    ],
    'f.car.name_ar' => [
        'title' => 'بالعربي',
        'short' => 'الاسم بالعربي',
        'staff' => 'بيظهر للعميل وبيتدوّر بيه.',
    ],
    'f.car.nut_thread' => [
        'title' => 'السن',
        'short' => 'سن الصواميل/المسامير',
        'staff' => 'M12x1.5 — التعديل هنا بيقفل العربية من الاستيراد.',
    ],
    'f.car.offset_max' => [
        'title' => 'أعلى أوفست',
        'short' => 'أكبر ET بيركب',
        'staff' => 'مع "أقل أوفست" بيحدد المدى المسموح.',
    ],
    'f.car.overwrite' => [
        'title' => 'اكتب فوق الموجود',
        'short' => 'يستبدل الخانات المكتوبة كمان',
        'staff' => 'مقفول = بيكمّل الفاضي بس (أأمن).',
    ],
    'f.car.rim_sizes' => [
        'title' => 'أقطار الجنط المسموحة',
        'short' => 'الأقطار اللي بتركب (16 · 17 · 18)',
        'staff' => 'فاضي = من الأصلي −1 لحد +2.',
    ],
    'f.car_make.cars_count' => [
        'title' => 'عربيات',
        'short' => 'عدد الموديلات المتسجّلة',
    ],
    'f.car_make.is_popular' => [
        'title' => 'مشهورة في مصر',
        'short' => 'بتظهر فوق في قايمة الماركات',
        'staff' => 'للماركات اللي عليها طلب كتير.',
    ],
    'f.car_make.name_ar' => [
        'title' => 'بالعربي',
        'short' => 'اسم الماركة بالعربي',
        'staff' => 'تويوتا · هيونداي.',
    ],
    'f.car_suggestion.offset_max' => [
        'title' => 'ET لحد',
        'short' => 'أعلى أوفست مقترح',
        'staff' => 'من اقتراح عميل/زيارة — راجعه قبل ما تعتمده.',
    ],
    'f.customer.inquiries_count' => [
        'title' => 'استفسارات',
        'short' => 'كام مرة استفسر',
    ],
    'f.customer.last_contact_at' => [
        'title' => 'آخر تواصل',
        'short' => 'آخر استفسار/حجز/طلب',
        'staff' => 'للمتابعة: العميل اللي بقاله كتير ما اتكلمش.',
    ],
    'f.customer.notify_requests_count' => [
        'title' => 'بلّغني',
        'short' => 'طلبات "بلّغني لما يجي"',
    ],
    'f.inquiry.channel' => [
        'title' => 'القناة',
        'short' => 'جه منين (واتساب · مكالمة · الموقع…)',
        'staff' => 'للتقارير: أنهي قناة بتجيب شغل.',
    ],
    'f.inquiry.item_id' => [
        'title' => 'الطقم',
        'short' => 'الصنف اللي بيسأل عليه (اختياري)',
        'staff' => 'لو اختاره، البيعة من الاستفسار بتتملي لوحدها.',
    ],
    'f.inquiry.lost_reason' => [
        'title' => 'ضاع ليه؟',
        'short' => 'سبب إن العميل ما اشتراش',
        'staff' => 'السعر · مش متاح · اشترى من برّه… — بيظهر في تقرير الاستفسارات.',
    ],
    'f.inquiry.subject' => [
        'title' => 'بخصوص',
        'short' => 'الموضوع باختصار',
        'staff' => 'جنط 17 لإلنترا · ترصيص…',
    ],
    'f.notify_request.matchedItem_code' => [
        'title' => 'الصنف المطابق',
        'short' => 'صنف جه بالمواصفات المطلوبة',
        'staff' => 'كلّم العميل!',
    ],
    'f.notify_request.wanted' => [
        'title' => 'عايز',
        'short' => 'المواصفات اللي العميل مستنيها',
    ],
    'f.fitment_watch.missing' => [
        'title' => 'الناقص',
        'short' => 'بيانات ناقصة للعربيات دي',
        'staff' => 'كمّلها من العربيات عشان المستشار يبقى أدق.',
    ],
    'f.fitment_advisor.car' => [
        'title' => 'الفئة',
        'short' => 'فئة العربية',
        'staff' => 'لو مش متأكد سيبها — النتايج بتراعي كل الفئات.',
    ],
    'f.fitment_advisor.rim' => [
        'title' => 'قطر الجنط',
        'short' => 'القطر اللي عايز تشوف عليه',
    ],
    'f.fitment_advisor.size' => [
        'title' => 'مقاس الكاوتش',
        'short' => '205/55 R16',
    ],
    'f.item.brand_name' => [
        'title' => 'الماركة',
        'short' => 'ماركة الصنف',
    ],
    'f.item.category_name' => [
        'title' => 'القسم',
        'short' => 'القسم الأساسي',
    ],
    'f.item.condition_id' => [
        'title' => 'الحالة',
        'short' => 'جديد · استيراد · أستوكات · مستعمل',
        'staff' => 'بتحدد الخانات (فحص، طقم فريد…) وبتظهر كشارة.',
    ],
    'f.item.condition_name' => [
        'title' => 'الحالة',
        'short' => 'حالة الصنف',
    ],
    'f.item.factor' => [
        'title' => '= كام قطعة',
        'short' => 'الوحدة دي فيها كام قطعة أساسية',
        'staff' => 'طقم = 4 فردة · علبة = 20 صامولة.',
    ],
    'f.item.field' => [
        'title' => 'الغلط في',
        'short' => 'أنهي خانة محتاجة تتصلّح',
        'staff' => 'بيرجع الصنف لمدخّل البيانات بملاحظة.',
    ],
    'f.item.is_training' => [
        'title' => 'تدريب',
        'short' => 'صنف اتعمل في وضع التدريب',
        'staff' => 'ما بيظهرش في الموقع ولا التقارير.',
    ],
    'f.item.purchasable' => [
        'title' => 'شراء',
        'short' => 'الوحدة دي بتتشرى بيها',
        'staff' => 'بتظهر في فاتورة الشراء.',
    ],
    'f.item.sellable' => [
        'title' => 'بيع',
        'short' => 'الوحدة دي بتتباع بيها',
        'staff' => 'بتظهر في فاتورة البيع.',
    ],
    'f.item.set_size' => [
        'title' => 'عدد القطع في الطقم',
        'short' => 'كام فردة في الطقم (4 غالبًا)',
        'staff' => 'بيستخدم في الفحص والمداس لكل فردة.',
    ],
    'f.item.units' => [
        'title' => 'الوحدات',
        'short' => 'فردة · طقم · علبة…',
        'staff' => 'لكل وحدة: كام قطعة وسعرها وبتتباع/بتتشرى بيها.',
    ],
    'f.item.variants_sum_stock_qty' => [
        'title' => 'الكمية',
        'short' => 'مجموع المخزون في كل النسخ',
    ],
    'f.item.video' => [
        'title' => 'فيديو MP4',
        'short' => 'فيديو قصير للصنف',
        'staff' => 'لحد الحجم اللي في إعدادات الصور. أو حط رابط يوتيوب/تيك توك.',
    ],
    'f.item.warranty' => [
        'title' => 'الضمان',
        'short' => 'مدة/نوع الضمان',
        'staff' => 'بيظهر للعميل في صفحة الصنف.',
    ],
    'f.variants_relation_manager.axes_' => [
        'title' => 'قيم النسخة',
        'short' => 'المقاس/اللون اللي بيميّز النسخة دي',
    ],
    'f.variants_relation_manager.is_default' => [
        'title' => 'أساسية',
        'short' => 'النسخة اللي بتظهر الأول',
    ],
    'f.variants_relation_manager.storageLocation_code' => [
        'title' => 'المكان',
        'short' => 'مكانها في المخزن',
        'staff' => 'من أماكن التخزين — بيسهّل تلاقيها.',
    ],
    'f.variants_relation_manager.supplier_code' => [
        'title' => 'كود التاجر 🔒',
        'short' => 'كود الصنف عند التاجر',
        'staff' => 'بصلاحية "التاجر" بس.',
    ],
    'f.variants_relation_manager.supplier_name' => [
        'title' => 'التاجر 🔒',
        'short' => 'اتشرت من مين',
        'staff' => 'بصلاحية "التاجر" بس.',
    ],
    'f.supplier.payment_terms' => [
        'title' => 'شروط الدفع',
        'short' => 'كاش · آجل 30 يوم…',
    ],
    'f.supplier.variants_count' => [
        'title' => 'أصناف',
        'short' => 'كام صنف من التاجر ده',
    ],
    'f.offer.applies_to' => [
        'title' => 'على',
        'short' => 'العرض على إيه (أصناف · أقسام · ماركات)',
    ],
    'f.offer.badge_color' => [
        'title' => 'لون الشارة',
        'short' => 'لون شارة العرض على الكارت',
    ],
    'f.offer.brand_ids' => [
        'title' => 'الماركات',
        'short' => 'كل أصناف الماركات دي',
    ],
    'f.offer.category_ids' => [
        'title' => 'الأقسام',
        'short' => 'كل أصناف الأقسام دي (وتحتها)',
    ],
    'f.offer.item_ids' => [
        'title' => 'الأصناف',
        'short' => 'أصناف بعينها',
    ],
    'f.search_synonym.term' => [
        'title' => 'الكلمة',
        'short' => 'الكلمة الأساسية',
        'staff' => 'لما حد يدوّر بأي كلمة من "بنفس المعنى" بيلاقي نتايجها.',
    ],
    'f.search_synonym.words' => [
        'title' => 'بنفس المعنى',
        'short' => 'كلمات بيكتبها الناس بنفس المعنى',
        'staff' => 'كاوتش · كاوتشات · إطار · فردة.',
    ],
    'f.manage_fitment.allow_adapters' => [
        'title' => 'جنوط بفلانشة تغيير أبعاد',
        'short' => 'نعرض جنوط PCD مختلف تركب بفلانشة',
        'staff' => 'بتظهر "يركب بإضافة" ومكتوب الفلانشة.',
    ],
    'f.manage_fitment.allow_spacers' => [
        'title' => 'جنوط بفلانشة طرد',
        'short' => 'نعرض جنوط أوفستها عالي تركب بطرد',
    ],
    'f.manage_fitment.index_model_pages' => [
        'title' => 'صفحات الموديلات لجوجل',
        'short' => 'صفحة كل عربية تتأرشف',
        'staff' => 'بتجيب زوار من جوجل ("جنوط إلنترا 2018").',
    ],
    'f.manage_fitment.inspect_spacer_mm' => [
        'title' => 'حد الفلانشة',
        'short' => 'أتخن من كده ← "يُفضّل معاينة"',
        'staff' => 'بالمللي.',
    ],
    'f.manage_fitment.inspect_upsize' => [
        'title' => 'حد التكبير',
        'short' => 'تكبير أكتر من كده (بوصة) ← "يُفضّل معاينة"',
    ],
    'f.manage_fitment.offset_margin' => [
        'title' => 'سماحية الأوفست',
        'short' => 'كام مم برّه مدى العربية مسموح',
        'staff' => 'أكبر = نتايج أكتر بس محتاجة مراجعة.',
    ],
    'f.manage_fitment.show_credit' => [
        'title' => 'مصدر البيانات',
        'short' => 'سطر صغير بمصدر بيانات العربيات',
    ],
    'f.manage_fitment.show_stock' => [
        'title' => 'متاح عندنا / بلّغني',
        'short' => 'جنب كل مقاس في الأدوات',
    ],
    'f.manage_fitment.tabs' => [
        'title' => 'تابات البوكس',
        'short' => 'بالعربية · بمقاس الكاوتش · بمقاس الجنط',
    ],
    'f.manage_fitment.tolerance_max' => [
        'title' => 'فرق "مقبول"',
        'short' => 'أقصى فرق قطر مقبول (٪)',
        'staff' => 'أكتر منه ما بيظهرش في البدائل.',
    ],
    'f.manage_fitment.tools_enabled' => [
        'title' => 'الأدوات شغالة',
        'short' => 'اقرا كاوتشك · الحاسبة · قارن',
        'staff' => 'مقفول = صفحاتها 404.',
    ],
    'f.manage_fitment.tools_icon' => [
        'title' => 'حجم أيقونات الأدوات',
        'short' => 'حجم أيقونات الأدوات',
    ],
    'f.manage_fitment.tools_new_tab' => [
        'title' => 'تاب جديد',
        'short' => 'الأداة تفتح في تاب جديد من برّه صفحات الأدوات',
    ],
    'f.manage_fitment.tools_places' => [
        'title' => 'أماكن شريط الأدوات',
        'short' => 'فين الشريط يظهر كمان',
        'staff' => 'الأقسام · الصنف · البحث · الخدمات.',
    ],
    'f.manage_fitment.widget_exclude' => [
        'title' => 'صفحات ممنوع',
        'short' => 'الصندوق ما يظهرش فيها',
        'staff' => 'زي /contact — و/services/* لكل اللي تحتها.',
    ],
    'f.manage_fitment.widget_icon' => [
        'title' => 'حجم أيقونات الصندوق',
        'short' => 'حجم أيقونات الصندوق',
    ],
    'f.manage_fitment.widget_include' => [
        'title' => 'صفحات زيادة',
        'short' => 'الصندوق يظهر فوقها كمان',
    ],
    'f.manage_fitment.widget_new_tab' => [
        'title' => 'النتيجة في تاب جديد',
        'short' => 'النتيجة في تاب جديد',
    ],
    'f.manage_fitment.width_range' => [
        'title' => 'مدى عرض البدائل',
        'short' => 'عرض الكاوتش ± كام مم',
        'staff' => '20 = من 185 لـ 225 لو مقاسك 205.',
    ],
    'f.manage_inspection.check_labels' => [
        'title' => 'بنود الفحص',
        'short' => 'البنود اللي بتتفحص في الجنوط والإكسسوارات',
        'staff' => 'اكتب البند ← Enter.',
    ],
    'f.manage_inspection.dot_required' => [
        'title' => 'DOT إجباري',
        'short' => 'الصنف ما يتنشرش من غير كود DOT',
        'staff' => 'للكاوتش.',
    ],
    'f.manage_inspection.grades' => [
        'title' => 'التقييمات',
        'short' => 'ممتاز · جيد جدًا · جيد …',
        'staff' => 'بالترتيب.',
    ],
    'f.manage_inspection.new_tread_mm' => [
        'title' => 'عمق الجديد',
        'short' => 'عمق مداس الكاوتش الجديد (مم)',
        'staff' => 'بيتحسب منه النسبة — 8 غالبًا.',
    ],
    'f.manage_inspection.tread_category_ids' => [
        'title' => 'أقسام المداس',
        'short' => 'الأقسام اللي فيها DOT والمداس',
        'staff' => 'الكاوتش غالبًا.',
    ],
    'f.manage_inspection.tread_warn_pct' => [
        'title' => 'تحذير المداس',
        'short' => 'تنبيه لو أقل من النسبة دي',
    ],
    'f.manage_media.max_image_mb' => [
        'title' => 'حجم الصورة',
        'short' => 'أقصى حجم للصورة الواحدة',
        'staff' => 'الأكبر بيترفض.',
    ],
    'f.manage_media.max_images' => [
        'title' => 'عدد الصور',
        'short' => 'أقصى عدد صور للصنف',
    ],
    'f.manage_media.max_video_mb' => [
        'title' => 'حجم الفيديو',
        'short' => 'أقصى حجم للفيديو',
    ],
    'f.manage_media.watermark_image' => [
        'title' => 'صورة العلامة',
        'short' => 'PNG شفاف (اللوجو)',
        'staff' => 'بتتحط على صور الأصناف لوحدها.',
    ],
    'f.manage_media.watermark_opacity' => [
        'title' => 'وضوح العلامة',
        'short' => '0–100',
        'staff' => '30–50 كفاية.',
    ],
    'f.manage_media.watermark_position' => [
        'title' => 'مكان العلامة',
        'short' => 'مكان العلامة',
    ],
    'f.manage_media.watermark_size' => [
        'title' => 'حجم العلامة',
        'short' => '٪ من عرض الصورة',
    ],
];
