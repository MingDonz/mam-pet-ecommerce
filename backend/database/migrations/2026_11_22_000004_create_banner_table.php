<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banner', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('image');
            $table->string('link');
            $table->string('status');
            $table->dateTime('start_date');
            $table->dateTime('end_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banner');
    }
};
