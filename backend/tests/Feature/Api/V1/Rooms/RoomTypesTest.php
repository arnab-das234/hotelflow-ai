<?php

namespace Tests\Feature\Api\V1\Rooms;

use App\Domain\Hotel\Models\Hotel;
use App\Domain\Room\Models\RoomType;
use App\Domain\Staff\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomTypesTest extends TestCase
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
            'name' => 'Deluxe Double',
            'description' => 'Double bed, city view, 28 m2.',
            'max_occupancy' => 2,
            'base_rate' => '4500.00',
            'is_active' => true,
        ];
    }

    public function test_list_requires_an_authenticated_token(): void
    {
        $this->getJson('/api/v1/room-types')->assertUnauthorized();
    }

    public function test_create_requires_an_authenticated_token(): void
    {
        $this->postJson('/api/v1/room-types', $this->validPayload())->assertUnauthorized();
    }

    public function test_reader_roles_can_list_room_types(): void
    {
        foreach ([StaffRole::Administrator, StaffRole::Manager, StaffRole::Receptionist] as $role) {
            $user = User::factory()->role($role)->create();
            $roomType = RoomType::factory()->create(['hotel_id' => $user->hotel_id]);

            $this->actingAs($user, 'sanctum')
                ->getJson('/api/v1/room-types')
                ->assertOk()
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.uuid', $roomType->id)
                ->assertJsonPath('data.0.name', $roomType->name)
                ->assertJsonPath('data.0.is_active', true);
        }
    }

    public function test_department_staff_and_accountant_cannot_read_or_create(): void
    {
        foreach ([StaffRole::DepartmentStaff, StaffRole::Accountant] as $role) {
            $user = User::factory()->role($role)->create();
            RoomType::factory()->create(['hotel_id' => $user->hotel_id]);

            $this->actingAs($user, 'sanctum')
                ->getJson('/api/v1/room-types')
                ->assertForbidden();

            $this->actingAs($user, 'sanctum')
                ->postJson('/api/v1/room-types', $this->validPayload())
                ->assertForbidden();
        }
    }

    public function test_configuration_roles_can_create_room_types(): void
    {
        foreach ([StaffRole::Administrator, StaffRole::Manager] as $role) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user, 'sanctum')
                ->postJson('/api/v1/room-types', $this->validPayload())
                ->assertCreated()
                ->assertJsonPath('name', 'Deluxe Double')
                ->assertJsonPath('max_occupancy', 2)
                ->assertJsonPath('base_rate', '4500.00')
                ->assertJsonPath('is_active', true)
                ->assertJsonPath('hotel_uuid', $user->hotel_id);

            $this->assertDatabaseHas('room_types', [
                'hotel_id' => $user->hotel_id,
                'name' => 'Deluxe Double',
                'max_occupancy' => 2,
            ]);
        }
    }

    public function test_receptionist_cannot_create_room_types(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/room-types', $this->validPayload())
            ->assertForbidden();
    }

    public function test_is_active_defaults_to_true_when_omitted(): void
    {
        $user = User::factory()->role(StaffRole::Administrator)->create();

        $payload = $this->validPayload();
        unset($payload['is_active']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/room-types', $payload)
            ->assertCreated()
            ->assertJsonPath('is_active', true);
    }

    public function test_a_staff_member_without_a_hotel_is_forbidden(): void
    {
        $user = User::factory()->state(['hotel_id' => null])->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/room-types')
            ->assertForbidden();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/room-types', $this->validPayload())
            ->assertForbidden();
    }

    public function test_create_validates_the_payload(): void
    {
        $user = User::factory()->role(StaffRole::Administrator)->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/room-types', [
                'name' => '',
                'max_occupancy' => 0,
                'base_rate' => -1,
                'description' => str_repeat('A', 2001), // cap is 2000
            ])
            ->assertInvalid(['name', 'max_occupancy', 'base_rate', 'description']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/room-types', ['name' => str_repeat('A', 121)])
            ->assertInvalid('name'); // column allows 120
    }

    public function test_category_names_are_unique_per_hotel(): void
    {
        $user = User::factory()->role(StaffRole::Administrator)->create();
        RoomType::factory()->create(['hotel_id' => $user->hotel_id, 'name' => 'Deluxe Double']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/room-types', $this->validPayload())
            ->assertInvalid('name');

        // The same name in another hotel is a different category.
        $otherHotelAdmin = User::factory()->role(StaffRole::Administrator)->create();

        $this->assertNotSame($user->hotel_id, $otherHotelAdmin->hotel_id);

        $this->actingAs($otherHotelAdmin, 'sanctum')
            ->postJson('/api/v1/room-types', $this->validPayload())
            ->assertCreated();
    }

    public function test_a_created_room_type_lands_in_the_callers_hotel(): void
    {
        $user = User::factory()->role(StaffRole::Manager)->create();
        $secondHotel = Hotel::factory()->create();

        $this->assertNotSame($user->hotel_id, $secondHotel->id);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/room-types', $this->validPayload())
            ->assertCreated();

        $this->assertDatabaseHas('room_types', [
            'name' => 'Deluxe Double',
            'hotel_id' => $user->hotel_id,
        ]);
        $this->assertDatabaseMissing('room_types', [
            'name' => 'Deluxe Double',
            'hotel_id' => $secondHotel->id,
        ]);
    }

    public function test_the_list_serves_only_the_callers_hotel(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $mine = RoomType::factory()->count(2)->create(['hotel_id' => $user->hotel_id]);
        RoomType::factory()->create(); // a category of another hotel

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/room-types')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->assertEqualsCanonicalizing(
            [$mine->first()->id, $mine->last()->id],
            collect($response->json('data'))->pluck('uuid')->all(),
        );
    }

    public function test_the_list_is_paginated(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        RoomType::factory()->count(3)->create(['hotel_id' => $user->hotel_id]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/room-types?per_page=2')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonCount(2, 'data');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/room-types')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }
}
