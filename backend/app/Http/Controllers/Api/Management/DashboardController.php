<?php

namespace App\Http\Controllers\Api\Management;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $days = collect(range(6, 0))->map(function ($offset) {
            $date = now()->subDays($offset);

            return ['date' => $date->format('d/m'), 'total' => (float) Order::where('status', 'paid')->whereDate('created_at', $date)->sum('total_price')];
        });

        return response()->json([
            'revenue' => (float) Order::where('status', 'paid')->sum('total_price'),
            'orders' => Order::count(),
            'pending' => Order::where('status', 'pending')->count(),
            'low_stock_count' => Product::where('status', 'active')->where('stock', '<=', 5)->count(),
            'daily_revenue' => $days,
            'top_products' => DB::table('orders_detail')->join('orders', 'orders.id', '=', 'orders_detail.order_id')
                ->join('products', 'products.id', '=', 'orders_detail.product_id')->where('orders.status', 'paid')
                ->groupBy('products.id', 'products.name')->select('products.name')->selectRaw('SUM(quantity) as quantity, SUM(subtotal) as revenue')
                ->orderByDesc('quantity')->limit(5)->get(),
            'low_stock' => Product::where('status', 'active')->where('stock', '<=', 5)->orderBy('stock')->limit(20)->get(),
        ]);
    }
}
