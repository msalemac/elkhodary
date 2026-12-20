<?php

namespace Modules\System\Settings;

use Spatie\LaravelSettings\Settings;

/** N-1: إشعارات الموظفين — لكل حدث: مين يستلم + الجرس/الإيميل. الشاشة: النظام ← إشعارات الموظفين */
class StaffNotificationSettings extends Settings
{
    /** [event => ['who' => default|roles|users|off, 'roles' => [], 'users' => [], 'bell' => bool, 'mail' => bool]] */
    public array $rules = [];

    public static function group(): string
    {
        return 'staff_notifications';
    }
}
