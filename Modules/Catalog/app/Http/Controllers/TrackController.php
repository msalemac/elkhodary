<?php

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * 📈 ضغطات واتساب من الموقع (CLOSE-2 — 01 §15): GET /t/wa?p=item&i=12&u=/path
 * من غير IP ولا بيانات شخصية — بصمة يومية مجهولة بس (زي fitment_searches). الرد 204 دايمًا.
 */
class TrackController
{
    public const PAGES = ['item', 'category', 'home', 'fitment', 'contact', 'other'];

    public function wa(Request $request): Response
    {
        rescue(function () use ($request) {
            $page = in_array($request->query('p'), self::PAGES, true) ? $request->query('p') : 'other';
            $item = $request->integer('i') ?: null;
            if ($item && ! DB::table('items')->where('id', $item)->exists()) {
                $item = null;
            }
            DB::table('wa_clicks')->insert([
                'page' => $page, 'path' => mb_substr((string) $request->query('u'), 0, 200) ?: null, 'item_id' => $item,
                'visitor' => substr(sha1($request->ip() . '|' . date('Y-m-d') . '|' . config('app.key')), 0, 16), 'created_at' => now(),
            ]);
        }, report: false);

        return response()->noContent();
    }
}
