<?php

namespace App\Http\Controllers\Admin;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DirectoryController
{
    public function dashboard(Request $request)
    {
        $counts = ['users' => User::count(), 'shops' => Shop::count()];
        foreach (Shop::STATUSES as $status) {
            $counts[$status] = Shop::where('status', $status)->count();
        }

        return $request->is('api/*') ? response()->json($counts) : view('admin.dashboard', compact('counts'));
    }

    public function shops(Request $request)
    {
        $filters = $request->validate(['status' => ['nullable', Rule::in(Shop::STATUSES)]]);
        $shops = Shop::with('owner:id,name,email')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('id')->paginate(20)->withQueryString();

        return $request->is('api/*') ? $shops : view('admin.shops', compact('shops'));
    }

    public function users(Request $request)
    {
        $filters = $request->validate(['role' => ['nullable', Rule::in(['admin', 'shop', 'customer', 'staff'])]]);
        $users = User::when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->latest('id')->paginate(20)->withQueryString();

        return $request->is('api/*') ? $users : view('admin.users', compact('users'));
    }

    public function moderate(Request $request, Shop $shop, string $action)
    {
        $status = match ($action) {
            'approve' => 'approved',
            'reject' => 'rejected',
            'suspend' => 'suspended',
        };
        $shop->forceFill(['status' => $status])->save();

        return $request->is('api/*') ? $shop : redirect('/admin/shops')->with('status', 'Đã cập nhật trạng thái shop.');
    }

    public function account(Request $request, User $user, string $action)
    {
        abort_if($action === 'ban' && $request->user()->is($user), 403, 'Không thể tự khóa tài khoản đang đăng nhập.');
        $status = $action === 'ban' ? 'banned' : 'active';
        $user->getConnection()->transaction(function () use ($user, $status) {
            $user->forceFill(['status' => $status])->save();
            if ($status === 'banned') {
                $user->tokens()->delete();
            }
        });

        return $request->is('api/*') ? $user : redirect('/admin/users')->with('status', 'Đã cập nhật tài khoản.');
    }
}
