<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** الأيقونات القديمة (Heroicons) ← أسماء Phosphor (المكتبة الجديدة) */
return new class extends Migration
{
    public function up(): void
    {
        $map = [
            'heroicon-o-home' => 'house', 'heroicon-o-information-circle' => 'info',
            'heroicon-o-shield-check' => 'shield-check', 'heroicon-o-lock-closed' => 'lock',
            'heroicon-o-document-text' => 'file-text', 'heroicon-o-question-mark-circle' => 'question',
            'heroicon-o-phone' => 'phone', 'heroicon-o-chat-bubble-left-right' => 'chat-circle-dots',
            'heroicon-o-map-pin' => 'map-pin', 'heroicon-o-clock' => 'clock', 'heroicon-o-truck' => 'truck',
            'heroicon-o-credit-card' => 'credit-card', 'heroicon-o-arrow-path' => 'arrows-clockwise',
            'heroicon-o-wrench-screwdriver' => 'wrench', 'heroicon-o-cog-6-tooth' => 'gear-six',
            'heroicon-o-tag' => 'tag', 'heroicon-o-sparkles' => 'sparkle', 'heroicon-o-star' => 'star',
            'heroicon-o-user-group' => 'users-three', 'heroicon-o-photo' => 'images',
            'heroicon-o-play-circle' => 'play-circle', 'heroicon-o-newspaper' => 'newspaper',
            'heroicon-o-briefcase' => 'briefcase', 'heroicon-o-link' => 'link',
        ];
        foreach ($map as $old => $new) {
            DB::table('menu_items')->where('icon', $old)->update(['icon' => $new]);
        }
    }

    public function down(): void
    {
        // مفيش رجوع — الأسماء الجديدة شغالة
    }
};
