<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('photo_path', 2048)->nullable();
            $table->date('birth_date')->nullable();
            $table->enum('gender', ['male', 'female', 'unknown'])->nullable();
            $table->decimal('current_weight_kg', 5, 2)->nullable();
            $table->string('current_food', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cats');
    }
};
