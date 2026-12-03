<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('sku')->nullable()->unique();
            $table->string('status')->default('active');
        });
        DB::table('products')->select('id')->chunkById(200, function ($products) {
            foreach ($products as $product) {
                DB::table('products')->where('id', $product->id)->update(['sku' => 'SP-'.str_pad($product->id, 6, '0', STR_PAD_LEFT)]);
            }
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamps();
            $table->uuid('request_key')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['sku']);
            $table->dropColumn(['sku', 'status']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['request_key']);
            $table->dropColumn('request_key');
            $table->dropTimestamps();
        });
    }
};
