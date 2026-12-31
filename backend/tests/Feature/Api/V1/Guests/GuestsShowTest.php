<?php

namespace Tests\Feature\Api\V1\Guests;

use App\Domain\Guest\Models\Guest;
use App\Domain\Hotel\Models\Hotel;
use App\Domain\Staff\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestsShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_requires_an_authenticated_token(): void
    {
        $guest = Guest::factory()->create();

        $this->getJson("/api/v1/guests/{$guest->id}")->assertUnauthorized();
    }

    public function test_registry_roles_can_view_a_guest_of_their_hotel(): void
    {
        foreach ([StaffRole::Administrator, StaffRole::Manager, StaffRole::Receptionist] as $role) {
            $user = User::factory()->role($role)->create();
            $guest = Guest::factory()->withIdentityDocument()->create(['hotel_id' => $user->hotel_id]);

            $this->actingAs($user, 'sanctum')
                ->getJson("/api/v1/guests/{$guest->id}")
                ->assertOk()
                ->assertJsonPath('uuid', $guest->id)
                ->assertJsonPath('full_name', $guest->full_name)
                ->assertJsonPath('phone', $guest->phone)
                ->assertJsonPath('identity_document_type', 'Aadhaar')
                ->assertJsonPath('created_by_uuid', null);
        }
    }

    public function test_department_staff_and_accountant_cannot_view_guests(): void
    {
        foreach ([StaffRole::DepartmentStaff, StaffRole::Accountant] as $role) {
            $user = User::factory()->role($role)->create();
            $guest = Guest::factory()->create(['hotel_id' => $user->hotel_id]);

            $this->actingAs($user, 'sanctum')
                ->getJson("/api/v1/guests/{$guest->id}")
                ->assertForbidden();
        }
    }

    public function test_a_guest_of_another_hotel_is_not_found(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $guest = Guest::factory()->create(); // a guest of another hotel

        $this->assertNotSame($user->hotel_id, $guest->hotel_id);

        // Out-of-scope identifiers render as 404 so the endpoint does not
        // reveal which guests exist in other hotels.
        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/guests/{$guest->id}")
            ->assertNotFound();
    }

    public function test_an_unknown_guest_is_not_found(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/guests/00000000-0000-0000-0000-000000000000')
            ->assertNotFound();
    }

    public function test_a_staff_member_without_a_hotel_is_forbidden(): void
    {
        $user = User::factory()->state(['hotel_id' => null])->create();
        $guest = Guest::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/guests/{$guest->id}")
            ->assertForbidden();
    }
}
