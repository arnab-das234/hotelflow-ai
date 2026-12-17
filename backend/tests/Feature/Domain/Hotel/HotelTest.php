<?php

namespace Tests\Feature\Domain\Hotel;

use App\Domain\Hotel\Models\Hotel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotelTest extends TestCase
{
    use RefreshDatabase;

    private function attributes(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Sea Breeze Inn',
            'legal_name' => 'Sea Breeze Hospitality Pvt Ltd',
            'gstin' => '19AABCS1429P1ZV',
            'address_line1' => '12 Marine Drive',
            'city' => 'Kolkata',
            'state' => 'West Bengal',
            'postal_code' => '700001',
        ], $overrides);
    }

    public function test_uses_a_uuid_primary_key(): void
    {
        $hotel = Hotel::create($this->attributes());

        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/',
            $hotel->id,
        );
        $this->assertDatabaseHas('hotels', ['id' => $hotel->id]);
    }

    public function test_stores_settings_as_json_and_reads_them_back_as_an_array(): void
    {
        $hotel = Hotel::create($this->attributes([
            'settings' => ['check_in_time' => '14:00'],
        ]));

        $this->assertSame(['check_in_time' => '14:00'], $hotel->fresh()->settings);
        $this->assertSame('INR', $hotel->fresh()->currency);
        $this->assertSame('Asia/Kolkata', $hotel->fresh()->timezone);
    }
}
