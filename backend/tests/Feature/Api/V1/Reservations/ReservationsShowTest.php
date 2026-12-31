<?php

namespace Tests\Feature\Api\V1\Reservations;

use App\Domain\Hotel\Models\Hotel;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Staff\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationsShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_requires_an_authenticated_token(): void
    {
        $this->getJson('/api/v1/reservations/00000000-0000-0000-0000-000000000000')->assertUnauthorized();
    }

    public function test_front_office_roles_can_view_a_reservation(): void
    {
        foreach ([StaffRole::Administrator, StaffRole::Manager, StaffRole::Receptionist] as $role) {
            $user = User::factory()->role($role)->create();
            $reservation = Reservation::factory()->inHotel($user->hotel()->first())->create();

            $response = $this->actingAs($user, 'sanctum')
                ->getJson("/api/v1/reservations/{$reservation->id}")
                ->assertOk()
                ->assertJsonPath('uuid', $reservation->id)
                ->assertJsonPath('status', 'confirmed')
                ->assertJsonPath('guest.full_name', $reservation->guest->full_name)
                ->assertJsonPath('room_type.name', $reservation->roomType->name);

            $this->assertGreaterThan(0, $response->json('nights'));
        }
    }

    public function test_department_staff_and_accountant_cannot_view(): void
    {
        foreach ([StaffRole::DepartmentStaff, StaffRole::Accountant] as $role) {
            $user = User::factory()->role($role)->create();
            $reservation = Reservation::factory()->inHotel($user->hotel()->first())->create();

            $this->actingAs($user, 'sanctum')
                ->getJson("/api/v1/reservations/{$reservation->id}")
                ->assertForbidden();
        }
    }

    public function test_an_unknown_reservation_renders_404(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/reservations/00000000-0000-0000-0000-000000000000')
            ->assertNotFound();
    }

    public function test_a_reservation_of_another_hotel_renders_404(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();

        $otherHotel = Hotel::factory()->create();
        $reservation = Reservation::factory()->inHotel($otherHotel)->create();

        // Out-of-scope identifiers do not reveal existence.
        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/reservations/{$reservation->id}")
            ->assertNotFound();
    }

    public function test_an_unassigned_account_renders_403(): void
    {
        $user = User::factory()->state(['hotel_id' => null])->create();
        $hotel = Hotel::factory()->create();
        $reservation = Reservation::factory()->inHotel($hotel)->create();

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/reservations/{$reservation->id}")
            ->assertForbidden();
    }
}
