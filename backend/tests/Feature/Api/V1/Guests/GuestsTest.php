<?php

namespace Tests\Feature\Api\V1\Guests;

use App\Domain\Guest\Models\Guest;
use App\Domain\Hotel\Models\Hotel;
use App\Domain\Staff\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A valid payload for the create endpoint. Tests send it whole or pick
     * single fields from it.
     *
     * @return array<string, mixed>
     */
    private function validPayload(): array
    {
        return [
            'full_name' => 'Ananya Sharma',
            'phone' => '+91 98765 43210',
            'email' => 'ananya.sharma@example.in',
            'whatsapp_number' => '+91 98765 43210',
            'whatsapp_consent' => true,
            'identity_document_type' => 'Aadhaar',
            'identity_document_reference' => '1234567890123456',
        ];
    }

    public function test_list_requires_an_authenticated_token(): void
    {
        $this->getJson('/api/v1/guests')->assertUnauthorized();
    }

    public function test_create_requires_an_authenticated_token(): void
    {
        $this->postJson('/api/v1/guests', $this->validPayload())->assertUnauthorized();
    }

    public function test_registry_roles_can_list_guests(): void
    {
        foreach ([StaffRole::Administrator, StaffRole::Manager, StaffRole::Receptionist] as $role) {
            $user = User::factory()->role($role)->create();
            $guest = Guest::factory()->create(['hotel_id' => $user->hotel_id]);

            $this->actingAs($user, 'sanctum')
                ->getJson('/api/v1/guests')
                ->assertOk()
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.uuid', $guest->id)
                ->assertJsonPath('data.0.full_name', $guest->full_name);
        }
    }

    public function test_department_staff_and_accountant_cannot_list_guests(): void
    {
        foreach ([StaffRole::DepartmentStaff, StaffRole::Accountant] as $role) {
            $user = User::factory()->role($role)->create();
            Guest::factory()->create(['hotel_id' => $user->hotel_id]);

            $this->actingAs($user, 'sanctum')
                ->getJson('/api/v1/guests')
                ->assertForbidden();

            $this->actingAs($user, 'sanctum')
                ->postJson('/api/v1/guests', $this->validPayload())
                ->assertForbidden();
        }
    }

    public function test_registry_roles_can_create_guests(): void
    {
        foreach ([StaffRole::Administrator, StaffRole::Manager, StaffRole::Receptionist] as $role) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user, 'sanctum')
                ->postJson('/api/v1/guests', $this->validPayload())
                ->assertCreated()
                ->assertJsonPath('full_name', 'Ananya Sharma')
                ->assertJsonPath('phone', '+91 98765 43210')
                ->assertJsonPath('whatsapp_consent', true)
                ->assertJsonPath('created_by_uuid', $user->uuid);

            $this->assertDatabaseHas('guests', [
                'hotel_id' => $user->hotel_id,
                'full_name' => 'Ananya Sharma',
                'identity_document_type' => 'Aadhaar',
                'whatsapp_consent' => true,
                'created_by' => $user->uuid,
            ]);
        }
    }

    public function test_a_staff_member_without_a_hotel_is_forbidden(): void
    {
        $user = User::factory()->state(['hotel_id' => null])->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/guests')
            ->assertForbidden();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/guests', $this->validPayload())
            ->assertForbidden();
    }

    public function test_create_validates_the_payload(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/guests', [
                'full_name' => '',
                'phone' => 'not-a-phone',
                'email' => 'not-an-email',
                'identity_document_type' => str_repeat('A', 33), // column allows 32
                'identity_document_reference' => str_repeat('9', 65), // column allows 64
            ])
            ->assertInvalid(['full_name', 'phone', 'email', 'identity_document_type', 'identity_document_reference']);
    }

    public function test_a_created_guest_lands_in_the_callers_hotel(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $secondHotel = Hotel::factory()->create();

        $this->assertNotSame($user->hotel_id, $secondHotel->id);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/guests', $this->validPayload())
            ->assertCreated();

        $this->assertDatabaseHas('guests', [
            'full_name' => 'Ananya Sharma',
            'hotel_id' => $user->hotel_id,
        ]);
        $this->assertDatabaseMissing('guests', [
            'full_name' => 'Ananya Sharma',
            'hotel_id' => $secondHotel->id,
        ]);
    }

    public function test_the_list_serves_only_the_callers_hotel(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $mine = Guest::factory()->count(2)->create(['hotel_id' => $user->hotel_id]);
        Guest::factory()->create(); // a guest of another hotel

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/guests')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        // Both entries are the caller's own guests, in either order.
        $this->assertEqualsCanonicalizing(
            [$mine->first()->id, $mine->last()->id],
            collect($response->json('data'))->pluck('uuid')->all(),
        );
    }

    public function test_the_list_supports_the_returning_guest_search(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        Guest::factory()->create([
            'hotel_id' => $user->hotel_id,
            'full_name' => 'Ananya Sharma',
            'phone' => '+91 98765 43210',
        ]);
        Guest::factory()->create([
            'hotel_id' => $user->hotel_id,
            'full_name' => 'Rohan Mehta',
            'phone' => '+91 90000 11111',
        ]);

        // Case-insensitive partial match on name and phone (FR-02 returning
        // guest lookup).
        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/guests?'.http_build_query(['filter' => ['search' => 'ananya']]))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.full_name', 'Ananya Sharma');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/guests?'.http_build_query(['filter' => ['search' => '90000']]))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.full_name', 'Rohan Mehta');
    }

    public function test_the_list_is_paginated(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        Guest::factory()->count(3)->create(['hotel_id' => $user->hotel_id]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/guests?per_page=2')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonCount(2, 'data');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/guests')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_whatsapp_consent_is_stamped_with_a_timestamp(): void
    {
        $user = User::factory()->role(StaffRole::Manager)->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/guests', $this->validPayload())
            ->assertCreated();

        $this->assertDatabaseHas('guests', [
            'full_name' => 'Ananya Sharma',
            'whatsapp_consent' => true,
        ]);

        $consenting = Guest::where('full_name', 'Ananya Sharma')->firstOrFail();
        $this->assertNotNull($consenting->whatsapp_consent_at);

        // Without the consent flag the timestamp stays empty.
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/guests', ['full_name' => 'Rohan Mehta', 'phone' => '+91 90000 22222'])
            ->assertCreated();

        $without = Guest::where('full_name', 'Rohan Mehta')->firstOrFail();
        $this->assertFalse($without->whatsapp_consent);
        $this->assertNull($without->whatsapp_consent_at);
    }

    public function test_created_by_cannot_be_spoofed_through_the_payload(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/guests', $this->validPayload() + ['created_by' => 'not-even-a-uuid'])
            ->assertCreated();

        $this->assertDatabaseHas('guests', [
            'full_name' => 'Ananya Sharma',
            'created_by' => $user->uuid,
        ]);
    }
}
