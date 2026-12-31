<?php

namespace Tests\Feature\Api\V1\Reservations;

use App\Domain\Guest\Models\Guest;
use App\Domain\Hotel\Models\Hotel;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Room\Models\RoomType;
use App\Domain\Staff\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A valid payload for the create endpoint: a guest and a category of
     * the given hotel (both references must belong to the caller's hotel)
     * and a stay window of two nights starting in three days.
     *
     * @return array<string, mixed>
     */
    private function validPayload(Hotel $hotel): array
    {
        $guest = Guest::factory()->create(['hotel_id' => $hotel->id]);
        $roomType = RoomType::factory()->create(['hotel_id' => $hotel->id, 'max_occupancy' => 3]);

        return [
            'guest_id' => $guest->id,
            'room_type_id' => $roomType->id,
            'check_in_date' => now()->addDays(3)->toDateString(),
            'check_out_date' => now()->addDays(5)->toDateString(),
            'adults' => 2,
        ];
    }

    public function test_list_requires_an_authenticated_token(): void
    {
        $this->getJson('/api/v1/reservations')->assertUnauthorized();
    }

    public function test_create_requires_an_authenticated_token(): void
    {
        $hotel = Hotel::factory()->create();

        $this->postJson('/api/v1/reservations', $this->validPayload($hotel))->assertUnauthorized();
    }

    public function test_front_office_roles_can_list_reservations(): void
    {
        foreach ([StaffRole::Administrator, StaffRole::Manager, StaffRole::Receptionist] as $role) {
            $user = User::factory()->role($role)->create();
            $reservation = Reservation::factory()->inHotel($user->hotel()->first())->create();

            $response = $this->actingAs($user, 'sanctum')
                ->getJson('/api/v1/reservations')
                ->assertOk()
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.uuid', $reservation->id)
                ->assertJsonPath('data.0.status', 'confirmed')
                ->assertJsonPath('data.0.source', 'booking')
                ->assertJsonPath('data.0.guest.full_name', $reservation->guest->full_name)
                ->assertJsonPath('data.0.room_type.name', $reservation->roomType->name);

            // The integer keys stay internal (decision D-7).
            $this->assertArrayNotHasKey('id', $response->json('data.0'));
        }
    }

    public function test_front_office_roles_can_create_reservations(): void
    {
        foreach ([StaffRole::Administrator, StaffRole::Manager, StaffRole::Receptionist] as $role) {
            $user = User::factory()->role($role)->create();
            $hotel = $user->hotel()->first();
            $payload = $this->validPayload($hotel);

            $response = $this->actingAs($user, 'sanctum')
                ->postJson('/api/v1/reservations', $payload)
                ->assertCreated()
                ->assertJsonPath('status', 'confirmed')
                ->assertJsonPath('source', 'booking')
                ->assertJsonPath('guest_uuid', $payload['guest_id'])
                ->assertJsonPath('room_type_uuid', $payload['room_type_id'])
                ->assertJsonPath('hotel_uuid', $hotel->id)
                ->assertJsonPath('adults', 2)
                ->assertJsonPath('children', 0)
                ->assertJsonPath('nights', 2)
                ->assertJsonPath('created_by_uuid', $user->uuid);

            // The nightly rate is snapshotted from the category's base_rate
            // when the request carries none (decision: exact decimal string).
            $roomType = RoomType::query()->findOrFail($payload['room_type_id']);
            $response->assertJsonPath('nightly_rate', $roomType->base_rate);

            $this->assertDatabaseHas('reservations', [
                'guest_id' => $payload['guest_id'],
                'room_type_id' => $payload['room_type_id'],
                'hotel_id' => $hotel->id,
                'status' => 'confirmed',
                'source' => 'booking',
            ]);
        }
    }

    public function test_department_staff_and_accountant_cannot_read_or_create(): void
    {
        foreach ([StaffRole::DepartmentStaff, StaffRole::Accountant] as $role) {
            $user = User::factory()->role($role)->create();
            $hotel = $user->hotel()->first();
            Reservation::factory()->inHotel($hotel)->create();

            $this->actingAs($user, 'sanctum')
                ->getJson('/api/v1/reservations')
                ->assertForbidden();

            $this->actingAs($user, 'sanctum')
                ->postJson('/api/v1/reservations', $this->validPayload($hotel))
                ->assertForbidden();
        }
    }

    public function test_unassigned_staff_cannot_read_or_create(): void
    {
        $user = User::factory()->state(['hotel_id' => null])->create();
        $hotel = Hotel::factory()->create();
        Reservation::factory()->inHotel($hotel)->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/reservations')
            ->assertForbidden();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/reservations', $this->validPayload($hotel))
            ->assertForbidden();
    }

    public function test_a_walk_in_can_be_recorded_with_an_explicit_rate(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $hotel = $user->hotel()->first();
        $payload = $this->validPayload($hotel);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/reservations', [
                ...$payload,
                'source' => 'walk_in',
                'status' => 'cancelled',
                'nightly_rate' => 5250.5,
                'notes' => 'Anniversary, quiet room requested.',
            ])
            ->assertCreated()
            ->assertJsonPath('source', 'walk_in')
            ->assertJsonPath('status', 'cancelled')
            ->assertJsonPath('nightly_rate', '5250.50')
            ->assertJsonPath('notes', 'Anniversary, quiet room requested.');
    }

    public function test_validation_rejects_missing_or_malformed_input(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $hotel = $user->hotel()->first();
        $payload = $this->validPayload($hotel);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/reservations', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['guest_id', 'room_type_id', 'check_in_date', 'check_out_date', 'adults']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/reservations', [
                ...$payload,
                'guest_id' => 'not-a-uuid',
                'adults' => 0,
                'children' => -1,
                'source' => 'telephone', // not a ReservationSource value
                'status' => 'checked_in', // not a ReservationStatus value
                'nightly_rate' => -1,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['guest_id', 'adults', 'children', 'source', 'status', 'nightly_rate']);

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_check_out_must_be_after_check_in(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $hotel = $user->hotel()->first();
        $payload = $this->validPayload($hotel);

        // Same-day checkout would be a zero-night stay.
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/reservations', [
                ...$payload,
                'check_out_date' => $payload['check_in_date'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['check_out_date']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/reservations', [
                ...$payload,
                'check_out_date' => now()->addDays(2)->toDateString(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['check_out_date']);
    }

    public function test_check_in_date_cannot_be_in_the_past(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $hotel = $user->hotel()->first();
        $payload = $this->validPayload($hotel);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/reservations', [
                ...$payload,
                'check_in_date' => now()->subDay()->toDateString(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['check_in_date']);
    }

    public function test_the_guest_must_belong_to_the_callers_hotel(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $payload = $this->validPayload($user->hotel()->first());

        $foreignGuest = Guest::factory()->create(); // another hotel's guest

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/reservations', [...$payload, 'guest_id' => $foreignGuest->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['guest_id']);

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_the_category_must_belong_to_the_callers_hotel(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $payload = $this->validPayload($user->hotel()->first());

        $foreignType = RoomType::factory()->create(); // another hotel's category

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/reservations', [...$payload, 'room_type_id' => $foreignType->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['room_type_id']);

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_occupancy_must_fit_the_category(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $hotel = $user->hotel()->first();
        $payload = $this->validPayload($hotel); // category sleeps 3

        // 2 adults + 2 children = 4 > 3.
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/reservations', [...$payload, 'children' => 2])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['adults']);

        // The boundary itself (2 + 1 = 3) is accepted.
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/reservations', [...$payload, 'children' => 1])
            ->assertCreated()
            ->assertJsonPath('adults', 2)
            ->assertJsonPath('children', 1);
    }

    public function test_list_is_scoped_to_the_callers_hotel(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        Reservation::factory()->inHotel($user->hotel()->first())->create();

        $otherHotel = Hotel::factory()->create();
        Reservation::factory()->inHotel($otherHotel)->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/reservations')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    public function test_list_filter_status_ignores_unknown_values(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $hotel = $user->hotel()->first();
        Reservation::factory()->inHotel($hotel)->create();
        Reservation::factory()->inHotel($hotel)->cancelled()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/reservations?filter[status]=confirmed')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.status', 'confirmed');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/reservations?filter[status]=teleported')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
    }

    public function test_list_filter_guest_and_room_type(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $hotel = $user->hotel()->first();

        $targetGuest = Guest::factory()->create(['hotel_id' => $hotel->id]);
        $targetType = RoomType::factory()->create(['hotel_id' => $hotel->id]);
        $otherType = RoomType::factory()->create(['hotel_id' => $hotel->id]);

        Reservation::factory()->inHotel($hotel)->create([
            'guest_id' => $targetGuest->id,
            'room_type_id' => $targetType->id,
        ]);
        Reservation::factory()->inHotel($hotel)->create([
            'room_type_id' => $otherType->id,
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/reservations?filter[guest]={$targetGuest->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.guest_uuid', $targetGuest->id);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/reservations?filter[room_type]={$targetType->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.room_type_uuid', $targetType->id);
    }

    public function test_list_is_ordered_by_soonest_arrival_first(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $hotel = $user->hotel()->first();

        $later = Reservation::factory()->inHotel($hotel)->create([
            'check_in_date' => now()->addDays(10)->toDateString(),
        ]);
        $sooner = Reservation::factory()->inHotel($hotel)->create([
            'check_in_date' => now()->addDays(2)->toDateString(),
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/reservations')
            ->assertOk()
            ->assertJsonPath('data.0.uuid', $sooner->id)
            ->assertJsonPath('data.1.uuid', $later->id);
    }

    public function test_per_page_is_clamped(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $hotel = $user->hotel()->first();
        Reservation::factory()->inHotel($hotel)->count(3)->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/reservations?per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonCount(1, 'data');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/reservations?per_page=5000')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100)
            ->assertJsonCount(3, 'data');
    }
}
