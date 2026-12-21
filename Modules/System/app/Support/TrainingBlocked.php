<?php

namespace Modules\System\Support;

use RuntimeException;

/** TR-1: محاولة تعديل بيانات حقيقية وانت في وضع التدريب — بتظهر للموظف كإشعار مش كخطأ */
class TrainingBlocked extends RuntimeException
{
    public function __construct(string $message = 'انت في وضع التدريب 🎓 — تقدر تضيف وتعدّل بيانات تدريب بس. البيانات الحقيقية والإعدادات للعرض بس.')
    {
        parent::__construct($message);
    }
}
