<?php

namespace Database\Seeders;

use App\Domain\Guest\Models\Guest;
use App\Domain\Hotel\Models\Hotel;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\ReservationSource;
use App\Domain\Reservation\ReservationStatus;
use App\Domain\Room\Models\RoomType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Demo reservations for the seeded hotel (FR-04 groundwork): four bookings
 * in different lifecycle shapes a front desk would recognise — an upcoming
 * walk-in for today, two future bookings (one with a rate override and a
 * note, one cancelled) and one past stay that has already been consumed.
 *
 * Deterministic: references the seeded guests and categories by name, and
 * dates relative to "now" so the arrivals list always has something
 * sensible to show. Re-runnable: `firstOrCreate` on
 * `(hotel_id, guest_id, check_in_date)` — a guest having two reservations
 * for the same window is demo-irrelevant and the key is only the seeder's
 * top-up marker, not a domain rule (phones are not unique either, A-13).
 */
class ReservationSeeder extends Seeder
{
    /**
     * @var list<array{guest: string, room_type: string, check_in: string, nights: int, source: ReservationSource, status: ReservationStatus, nightly_rate: string|null, notes: string|null}>
     */
    private const RESERVATIONS = [
        // Today's walk-in: the front desk is expecting this guest at the counter.
        [
            'guest' => 'Arjun Sharma',
            'room_type' => 'Standard Twin',
            'check_in' => 'today',
            'nights' => 2,
            'source' => ReservationSource::WalkIn,
            'status' => ReservationStatus::Confirmed,
            'nightly_rate' => null, // snapshot of the category's base_rate
            'notes' => 'Walk-in, luggage already at reception.',
        ],
        // A future booking that negotiated a rate below the rack rate.
        [
            'guest' => 'Priya Banerjee',
            'room_type' => 'Deluxe Double',
            'check_in' => '+3 days',
            'nights' => 3,
            'source' => ReservationSource::Booking,
            'status' => ReservationStatus::Confirmed,
            'nightly_rate' => '4200.00',
            'notes' => 'Corporate booking, invoice to company.',
        ],
        // A cancelled booking kept for history (status only; the
        // cancellation transition endpoint comes with the stay module).
        [
            'guest' => 'Meera Nair',
            'room_type' => 'Executive Suite',
            'check_in' => '+7 days',
            'nights' => 2,
            'source' => ReservationSource::Booking,
            'status' => ReservationStatus::Cancelled,
            'nightly_rate' => null,
            'notes' => 'Guest cancelled by phone; room released.',
        ],
        // A past booking: what the stay module will later mark completed.
        [
            'guest' => 'Rohan Mehta',
            'room_type' => 'Premium Balcony Room',
            'check_in' => '-5 days',
            'nights' => 4,
            'source' => ReservationSource::Booking,
            'status' => ReservationStatus::Confirmed,
            'nightly_rate' => null,
            'notes' => null,
        ],
    ];

    public function run(): void
    {
        $hotel = Hotel::query()->where('name', 'Sea Breeze Inn')->where('city', 'Kolkata')->firstOrFail();

        // The demo receptionist is the audit-trail author (FR-14), same as
        // the guest profiles. Guests still seed when HotelSeeder has not
        // run; reservations need the hotel, so they fail loudly instead.
        $receptionist = User::query()->where('email', HotelSeeder::RECEPTIONIST_EMAIL)->first();

        foreach (self::RESERVATIONS as $demo) {
            $guest = Guest::query()->where('hotel_id', $hotel->id)->where('full_name', $demo['guest'])->firstOrFail();
            $roomType = RoomType::query()->where('hotel_id', $hotel->id)->where('name', $demo['room_type'])->firstOrFail();

            $checkIn = Carbon::parse($demo['check_in'])->startOfDay();

            $reservation = Reservation::query()->firstOrCreate(
                ['hotel_id' => $hotel->id, 'guest_id' => $guest->id, 'check_in_date' => $checkIn->toDateString()],
                [
                    'room_type_id' => $roomType->id,
                    'check_out_date' => $checkIn->copy()->addDays($demo['nights'])->toDateString(),
                    'adults' => 2,
                    'children' => 0,
                    'source' => $demo['source'],
                    'status' => $demo['status'],
                    'nightly_rate' => $demo['nightly_rate'] ?? $roomType->base_rate,
                    'notes' => $demo['notes'],
                ],
            );

            // `created_by` is deliberately not fillable (stamped server-side
            // in the API flow); the seeder writes the audit trail explicitly.
            if (filled($receptionist?->uuid) && $reservation->created_by !== $receptionist->uuid) {
                $reservation->forceFill(['created_by' => $receptionist->uuid])->save();
            }
        }

        $confirmed = Reservation::query()->where('hotel_id', $hotel->id)->where('status', ReservationStatus::Confirmed->value)->count();

        $this->command->info(sprintf('%d reservations: %d confirmed, %d cancelled.', count(self::RESERVATIONS), $confirmed, count(self::RESERVATIONS) - $confirmed));
    }
}
