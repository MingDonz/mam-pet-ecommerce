<?php

namespace App\Http\Controllers\Api\Management;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return Order::with('details.product')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('search'), fn ($q) => $q->where('customer_name', 'like', '%'.$request->input('search').'%'))
            ->orderByDesc('id')->paginate(10);
    }

    public function show(int $id)
    {
        return Order::with('details.product')->findOrFail($id);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_name' => 'required|string|max:100',
            'customer_phone' => 'required|string|regex:/^[0-9+ ()-]{8,20}$/',
            'items' => 'required|array|min:1|max:100',
            'items.*.product_id' => 'required|integer|distinct',
            'items.*.quantity' => 'required|integer|min:1|max:10000',
            'request_key' => 'nullable|uuid',
        ]);

        return DB::transaction(function () use ($request, $data) {
            // Khóa theo người tạo để lần gửi lại cùng yêu cầu không tạo thêm đơn hoặc trừ kho hai lần.
            User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            if (! empty($data['request_key'])) {
                $existing = Order::where('request_key', $data['request_key'])->first();
                if ($existing) {
                    abort_if($existing->user_id !== $request->user()->id, 409, 'Mã yêu cầu đã được sử dụng.');

                    return response()->json($existing->load('details.product'), 201);
                }
            }
            $items = collect($data['items'])->sortBy('product_id');
            $products = Product::whereIn('id', $items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $total = 0;
            foreach ($items as $item) {
                $product = $products->get($item['product_id']);
                if (! $product || $product->status !== 'active' || $product->stock < $item['quantity']) {
                    throw ValidationException::withMessages(['items' => 'Sản phẩm không còn bán hoặc không đủ tồn kho. Vui lòng kiểm tra lại.']);
                }
                $total += $product->price * $item['quantity'];
            }
            if ($total > 9999999999) {
                throw ValidationException::withMessages(['items' => 'Tổng đơn vượt giới hạn 9.999.999.999 đ.']);
            }
            $order = Order::create([
                'user_id' => $request->user()->id, 'customer_name' => $data['customer_name'],
                'phone' => $data['customer_phone'], 'address' => '', 'note' => '', 'total_price' => $total, 'status' => 'pending',
            ]);
            // Bảng cũ không tự ghi timestamp. Ghi rõ để báo cáo theo ngày hoạt động cho cả dữ liệu mới và cũ.
            $order->forceFill(['created_at' => now(), 'updated_at' => now(), 'request_key' => $data['request_key'] ?? null])->save();
            foreach ($items as $item) {
                $product = $products[$item['product_id']];
                $order->details()->create([
                    'product_id' => $product->id, 'quantity' => $item['quantity'], 'price' => $product->price,
                    'discount' => 0, 'subtotal' => $product->price * $item['quantity'],
                ]);
                $product->decrement('stock', $item['quantity']);
            }

            return response()->json($order->load('details.product'), 201);
        });
    }

    public function cancel(int $id)
    {
        return DB::transaction(function () use ($id) {
            $order = Order::lockForUpdate()->findOrFail($id);
            abort_if(! in_array($order->status, ['pending', 'paid']), 409, 'Đơn hàng đã hủy hoặc không thể hủy.');
            $items = $order->details;
            $products = Product::withTrashed()->whereIn('id', $items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($items as $item) {
                $products[$item->product_id]->increment('stock', $item->quantity);
            }
            $order->forceFill(['status' => 'cancelled', 'updated_at' => now()])->save();

            return response()->json(['message' => 'Đã hủy đơn và hoàn lại tồn kho.']);
        });
    }

    public function pay(int $id)
    {
        return DB::transaction(function () use ($id) {
            $order = Order::lockForUpdate()->findOrFail($id);
            abort_if($order->status !== 'pending', 409, 'Chỉ có thể ghi nhận thanh toán cho đơn chờ xử lý.');
            $order->forceFill(['status' => 'paid', 'updated_at' => now()])->save();

            return response()->json(['message' => 'Đã ghi nhận thanh toán.']);
        });
    }
}
