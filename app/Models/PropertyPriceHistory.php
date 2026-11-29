<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyPriceHistory extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['changed_at' => 'datetime', 'price' => 'integer'];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
