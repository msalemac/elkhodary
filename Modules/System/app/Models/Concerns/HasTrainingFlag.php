<?php

namespace Modules\System\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Modules\System\Support\Training;

/**
 * لأي جدول تشغيلي فيه is_training (أصناف، نسخ، وبعدين فواتير وحركات…):
 * بيتعلّم لوحده وقت وضع التدريب، وبيستخبى بره وضع التدريب.
 */
trait HasTrainingFlag
{
    public static function bootHasTrainingFlag(): void
    {
        static::addGlobalScope('training', function (Builder $query) {
            if (Training::shouldHide()) {
                $query->where($query->getModel()->getTable() . '.is_training', false);
            }
        });

        // #38: العمود NOT NULL ← دايماً قيمة صريحة (true في وضع التدريب، غير كده false)
        static::creating(function ($model) {
            $model->is_training = Training::active() ? true : (bool) $model->is_training;
        });
    }

    public function scopeOnlyTraining(Builder $query): Builder
    {
        return $query->withoutGlobalScope('training')->where($this->getTable() . '.is_training', true);
    }
}
