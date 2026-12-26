<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** F-83: صفحة خاصة بباسورد (لكل صفحة لوحدها) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->boolean('is_protected')->default(false)->after('is_published');
            $table->string('password_hash')->nullable()->after('is_protected');
            $table->timestamp('password_changed_at')->nullable()->after('password_hash');   // تغيير الباسورد ← كل الأجهزة المفتوحة تتقفل
            $table->unsignedSmallInteger('unlock_hours')->default(24)->after('password_changed_at');
        });
    }

    public function down(): void
    {
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn(['is_protected', 'password_hash', 'password_changed_at', 'unlock_hours']));
    }
};
