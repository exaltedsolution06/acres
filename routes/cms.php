<?php

use App\Http\Controllers\Public\BannerController;
use App\Http\Controllers\Public\BlogController;
use App\Http\Controllers\Public\FaqController;
use App\Http\Controllers\Public\PageController;
use Illuminate\Support\Facades\Route;

Route::get('p/{slug}', [PageController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('pages.show');
Route::get('blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('blog/{slug}', [BlogController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('blog.show');
Route::get('faq', [FaqController::class, 'index'])->name('faq.index');
Route::get('go/banner/{banner}', [BannerController::class, 'go'])->middleware('throttle:60,1')->name('banners.go');
