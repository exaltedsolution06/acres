<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Site-wide settings (homepage text, footer, SEO). One row per setting.
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80)->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('title', 150);
            $t->string('slug', 100)->unique();
            $t->longText('body');
            $t->string('meta_title', 70)->nullable();
            $t->string('meta_description', 200)->nullable();
            $t->string('status', 10)->default('draft'); // draft | published
            $t->boolean('show_in_footer')->default(false);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('blog_posts', function (Blueprint $t) {
            $t->id();
            $t->string('title', 150);
            $t->string('slug', 100)->unique();
            $t->string('excerpt', 300)->nullable();
            $t->longText('body');
            $t->string('cover_path')->nullable();
            $t->string('status', 10)->default('draft'); // draft | published
            $t->dateTime('published_at')->nullable();   // a future date schedules the post
            $t->string('meta_title', 70)->nullable();
            $t->string('meta_description', 200)->nullable();
            $t->timestamps();
            $t->index(['status', 'published_at']);
        });

        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->string('question', 250);
            $t->text('answer');
            $t->string('category', 60)->default('General');
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->string('role', 80)->nullable();
            $t->string('city', 80)->nullable();
            $t->string('quote', 500);
            $t->unsignedTinyInteger('rating')->nullable();
            $t->string('photo_path')->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('banners', function (Blueprint $t) {
            $t->id();
            $t->string('title', 120); // internal name
            $t->string('placement', 20); // home_top | search_top | category_top
            $t->string('image_path');
            $t->string('alt', 150)->nullable();
            $t->string('link_url', 500)->nullable();
            $t->boolean('new_tab')->default(true);
            $t->dateTime('starts_at')->nullable();
            $t->dateTime('ends_at')->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('clicks')->default(0);
            $t->timestamps();
            $t->index(['placement', 'is_active']);
        });

        Schema::create('url_redirects', function (Blueprint $t) {
            $t->id();
            $t->string('from_path', 190)->unique();
            $t->string('to_path', 500);
            $t->unsignedSmallInteger('status')->default(301);
            $t->unsignedInteger('hits')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['url_redirects', 'banners', 'testimonials', 'faqs', 'blog_posts', 'pages', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
