<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class BlogPost extends Model
{
    protected $guarded = [];

    protected $casts = ['published_at' => 'datetime'];

    /** Live posts: published, and the publish date has arrived (a future date means scheduled). */
    public function scopePublished($q)
    {
        return $q->where('status', 'published')->where('published_at', '<=', now());
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('uploads')->url($this->cover_path) : null;
    }
}
