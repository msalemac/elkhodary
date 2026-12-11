<?php

namespace Modules\System\Models\Concerns;

/**
 * أي موديل بيستخدم الـ trait ده: الإضافة والتعديل والحذف بيتسجّلوا في سجل العمليات.
 *   protected static string $logName = 'pages';         // نوع السجل
 *   protected static string $logLabel = 'صفحة';          // الاسم في الوصف
 *   protected static array $logHidden = ['content'];     // خانات كبيرة: بتتسجّل "اتغيّر" بس
 */
trait LogsChanges
{
    public static function bootLogsChanges(): void
    {
        static::created(fn ($model) => $model->logActivity('إضافة'));
        static::updated(fn ($model) => $model->logActivity('تعديل'));
        static::deleted(fn ($model) => $model->logActivity('حذف'));
    }

    protected function logActivity(string $action): void
    {
        // البيانات التجريبية (demo:seed / demo:clear) بتتسجّل سطر واحد بس، مش سطر لكل سجل
        if (\Modules\System\Support\Demo::$running) {
            return;
        }

        $ignore = ['updated_at', 'created_at', 'hits', 'last_hit_at'];
        $hidden = static::$logHidden ?? [];
        $changes = [];

        $keys = $action === 'تعديل' ? array_keys($this->getChanges()) : array_keys($this->getAttributes());
        foreach (array_diff($keys, $ignore, ['id']) as $key) {
            $old = $action === 'إضافة' ? null : $this->getOriginal($key);
            $new = $action === 'حذف' ? null : $this->getAttribute($key);
            if (in_array($key, $hidden, true)) {
                [$old, $new] = [$old === null ? null : '…', $new === null ? null : 'اتغيّر'];
            }
            $changes[$key] = ['old' => $old, 'new' => $new];
        }

        if ($action === 'تعديل' && $changes === []) {
            return;
        }

        rescue(fn () => activity(static::$logName ?? 'default')
            ->performedOn($this)
            ->causedBy(auth()->user())
            ->withProperties(['changes' => $changes])
            ->log($action . ' ' . (static::$logLabel ?? class_basename($this)) . ': ' . $this->logTitle()), report: false);
    }

    protected function logTitle(): string
    {
        return (string) ($this->title ?? $this->label ?? $this->name ?? $this->from_path ?? $this->getKey());
    }
}
