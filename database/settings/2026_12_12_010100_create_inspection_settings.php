<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // قسم الكاوتش (key = tires) لو موجود ← DOT والمداس
        $tires = rescue(fn () => \Illuminate\Support\Facades\DB::table('categories')->where('key', 'tires')->value('id'), null, false);

        $this->migrator->add('inspection.enabled', true);
        $this->migrator->add('inspection.tread_category_ids', $tires ? [(int) $tires] : []);
        $this->migrator->add('inspection.new_tread_mm', 8.0);
        $this->migrator->add('inspection.tread_warn_pct', 40);
        $this->migrator->add('inspection.dot_required', false);
        $this->migrator->add('inspection.grades', ['ممتاز', 'جيد جدًا', 'جيد', 'مقبول']);
        $this->migrator->add('inspection.repairs', ['رقعة من جوه', 'لحام', 'استعدال', 'لحام أرجون', 'دهان (فرن)', 'تشقق خفيف']);
        $this->migrator->add('inspection.check_labels', ['الاستدارة', 'اللحام', 'الوش والدهان']);
    }
};
