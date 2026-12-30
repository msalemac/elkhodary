<?php

namespace Modules\System\Filament\Concerns;

/**
 * أي صفحة إعدادات بتستخدم الـ trait ده:
 * كل حفظ بيتسجّل في سجل العمليات (activity_log) باسم "settings"
 * ومعاه التغييرات بالتفصيل: كل إعداد اتغيّر — القيمة القديمة والجديدة.
 * لو مفيش أي تغيير فعلي، مفيش تسجيل.
 */
trait LogsSettingsChanges
{
    /** قيم الإعدادات قبل الحفظ (بتتملي في beforeSave) */
    protected array $settingsBeforeSave = [];

    protected function beforeSave(): void
    {
        $this->settingsBeforeSave = app(static::$settings)->toArray();
    }

    protected function afterSave(): void
    {
        $settings = app(static::$settings);
        $after = $settings->toArray();

        $changes = [];
        foreach ($after as $key => $new) {
            $old = $this->settingsBeforeSave[$key] ?? null;
            if ($old !== $new) {
                // FIX-137: الباسوردات والمفاتيح السرية ما تتسجلش في السجل — بس إنها اتغيرت
                $changes[$key] = preg_match('/password|secret|token|_key$/i', $key) ? ['old' => '•••', 'new' => '••• (اتغيّر)'] : ['old' => $old, 'new' => $new];
            }
        }

        if ($changes === []) {
            return;
        }

        activity('settings')
            ->causedBy(auth()->user())
            ->withProperties([
                'group' => $settings::group(),
                'changes' => $changes,
            ])
            ->log('تعديل ' . $this->getTitle());
    }
}
