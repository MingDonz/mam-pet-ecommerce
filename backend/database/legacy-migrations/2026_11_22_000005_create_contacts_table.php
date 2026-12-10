<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->text('phone');
            $table->string('address');
            $table->integer('longitude');
            $table->integer('latitude');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
