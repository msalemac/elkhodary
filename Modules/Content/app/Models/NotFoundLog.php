<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** SEO-1: رابط اتطلب ومالوش صفحة (404) */
class NotFoundLog extends Model
{
    protected $fillable = ['path', 'hits', 'referer', 'first_seen_at', 'last_seen_at', 'status'];

    protected function casts(): array
    {
        return ['first_seen_at' => 'datetime', 'last_seen_at' => 'datetime', 'hits' => 'integer'];
    }

    /** مسح السيرفرات المتطفلة (مش روابط حقيقية لعملاء) */
    public const SKIP = '~(\.(php\d?|env|git|asp|aspx|jsp|cgi|sql|bak|zip|tar|gz|ini|log|xml\.gz)$)|(^/(wp-|wordpress|xmlrpc|phpmyadmin|cgi-bin|\.well-known/(?!security))|/\.)~i';

    public static function record(string $path, ?string $referer): void
    {
        $path = mb_substr('/' . ltrim($path, '/'), 0, 300);
        if (preg_match(self::SKIP, $path)) {
            return;
        }
        rescue(function () use ($path, $referer) {
            $ref = $referer && ! str_starts_with($referer, url('/')) ? mb_substr($referer, 0, 300) : null;   // اللينك جاي منين (لو من برّه)
            DB::table('not_found_logs')->upsert(
                [['path' => $path, 'hits' => 1, 'referer' => $ref, 'first_seen_at' => now(), 'last_seen_at' => now(), 'status' => 'new', 'created_at' => now(), 'updated_at' => now()]],
                ['path'],
                ['hits' => DB::raw('hits + 1'), 'last_seen_at' => now(), 'updated_at' => now(), 'referer' => DB::raw('COALESCE(VALUES(referer), referer)')],
            );
        }, report: false);
    }
}
