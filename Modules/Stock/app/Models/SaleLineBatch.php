<?php

namespace Modules\Stock\Models;

use Illuminate\Database\Eloquent\Model;

/** الصرف من أنهي دفعة (P-5) — المرتجع بيرجع لنفس الدفعة */
class SaleLineBatch extends Model
{
    public $timestamps = false;

    protected $fillable = ['sale_line_id', 'batch_id', 'qty', 'unit_cost', 'returned_qty'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:3', 'unit_cost' => 'decimal:4', 'returned_qty' => 'decimal:3'];
    }
}
