<?php

namespace Database\Factories;

use App\Domain\Hotel\Models\Hotel;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomType;
use App\Domain\Room\RoomStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // The category is created first so the room lands in the same
            // hotel as its category — never in two different factory
            // hotels (see memory.md, the relation-pairing lesson).
            'room_type_id' => RoomType::factory(),
            'hotel_id' => fn (array $attributes): string => (string) RoomType::query()
                ->findOrFail($attributes['room_type_id'])
                ->hotel_id,
            // unique() keeps room numbers distinct across a test run; the
            // (hotel_id, room_number) unique index would catch collisions
            // inside one hotel anyway.
            'room_number' => fake()->unique()->numerify('###'),
            'floor' => fake()->randomElement(['G', '1', '2', '3', '4']),
            'status' => RoomStatus::Available,
        ];
    }

    /**
     * The room sits in the given hotel and uses one of its categories.
     */
    public function inHotel(Hotel $hotel): static
    {
        return $this->for($hotel)
            ->state(fn (): array => [
                'room_type_id' => RoomType::factory()->for($hotel),
            ]);
    }

    /**
     * The room is between stays (housekeeping state, FR-04).
     */
    public function cleaning(): static
    {
        return $this->state(fn (): array => [
            'status' => RoomStatus::Cleaning,
        ]);
    }

    /**
     * The room is out of inventory for maintenance (FR-04).
     */
    public function underMaintenance(): static
    {
        return $this->state(fn (): array => [
            'status' => RoomStatus::Maintenance,
        ]);
    }
}
