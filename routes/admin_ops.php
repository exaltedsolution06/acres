<?php

use App\Http\Controllers\Admin\SystemController;
use App\Http\Middleware\AdminAuthenticate;
use App\Http\Middleware\EnsureSuperAdmin;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware([AdminAuthenticate::class, EnsureSuperAdmin::class])->group(function () {
    Route::get('system', [SystemController::class, 'index'])->name('system');
});
