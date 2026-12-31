<?php

namespace Tests\Feature\Api\V1\Rooms;

use App\Domain\Hotel\Models\Hotel;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomType;
use App\Domain\Room\RoomStatus;
use App\Domain\Staff\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A valid payload for the create endpoint, referencing a room type of
     * the given hotel (the reference must belong to the caller's hotel).
     *
     * @return array<string, mixed>
     */
    private function validPayload(Hotel $hotel): array
    {
        $roomType = RoomType::factory()->create(['hotel_id' => $hotel->id]);

        return [
            'room_type_id' => $roomType->id,
            'room_number' => '101',
            'floor' => '1',
        ];
    }

    public function test_list_requires_an_authenticated_token(): void
    {
        $this->getJson('/api/v1/rooms')->assertUnauthorized();
    }

    public function test_create_requires_an_authenticated_token(): void
    {
        $hotel = Hotel::factory()->create();

        $this->postJson('/api/v1/rooms', $this->validPayload($hotel))->assertUnauthorized();
    }

    public function test_reader_roles_can_list_rooms(): void
    {
        foreach ([StaffRole::Administrator, StaffRole::Manager, StaffRole::Receptionist] as $role) {
            $user = User::factory()->role($role)->create();
            $room = Room::factory()->inHotel($user->hotel()->first())->create(['room_number' => '101']);

            $this->actingAs($user, 'sanctum')
                ->getJson('/api/v1/rooms')
                ->assertOk()
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.uuid', $room->id)
                ->assertJsonPath('data.0.room_number', '101')
                ->assertJsonPath('data.0.status', 'available');
        }
    }

    public function test_department_staff_and_accountant_cannot_read_or_create(): void
    {
        foreach ([StaffRole::DepartmentStaff, StaffRole::Accountant] as $role) {
            $user = User::factory()->role($role)->create();
            $hotel = $user->hotel()->first();
            Room::factory()->inHotel($hotel)->create();

            $this->actingAs($user, 'sanctum')
                ->getJson('/api/v1/rooms')
                ->assertForbidden();

            $this->actingAs($user, 'sanctum')
                ->postJson('/api/v1/rooms', $this->validPayload($hotel))
                ->assertForbidden();
        }
    }

    public function test_configuration_roles_can_create_rooms(): void
    {
        foreach ([StaffRole::Administrator, StaffRole::Manager] as $role) {
            $user = User::factory()->role($role)->create();
            $hotel = $user->hotel()->first();

            $this->actingAs($user, 'sanctum')
                ->postJson('/api/v1/rooms', $this->validPayload($hotel))
                ->assertCreated()
                ->assertJsonPath('room_number', '101')
                ->assertJsonPath('floor', '1')
                ->assertJsonPath('status', 'available')
                ->assertJsonPath('hotel_uuid', $user->hotel_id);

            $this->assertDatabaseHas('rooms', [
                'hotel_id' => $user->hotel_id,
                'room_number' => '101',
            ]);
        }
    }

    public function test_receptionist_cannot_create_rooms(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/rooms', $this->validPayload($user->hotel()->first()))
            ->assertForbidden();
    }

    public function test_a_staff_member_without_a_hotel_is_forbidden(): void
    {
        $user = User::factory()->state(['hotel_id' => null])->create();
        $hotel = Hotel::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/rooms')
            ->assertForbidden();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/rooms', $this->validPayload($hotel))
            ->assertForbidden();
    }

    public function test_create_validates_the_payload(): void
    {
        $user = User::factory()->role(StaffRole::Administrator)->create();
        $hotel = $user->hotel()->first();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/rooms', [
                'room_type_id' => 'not-a-uuid',
                'room_number' => '',
                'status' => 'blocked', // not a RoomStatus value
                'floor' => str_repeat('A', 33), // column allows 32
            ])
            ->assertInvalid(['room_type_id', 'room_number', 'status', 'floor']);
    }

    public function test_the_room_type_must_belong_to_the_callers_hotel(): void
    {
        $user = User::factory()->role(StaffRole::Administrator)->create();
        $foreignType = RoomType::factory()->create(); // another hotel's category

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/rooms', [
                'room_type_id' => $foreignType->id,
                'room_number' => '101',
            ])
            ->assertInvalid('room_type_id');

        $this->assertDatabaseMissing('rooms', ['room_number' => '101']);
    }

    public function test_room_numbers_are_unique_per_hotel(): void
    {
        $user = User::factory()->role(StaffRole::Administrator)->create();
        $hotel = $user->hotel()->first();
        Room::factory()->inHotel($hotel)->create(['room_number' => '101']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/rooms', $this->validPayload($hotel))
            ->assertInvalid('room_number');

        // The same label in another hotel is a different physical room.
        $otherAdmin = User::factory()->role(StaffRole::Administrator)->create();

        $this->assertNotSame($hotel->id, $otherAdmin->hotel_id);

        $this->actingAs($otherAdmin, 'sanctum')
            ->postJson('/api/v1/rooms', $this->validPayload($otherAdmin->hotel()->first()))
            ->assertCreated();
    }

    public function test_a_created_room_lands_in_the_callers_hotel(): void
    {
        $user = User::factory()->role(StaffRole::Manager)->create();
        $secondHotel = Hotel::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/rooms', $this->validPayload($user->hotel()->first()))
            ->assertCreated();

        $this->assertDatabaseHas('rooms', [
            'room_number' => '101',
            'hotel_id' => $user->hotel_id,
        ]);
        $this->assertDatabaseMissing('rooms', [
            'room_number' => '101',
            'hotel_id' => $secondHotel->id,
        ]);
    }

    public function test_the_list_serves_only_the_callers_hotel(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $hotel = $user->hotel()->first();
        $mine = Room::factory()->inHotel($hotel)->count(2)->create();
        Room::factory()->create(); // a room of another hotel

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/rooms')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->assertEqualsCanonicalizing(
            [$mine->first()->id, $mine->last()->id],
            collect($response->json('data'))->pluck('uuid')->all(),
        );
    }

    public function test_the_list_filters_by_status(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $hotel = $user->hotel()->first();
        Room::factory()->inHotel($hotel)->create(['room_number' => '101']);
        Room::factory()->inHotel($hotel)->cleaning()->create(['room_number' => '102']);
        Room::factory()->inHotel($hotel)->underMaintenance()->create(['room_number' => '103']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/rooms?'.http_build_query(['filter' => ['status' => 'cleaning']]))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.room_number', '102');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/rooms?'.http_build_query(['filter' => ['status' => 'maintenance']]))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.room_number', '103');

        // Unknown status values are ignored, not errors: the filter simply
        // does not narrow the list.
        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/rooms?'.http_build_query(['filter' => ['status' => 'nonsense']]))
            ->assertOk()
            ->assertJsonPath('meta.total', 3);
    }

    public function test_the_list_filters_by_room_type(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        $hotel = $user->hotel()->first();
        $deluxe = RoomType::factory()->create(['hotel_id' => $hotel->id, 'name' => 'Deluxe Double']);
        $suite = RoomType::factory()->create(['hotel_id' => $hotel->id, 'name' => 'Executive Suite']);
        Room::factory()->create(['hotel_id' => $hotel->id, 'room_type_id' => $deluxe->id, 'room_number' => '101']);
        Room::factory()->create(['hotel_id' => $hotel->id, 'room_type_id' => $suite->id, 'room_number' => '201']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/rooms?'.http_build_query(['filter' => ['room_type' => $suite->id]]))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.room_number', '201')
            ->assertJsonPath('data.0.room_type_uuid', $suite->id);
    }

    public function test_the_list_is_paginated(): void
    {
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        Room::factory()->inHotel($user->hotel()->first())->count(3)->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/rooms?per_page=2')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonCount(2, 'data');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/rooms')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_the_status_cannot_be_spoofed_into_an_unknown_value(): void
    {
        $user = User::factory()->role(StaffRole::Administrator)->create();
        $hotel = $user->hotel()->first();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/rooms', $this->validPayload($hotel) + ['status' => 'demolished'])
            ->assertInvalid('status');

        // A known state is accepted on creation.
        $payload = $this->validPayload($hotel);
        $payload['room_number'] = '102';

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/rooms', $payload + ['status' => RoomStatus::Maintenance->value])
            ->assertCreated()
            ->assertJsonPath('status', 'maintenance');
    }
}
