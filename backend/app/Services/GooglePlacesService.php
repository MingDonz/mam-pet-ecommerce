<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class GooglePlacesService
{
    private const FIELDS = 'id,displayName,formattedAddress,location,rating,currentOpeningHours,googleMapsUri';

    public function enabled(): bool
    {
        return config('maps.google_places_enabled') && filled(config('maps.google_places_api_key'));
    }

    private function client(string $fields)
    {
        return Http::baseUrl('https://places.googleapis.com/v1')->timeout(4)->connectTimeout(2)->withHeaders([
            'X-Goog-Api-Key' => config('maps.google_places_api_key'),
            'X-Goog-FieldMask' => $fields,
        ]);
    }

    public function nearby(float $lat, float $lng, float $radius): array
    {
        if (! $this->enabled()) {
            return [];
        }

        try {
            $fields = 'places.'.str_replace(',', ',places.', self::FIELDS);
            $response = $this->client($fields)->post('places:searchText', [
                'textQuery' => 'shop thức ăn mèo', 'languageCode' => 'vi', 'pageSize' => 20,
                'locationBias' => ['circle' => ['center' => ['latitude' => $lat, 'longitude' => $lng], 'radius' => $radius * 1000]],
            ]);

            return $response->successful() ? $response->json('places', []) : [];
        } catch (ConnectionException) {
            return [];
        }
    }

    public function detail(string $id): array
    {
        abort_unless($this->enabled(), 404);
        try {
            $response = $this->client(self::FIELDS)->get('places/'.rawurlencode($id));
        } catch (ConnectionException) {
            abort(502, 'Không kết nối được Google Places.');
        }
        abort_if($response->notFound(), 404);
        abort_unless($response->successful(), 502, 'Google Places không phản hồi thành công.');

        return $response->json();
    }
}
