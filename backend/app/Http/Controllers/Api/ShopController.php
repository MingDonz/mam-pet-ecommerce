<?php

namespace App\Http\Controllers\Api;

use App\Models\Shop;
use Illuminate\Http\Request;

class ShopController
{
    public function index(Request $request)
    {
        return $request->user()->shops()->latest('id')->paginate(20);
    }

    public function store(Request $request)
    {
        return response()->json($request->user()->shops()->create($this->validateShop($request)), 201);
    }

    public function update(Request $request, int $id)
    {
        $shop = $request->user()->shops()->findOrFail($id);
        $shop->update($this->validateShop($request));

        return $shop->refresh();
    }

    public function destroy(Request $request, int $id)
    {
        $request->user()->shops()->findOrFail($id)->delete();

        return response()->noContent();
    }

    private function validateShop(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:10000',
            'address' => 'required|string|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'phone' => 'nullable|string|max:32',
            'logo' => 'nullable|string|max:255',
            'google_place_id' => 'nullable|string|max:255',
            'opening_time' => 'nullable|date_format:H:i,H:i:s',
            'closing_time' => 'nullable|date_format:H:i,H:i:s',
        ]);
    }
}
