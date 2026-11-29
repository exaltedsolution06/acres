<?php

use App\Http\Controllers\Admin\CmsController;
use App\Http\Controllers\Admin\RedirectController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Middleware\AdminAuthenticate;
use App\Http\Middleware\EnsureSuperAdmin;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(AdminAuthenticate::class)->group(function () {
    // Content: staff and super admins (banners are super-admin only, checked inside the controller)
    Route::prefix('cms/{type}')->where(['type' => 'pages|blog|faqs|testimonials|banners'])->name('cms.')->group(function () {
        Route::get('/', [CmsController::class, 'index'])->name('index');
        Route::get('create', [CmsController::class, 'create'])->name('create');
        Route::post('/', [CmsController::class, 'store'])->name('store');
        Route::get('{id}/edit', [CmsController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('{id}', [CmsController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('{id}', [CmsController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

    Route::middleware(EnsureSuperAdmin::class)->group(function () {
        Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::get('redirects', [RedirectController::class, 'index'])->name('redirects.index');
        Route::post('redirects', [RedirectController::class, 'store'])->name('redirects.store');
        Route::delete('redirects/{redirect}', [RedirectController::class, 'destroy'])->name('redirects.destroy');
    });
});
