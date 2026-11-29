<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SystemCheck;

class SystemController extends Controller
{
    public function index(SystemCheck $checks)
    {
        $results = $checks->run();

        return view('admin.system', ['groups' => collect($results)->groupBy('group'), 'summary' => $checks->summary($results)]);
    }
}
