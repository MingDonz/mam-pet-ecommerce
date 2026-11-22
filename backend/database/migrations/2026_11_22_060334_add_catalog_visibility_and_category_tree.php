<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('category', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->constrained('category')->restrictOnDelete();
            $table->string('slug')->nullable()->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('status')->default(true);
        });

        DB::table('category')->select('id', 'name')->chunkById(200, function ($categories) {
            foreach ($categories as $category) {
                $base = Str::substr(Str::slug($category->name), 0, 230) ?: 'danh-muc';
                $slug = $base;
                $suffix = 2;

                while (DB::table('category')->where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$suffix++;
                }

                DB::table('category')->where('id', $category->id)->update(['slug' => $slug]);
            }
        });

        Schema::table('category', function (Blueprint $table) {
            $table->string('slug')->nullable(false)->change();
        });

        Schema::table('brands', function (Blueprint $table) {
            $table->boolean('status')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('category', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropUnique(['slug']);
            $table->dropColumn(['parent_id', 'slug', 'sort_order', 'status']);
        });
    }
};
