<?php

namespace Modules\System\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * 👍👎 الشروحات (CLOSE-4): GET /help/f?k=attr.pcd&a=customer&t=view|up|down ← 204
 * الفتح بيتعد مرة لكل زائر/يوم · التقييم واحد لكل زائر/يوم (آخر واحد يكسب) · من غير IP.
 */
class HelpFeedbackController
{
    public function store(Request $request): Response
    {
        rescue(function () use ($request) {
            $key = (string) $request->query('k');
            $kind = (string) $request->query('t');
            $aud = $request->query('a') === 'staff' ? 'staff' : 'customer';
            if (! preg_match('/^[a-z0-9_.\-]{2,120}$/i', $key) || ! in_array($kind, ['view', 'up', 'down'], true)) {
                return;
            }
            $visitor = substr(sha1(($request->user()?->id ?? $request->ip()) . '|' . date('Y-m-d') . '|' . config('app.key')), 0, 16);
            $today = DB::table('help_feedback')->where('key', $key)->where('visitor', $visitor)->where('created_at', '>=', now()->startOfDay());
            if ($kind === 'view') {
                if ((clone $today)->where('kind', 'view')->exists()) {
                    return;
                }
            } else {
                (clone $today)->whereIn('kind', ['up', 'down'])->delete();
            }
            DB::table('help_feedback')->insert(['key' => $key, 'audience' => $aud, 'kind' => $kind, 'user_id' => $request->user()?->id,
                'visitor' => $visitor, 'created_at' => now()]);
        }, report: false);

        return response()->noContent();
    }
}
