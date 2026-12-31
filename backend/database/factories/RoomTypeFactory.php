<?php

namespace Database\Factories;

use App\Domain\Hotel\Models\Hotel;
use App\Domain\Room\Models\RoomType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomType>
 */
class RoomTypeFactory extends Factory
{
    protected $model = RoomType::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'hotel_id' => Hotel::factory(),
            // unique() keeps category names distinct across a test run; the
            // (hotel_id, name) unique index would catch collisions inside
            // one hotel anyway. The 4-digit suffix is part of that uniqueness:
            // a bare unique()->randomElement() over the eight base names
            // throws faker's OverflowException as soon as a process has
            // created more than eight categories — an observed intermittent
            // test failure — so the suffix, not the element choice, carries
            // the uniqueness (10,000-combination pool).
            'name' => fake()->randomElement([
                'Deluxe Double',
                'Executive Suite',
                'Superior King',
                'Family Room',
                'Standard Twin',
                'Premium Balcony Room',
                'Club Room',
                'Presidential Suite',
            ]).' '.fake()->unique()->numerify('####'),
            'description' => fake()->sentence(),
            'max_occupancy' => fake()->numberBetween(1, 4),
            // A plausible nightly rack rate in rupees; two decimals so the
            // value matches the numeric(14,2) column exactly (decision D-5).
            'base_rate' => fake()->randomFloat(2, 2500, 12000),
            'is_active' => true,
        ];
    }

    /**
     * The category is retired from booking picks but stays visible.
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
