<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['posts', 'promotions', 'menus', 'contacts', 'pages', 'banner', 'posts_category'];

    public function up(): void
    {
        // Kiểm tra tất cả trước khi chạy DDL, vì MySQL không rollback được DROP TABLE.
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException("Bảng {$table} còn dữ liệu. Hãy sao lưu và xử lý dữ liệu trước khi gỡ module nội dung.");
            }
        }
        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        // Chỉ dựng lại bảng từng được tạo trên database cũ. Database mới chỉ có module bán hàng.
        foreach (glob(database_path('legacy-migrations/*_*.php')) as $file) {
            $migration = pathinfo($file, PATHINFO_FILENAME);
            if (DB::table('migrations')->where('migration', $migration)->exists()) {
                (require $file)->up();
            }
        }
    }
};
