<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('category_id')->constrained('category')->restrictOnDelete();
            $table->string('description');
            $table->integer('price');
            $table->integer('discount');
            $table->integer('discount_price');
            $table->integer('stock');
            $table->foreignId('brand_id')->constrained('brands')->restrictOnDelete();
            $table->string('image');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
