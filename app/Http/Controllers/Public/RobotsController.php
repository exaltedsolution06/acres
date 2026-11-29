<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Seo;

/** robots.txt with the real sitemap address of whichever domain the site runs on. */
class RobotsController extends Controller
{
    public function __invoke()
    {
        return response(Seo::robotsTxt(route('sitemap')), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
