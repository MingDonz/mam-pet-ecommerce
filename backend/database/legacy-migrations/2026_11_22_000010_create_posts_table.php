<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_cat_id')->constrained('posts_category')->restrictOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->string('summary');
            $table->string('content');
            $table->string('thumbnail');
            $table->string('status', 15);
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
