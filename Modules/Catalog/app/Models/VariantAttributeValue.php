<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VariantAttributeValue extends Model
{
    public $timestamps = false;

    protected $fillable = ['variant_id', 'attribute_id', 'option_id', 'value_text', 'value_number'];

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class);
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(AttributeOption::class);
    }

    public function display(): string
    {
        if ($this->option) {
            return $this->option->display();
        }
        if ($this->value_number !== null) {
            return \Modules\Catalog\Support\ItemAttributes::formatNumber($this->value_number, $this->attribute);
        }

        return (string) $this->value_text;
    }
}
