<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SalesOrderSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'admin@mampet.test')->firstOrFail();
        foreach ([
            ['paid', 'HAT-KHO-1', 3],
            ['pending', 'PATE-2', 1],
            ['cancelled', 'PHU-KIEN-THU-CUNG-3', 0],
        ] as [$status, $sku, $daysAgo]) {
            DB::transaction(function () use ($user, $status, $sku, $daysAgo) {
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $note = 'mam-pet-seed-v1-'.$status;
                if (Order::where('note', $note)->exists()) {
                    return;
                }
                $product = Product::where('sku', $sku)->lockForUpdate()->first();
                if (! $product || $product->status !== 'active' || $product->stock < 1) {
                    return;
                }

                $date = now()->subDays($daysAgo);
                $order = Order::forceCreate([
                    'user_id' => $user->id, 'customer_name' => 'Khách demo '.$status,
                    'phone' => '0901234567', 'address' => '', 'note' => $note,
                    'total_price' => $product->price, 'status' => $status,
                    'created_at' => $date, 'updated_at' => $date,
                ]);
                $order->details()->create([
                    'product_id' => $product->id, 'quantity' => 1, 'price' => $product->price,
                    'discount' => 0, 'subtotal' => $product->price,
                ]);
                // Đơn đã hủy có tồn kho cuối cùng bằng trước khi tạo đơn.
                if ($status !== 'cancelled') {
                    $product->decrement('stock');
                }
            });
        }
    }
}
