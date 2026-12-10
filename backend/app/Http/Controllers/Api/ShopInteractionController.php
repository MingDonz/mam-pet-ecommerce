<?php

namespace App\Http\Controllers\Api;

use App\Models\Review;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShopInteractionController
{
    public function reviews(int $id)
    {
        return Shop::approved()->findOrFail($id)->reviews()->with('user:id,name')->latest()->paginate(20);
    }

    public function review(Request $request, int $id)
    {
        $data = $request->validate(['rating' => 'required|integer|between:1,5', 'comment' => 'nullable|string|max:3000']);
        $shop = Shop::approved()->findOrFail($id);
        abort_if($shop->user_id === $request->user()->id, 403);
        $review = Review::updateOrCreate(['shop_id' => $id, 'user_id' => $request->user()->id], $data);

        return response()->json($review, $review->wasRecentlyCreated ? 201 : 200);
    }

    public function deleteReview(Request $request, int $id)
    {
        $request->user()->reviews()->findOrFail($id)->delete();

        return response()->noContent();
    }

    public function favorites(Request $request)
    {
        return Shop::approved()->whereHas('favorites', fn ($query) => $query->where('user_id', $request->user()->id))->paginate(20);
    }

    public function toggleFavorite(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $shop = Shop::approved()->lockForUpdate()->findOrFail($id);
            $favorites = $request->user()->favorites();
            $removed = (clone $favorites)->where('shop_id', $shop->id)->delete();
            if (! $removed) {
                $favorite = $favorites->make();
                $favorite->shop()->associate($shop);
                $favorite->save();
            }

            return response()->json(['favorited' => ! $removed]);
        });
    }
}
