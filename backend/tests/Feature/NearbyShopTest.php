<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NearbyShopTest extends TestCase
{
    use RefreshDatabase;

    public function test_nearby_filters_and_deduplicates_registered_and_google_shops(): void
    {
        Http::preventStrayRequests();
        $user = User::factory()->create(['role' => 'shop']);
        $shop = $user->shops()->create([
            'name' => 'Măm Pet', 'address' => 'Quận 1', 'latitude' => 10.77, 'longitude' => 106.69,
            'google_place_id' => 'linked',
        ]);
        $url = '/api/shops/nearby?lat=10.77&lng=106.69&radius=5';
        $this->getJson($url)->assertExactJson([]);
        $this->getJson("/api/shops/$shop->id")->assertNotFound();
        $shop->forceFill(['status' => 'approved'])->save();
        $this->getJson($url)->assertJsonCount(1)->assertJsonPath('0.verified', true);
        $this->getJson($url.'&open_now=1')->assertExactJson([]);
        Http::assertNothingSent();

        config(['maps.google_places_enabled' => true, 'maps.google_places_api_key' => 'fixture']);
        Http::fake(['places.googleapis.com/*' => Http::response(['places' => [
            ['id' => 'linked', 'displayName' => ['text' => 'Măm Pet'], 'location' => ['latitude' => 10.77, 'longitude' => 106.69]],
            ['id' => 'other', 'displayName' => ['text' => 'Other'], 'location' => ['latitude' => 10.78, 'longitude' => 106.69]],
            ['id' => 'far', 'displayName' => ['text' => 'Far'], 'location' => ['latitude' => 12, 'longitude' => 106.69]],
        ]])]);
        $this->getJson($url)->assertJsonCount(2)->assertJsonPath('1.google_place_id', 'other')->assertJsonPath('1.verified', false);
        $this->assertDatabaseCount('shops', 1);
    }
}
