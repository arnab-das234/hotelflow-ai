<?php

namespace Database\Factories;

use App\Domain\Guest\Models\Guest;
use App\Domain\Hotel\Models\Hotel;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\ReservationSource;
use App\Domain\Reservation\ReservationStatus;
use App\Domain\Room\Models\RoomType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    protected $model = Reservation::class;

    /**
     * Define the model's default state.
     *
     * The guest is the anchor: the reservation lands in the guest's hotel
     * and the booked category is created in that same hotel, so a
     * reservation never references a guest and a category from two
     * different hotels (the relation-pairing lesson from Entry 6).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'guest_id' => Guest::factory(),
            // Derived from the anchor so the reservation shares the guest's
            // hotel — never in two different factory hotels.
            'hotel_id' => fn (array $attributes): string => (string) Guest::query()
                ->findOrFail($attributes['guest_id'])
                ->hotel_id,
            // The category is created in the resolved hotel, keeping the
            // reservation's three references in one hotel.
            'room_type_id' => fn (array $attributes): string => RoomType::factory()->create([
                'hotel_id' => $attributes['hotel_id'],
            ])->id,
            // A stay window starting in the coming month; checkout is
            // derived from check-in so the two dates are always consistent
            // (1-5 nights). One entry carries the date, the other derives it.
            'check_in_date' => fake()->dateTimeBetween('+1 day', '+30 days')->format('Y-m-d'),
            'check_out_date' => fn (array $attributes): string => Carbon::parse($attributes['check_in_date'])
                ->addDays(fake()->numberBetween(1, 5))
                ->toDateString(),
            'adults' => fake()->numberBetween(1, 2),
            'children' => fake()->numberBetween(0, 1),
            'source' => ReservationSource::Booking,
            'status' => ReservationStatus::Confirmed,
            // A plausible nightly rate in rupees; two decimals so the value
            // matches the numeric(14,2) column exactly (decision D-5).
            'nightly_rate' => fake()->randomFloat(2, 1500, 15000),
            'notes' => null,
        ];
    }

    /**
     * Every reference sits in the given hotel: the reservation, a guest of
     * that hotel and a category of that hotel.
     */
    public function inHotel(Hotel $hotel): static
    {
        return $this->for($hotel)
            ->state(fn (): array => [
                'guest_id' => Guest::factory()->for($hotel),
                'room_type_id' => RoomType::factory()->for($hotel),
            ]);
    }

    /**
     * A cancelled booking keeps its history row (status only; the
     * cancellation transition endpoint comes with the stay module, A-16).
     */
    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'status' => ReservationStatus::Cancelled,
        ]);
    }

    /**
     * A walk-in recorded by the front desk (FR-04).
     */
    public function walkIn(): static
    {
        return $this->state(fn (): array => [
            'source' => ReservationSource::WalkIn,
        ]);
    }
}
