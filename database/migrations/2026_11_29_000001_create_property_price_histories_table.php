<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_price_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $t->unsignedBigInteger('price');
            $t->timestamp('changed_at')->useCurrent();
            $t->index(['property_id', 'changed_at']);
        });

        // Start the history of existing listings with their current price.
        $prefix = DB::getTablePrefix();
        DB::statement("insert into {$prefix}property_price_histories (property_id, price, changed_at) select id, list_price, coalesce(published_at, created_at) from {$prefix}properties where list_price is not null");
    }

    public function down(): void
    {
        Schema::dropIfExists('property_price_histories');
    }
};
