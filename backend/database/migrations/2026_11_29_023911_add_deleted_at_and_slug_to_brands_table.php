<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('name');
            $table->string('logo')->nullable()->after('image');
            $table->string('image')->nullable()->change();
            $table->text('description')->nullable()->change();
            $table->timestamps();
            $table->softDeletes();
        });

        // Generate slugs for existing brands
        $brands = DB::table('brands')->get();
        foreach ($brands as $brand) {
            $slug = Str::slug($brand->name) ?: 'brand-' . $brand->id;
            DB::table('brands')->where('id', $brand->id)->update([
                'slug' => $slug,
                'logo' => $brand->image,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropTimestamps();
            $table->dropColumn(['slug', 'logo']);
        });
    }
};
