<?php

namespace App\Http\Controllers\Api;

use App\Models\Review;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ShopInteractionController
{
    public function reviews(int $id)
    {
        $shop = Shop::approved()->withAvg('reviews', 'rating')->findOrFail($id);
        $page = $shop->reviews()->with('user:id,name')->latest()->latest('id')->paginate(20);

        return response()->json($page->toArray() + [
            'average_rating' => $shop->reviews_avg_rating === null ? null : round((float) $shop->reviews_avg_rating, 2),
        ]);
    }

    public function review(Request $request, int $id)
    {
        $data = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:3000',
            'photo' => 'nullable|image|max:5120',
        ]);
        $shop = Shop::approved()->findOrFail($id);
        abort_if($shop->user_id === $request->user()->id, 403, 'Chủ shop không thể tự đánh giá shop của mình.');

        $review = Review::firstOrNew(['shop_id' => $id, 'user_id' => $request->user()->id]);
        $review->rating = $data['rating'];
        $review->comment = $data['comment'] ?? null;

        if ($request->hasFile('photo')) {
            if ($review->photo_path) {
                Storage::disk('public')->delete($review->photo_path);
            }
            $review->photo_path = $request->file('photo')->store('review-photos', 'public');
        }

        $isNew = ! $review->exists;
        $review->save();

        return response()->json($review->load('user:id,name'), $isNew ? 201 : 200);
    }

    public function deleteReview(Request $request, int $id)
    {
        $review = $request->user()->reviews()->findOrFail($id);
        if ($review->photo_path) {
            Storage::disk('public')->delete($review->photo_path);
        }
        $review->delete();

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
