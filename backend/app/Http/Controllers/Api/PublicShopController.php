<?php

namespace App\Http\Controllers\Api;

use App\Models\Shop;
use App\Services\GooglePlacesService;
use Illuminate\Http\Request;

class PublicShopController
{
    public function nearby(Request $request, GooglePlacesService $google)
    {
        $data = $request->validate([
            'lat' => 'required|numeric|between:-90,90', 'lng' => 'required|numeric|between:-180,180',
            'radius' => 'sometimes|numeric|min:0.1|max:50', 'open_now' => 'sometimes|boolean',
            'category_id' => 'sometimes|integer|exists:category,id', 'min_rating' => 'sometimes|numeric|between:1,5',
            'sort' => 'sometimes|in:distance,rating',
        ]);
        [$lat, $lng, $radius] = [(float) $data['lat'], (float) $data['lng'], (float) ($data['radius'] ?? 5)];
        $latitudeDelta = $radius / 110;
        $registered = Shop::approved()->withAvg('reviews', 'rating')
            ->whereBetween('latitude', [$lat - $latitudeDelta, $lat + $latitudeDelta])
            ->get()->map(fn (Shop $shop) => [
                'id' => $shop->id, 'name' => $shop->name, 'address' => $shop->address,
                'latitude' => $shop->latitude, 'longitude' => $shop->longitude,
                'logo' => $shop->logo, 'google_place_id' => $shop->google_place_id,
                'rating' => $shop->reviews_avg_rating === null ? null : (float) $shop->reviews_avg_rating,
                'open_now' => $this->isOpen($shop), 'verified' => true,
                'distance_km' => $this->distance($lat, $lng, $shop->latitude, $shop->longitude),
            ])->filter(fn ($shop) => $shop['distance_km'] <= $radius)->values();

        $results = collect($registered->all());
        if (isset($data['category_id'])) {
            $matching = Shop::approved()->whereIn('id', $registered->pluck('id'))
                ->whereHas('products', fn ($query) => $query->where('status', 'active')->where('category_id', $data['category_id']))
                ->pluck('id');
            $results = $results->whereIn('id', $matching);
        } else {
            $places = $google->nearby($lat, $lng, $radius);
            $linked = Shop::withTrashed()->whereIn('google_place_id', array_column($places, 'id'))->pluck('google_place_id')->all();
            foreach ($places as $place) {
                $item = $this->place($place);
                if ($item['latitude'] === null || $item['longitude'] === null || in_array($item['google_place_id'], $linked, true)) {
                    continue;
                }
                $item['distance_km'] = $this->distance($lat, $lng, $item['latitude'], $item['longitude']);
                if ($item['distance_km'] <= $radius && ! $registered->contains(fn ($shop) => $this->duplicates($shop, $item))) {
                    $results = $results->push($item);
                }
            }
        }

        $results = $results->filter(fn ($item) => (! $request->boolean('open_now') || $item['open_now'] === true)
            && (! isset($data['min_rating']) || ($item['rating'] ?? 0) >= $data['min_rating']));
        $sort = ($data['sort'] ?? 'distance') === 'rating' ? [['rating', 'desc'], ['distance_km', 'asc']] : [['distance_km', 'asc']];

        return response()->json($results->sortBy($sort)->values());
    }

    public function show(int $id)
    {
        return Shop::approved()->with([
            'products' => fn ($query) => $query->where('status', 'active'),
            'images', 'reviews' => fn ($query) => $query->latest()->limit(20),
        ])->withAvg('reviews', 'rating')->findOrFail($id);
    }

    public function googleDetail(string $placeId, GooglePlacesService $google)
    {
        return response()->json($this->place($google->detail($placeId)));
    }

    private function place(array $place): array
    {
        return [
            'id' => $place['id'] ?? null, 'google_place_id' => $place['id'] ?? null,
            'name' => $place['displayName']['text'] ?? '', 'address' => $place['formattedAddress'] ?? null,
            'latitude' => $place['location']['latitude'] ?? null, 'longitude' => $place['location']['longitude'] ?? null,
            'rating' => $place['rating'] ?? null, 'open_now' => $place['currentOpeningHours']['openNow'] ?? null,
            'google_maps_uri' => $place['googleMapsUri'] ?? null, 'verified' => false,
        ];
    }

    private function duplicates(array $shop, array $place): bool
    {
        return ($shop['google_place_id'] && $shop['google_place_id'] === $place['google_place_id'])
            || (mb_strtolower(trim($shop['name'])) === mb_strtolower(trim($place['name']))
                && $this->distance($shop['latitude'], $shop['longitude'], $place['latitude'], $place['longitude']) < 0.05);
    }

    private function distance(float $lat, float $lng, float $otherLat, float $otherLng): float
    {
        $a = sin(deg2rad($otherLat - $lat) / 2) ** 2
            + cos(deg2rad($lat)) * cos(deg2rad($otherLat)) * sin(deg2rad($otherLng - $lng) / 2) ** 2;

        return 6371 * 2 * asin(sqrt(min(1, $a)));
    }

    private function isOpen(Shop $shop): ?bool
    {
        if (! $shop->opening_time || ! $shop->closing_time) {
            return null;
        }
        $time = now('Asia/Ho_Chi_Minh')->format('H:i:s');
        $opens = str_pad($shop->opening_time, 8, ':00');
        $closes = str_pad($shop->closing_time, 8, ':00');

        return $opens > $closes ? $time >= $opens || $time < $closes : $time >= $opens && $time < $closes;
    }
}
