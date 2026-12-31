<?php

namespace Tests\Feature\Domain\Reservation;

use App\Domain\Hotel\Models\Hotel;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\ReservationSource;
use App\Domain\Reservation\ReservationStatus;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_primary_key_is_an_external_uuid(): void
    {
        $reservation = Reservation::factory()->create();

        $this->assertNotNull($reservation->id);
        $this->assertTrue(Str::isUuid((string) $reservation->id));
    }

    public function test_guest_room_type_and_hotel_relations_share_one_hotel(): void
    {
        $hotel = Hotel::factory()->create();
        $reservation = Reservation::factory()->inHotel($hotel)->create();

        $this->assertSame($hotel->id, $reservation->hotel_id);
        $this->assertSame($hotel->id, $reservation->guest->hotel_id);
        $this->assertSame($hotel->id, $reservation->roomType->hotel_id);
        $this->assertTrue($reservation->guest()->exists());
        $this->assertTrue($reservation->roomType()->exists());
        $this->assertTrue($reservation->hotel()->is($hotel));
    }

    public function test_creator_relation_uses_the_external_uuid(): void
    {
        $hotel = Hotel::factory()->create();
        $user = User::factory()->create(['hotel_id' => $hotel->id]);

        $reservation = Reservation::factory()->inHotel($hotel)->make();
        // Not fillable by design — set explicitly like the controller does.
        $reservation->created_by = $user->uuid;
        $reservation->save();

        $this->assertTrue($reservation->creator()->is($user));
    }

    public function test_status_and_source_cast_to_enums(): void
    {
        $reservation = Reservation::factory()->create();

        $this->assertSame(ReservationStatus::Confirmed, $reservation->status);
        $this->assertSame(ReservationSource::Booking, $reservation->source);

        $cancelled = Reservation::factory()->cancelled()->walkIn()->create();

        $this->assertSame(ReservationStatus::Cancelled, $cancelled->status);
        $this->assertSame(ReservationSource::WalkIn, $cancelled->source);
        $this->assertSame('cancelled', $cancelled->getRawOriginal('status'));
    }

    public function test_dates_occupancy_and_money_are_cast_exactly(): void
    {
        $reservation = Reservation::factory()->create([
            'check_in_date' => '2026-02-10',
            'check_out_date' => '2026-02-13',
            'adults' => 2,
            'children' => 1,
            'nightly_rate' => 4500,
        ]);

        // Dates hydrate to Carbon and serialize to the calendar day only.
        $this->assertSame('2026-02-10', $reservation->check_in_date->toDateString());
        $this->assertSame('2026-02-13', $reservation->check_out_date->toDateString());
        $this->assertSame(2, $reservation->adults);
        $this->assertSame(1, $reservation->children);
        // Money is an exact string, never a float (decision D-5).
        $this->assertSame('4500.00', $reservation->nightly_rate);
    }

    public function test_nights_counts_the_stay_window(): void
    {
        $reservation = Reservation::factory()->create([
            'check_in_date' => '2026-02-10',
            'check_out_date' => '2026-02-13',
        ]);

        $this->assertSame(3, $reservation->nights());
    }

    public function test_the_factory_never_pairs_a_guest_and_category_across_hotels(): void
    {
        // The database-level guarantee: both foreign keys are scoped to the
        // reservation's hotel_id column, and the factory + API layer never
        // build a reservation across hotels. This test pins the factory
        // pairing so a future refactor cannot silently break it.
        $hotel = Hotel::factory()->create();
        $reservation = Reservation::factory()->inHotel($hotel)->create();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'hotel_id' => $hotel->id,
            'guest_id' => $reservation->guest_id,
            'room_type_id' => $reservation->room_type_id,
        ]);

        $this->assertDatabaseHas('guests', ['id' => $reservation->guest_id, 'hotel_id' => $hotel->id]);
        $this->assertDatabaseHas('room_types', ['id' => $reservation->room_type_id, 'hotel_id' => $hotel->id]);
    }

    public function test_guest_deletion_is_blocked_while_reservations_reference_it(): void
    {
        $hotel = Hotel::factory()->create();
        $reservation = Reservation::factory()->inHotel($hotel)->create();

        // Reservations keep history; the guest foreign key is restrictive
        // (no nullOnDelete — a reservation without its guest is not a
        // meaningful record), so deleting a guest who still has bookings
        // must fail loudly instead of orphaning the history.
        $this->expectException(QueryException::class);

        $reservation->guest->delete();
    }

    public function test_creator_deletion_keeps_the_audit_row(): void
    {
        $hotel = Hotel::factory()->create();
        $user = User::factory()->create(['hotel_id' => $hotel->id]);

        $reservation = Reservation::factory()->inHotel($hotel)->make();
        $reservation->created_by = $user->uuid;
        $reservation->save();

        $user->delete();

        $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'created_by' => null]);
    }
}
