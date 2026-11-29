<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Banner;

class BannerController extends Controller
{
    /** Counts the click, then sends the visitor to the link the admin saved (never to a link taken from the request). */
    public function go(Banner $banner)
    {
        abort_unless($banner->is_active && $banner->link_url, 404);

        $banner->increment('clicks');

        return redirect()->away(str_starts_with($banner->link_url, '/') ? url($banner->link_url) : $banner->link_url);
    }
}
