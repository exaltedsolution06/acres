<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $guarded = [];

    protected $casts = ['show_in_footer' => 'boolean'];

    public function scopePublished($q)
    {
        return $q->where('status', 'published');
    }
}
