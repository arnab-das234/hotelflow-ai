<?php

namespace Database\Factories;

use App\Domain\Hotel\Models\Hotel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Hotel>
 */
class HotelFactory extends Factory
{
    protected $model = Hotel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Sea Breeze Inn',
            'legal_name' => 'Sea Breeze Hospitality Pvt Ltd',
            'gstin' => '19AABCS1429P1ZV',
            'address_line1' => '12 Marine Drive',
            'address_line2' => null,
            'city' => 'Kolkata',
            'state' => 'West Bengal',
            'postal_code' => '700001',
            'country' => 'India',
            'phone' => '+91 33 4000 1234',
            'email' => 'front.desk@seabreezeinn.example',
            'whatsapp_number' => '+91 90000 12345',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'settings' => [],
        ];
    }
}
