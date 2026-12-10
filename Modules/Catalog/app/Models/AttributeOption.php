<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttributeOption extends Model
{
    public $timestamps = false;

    protected $fillable = ['attribute_id', 'value', 'label', 'sort_order'];

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class);
    }

    public function display(): string
    {
        return $this->label ?: $this->value;
    }
}
