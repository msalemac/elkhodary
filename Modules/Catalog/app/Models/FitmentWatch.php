<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** 📊 موديل بنتابع تغطيته في "عربيات مصر" (STEP 24) */
class FitmentWatch extends Model
{
    protected $table = 'fitment_watch';

    protected $fillable = ['make', 'model', 'label_ar', 'year_from', 'year_to', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** العربيات اللي بتطابق السطر ده (الماركة + الموديل جوه الاسم + السنين متداخلة) */
    public function carsQuery(): Builder
    {
        $to = $this->year_to ?? (int) date('Y') + 1;

        return Car::query()
            ->whereHas('make', fn ($m) => $m->where('name', $this->make))
            ->where(fn ($w) => $w->where('model', 'like', '%' . addcslashes($this->model, '%_\\') . '%')
                ->orWhere('model_ar', 'like', '%' . addcslashes($this->model, '%_\\') . '%'))
            ->where('year_from', '<=', $to)
            ->where(fn ($w) => $w->whereNull('year_to')->orWhere('year_to', '>=', $this->year_from));
    }

    public function label(): string
    {
        return ($this->label_ar ?: "{$this->make} {$this->model}") . ' ' . $this->year_from . '–' . ($this->year_to ?? 'الآن');
    }
}
