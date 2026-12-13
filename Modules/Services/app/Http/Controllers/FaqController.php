<?php

namespace Modules\Services\Http\Controllers;

use Modules\Services\Models\FaqCategory;

/** ❓ /faq (S-4) — الأقسام وأسئلتها المنشورة + بحث في الصفحة + FAQPage */
class FaqController
{
    public function index()
    {
        $cats = FaqCategory::query()->orderBy('sort_order')
            ->with(['faqs' => fn ($q) => $q->where('is_published', true)])->get()
            ->filter(fn ($c) => $c->faqs->isNotEmpty())->values();
        $loose = \Modules\Services\Models\Faq::query()->published()->whereNull('faq_category_id')->get();
        abort_if($cats->isEmpty() && $loose->isEmpty(), 404);

        return view('site.faq.index', ['cats' => $cats, 'loose' => $loose]);
    }
}
