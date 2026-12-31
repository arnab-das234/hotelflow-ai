<?php

namespace Tests\Feature\Domain\Room;

use App\Domain\Hotel\Models\Hotel;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomType;
use App\Domain\Room\RoomStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomTest extends TestCase
{
    use RefreshDatabase;

    public function test_rooms_and_room_types_use_uuid_primary_keys(): void
    {
        $roomType = RoomType::factory()->create();
        $room = Room::factory()->create(['room_type_id' => $roomType->id, 'hotel_id' => $roomType->hotel_id]);

        foreach ([$roomType, $room] as $model) {
            $this->assertMatchesRegularExpression(
                '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
                $model->id,
            );
        }
    }

    public function test_a_room_belongs_to_its_hotel_and_category(): void
    {
        $hotel = Hotel::factory()->create();
        $roomType = RoomType::factory()->create(['hotel_id' => $hotel->id]);
        $room = Room::factory()->create(['hotel_id' => $hotel->id, 'room_type_id' => $roomType->id]);

        $this->assertTrue($room->hotel->is($hotel));
        $this->assertTrue($room->roomType->is($roomType));
        $this->assertTrue($roomType->hotel->is($hotel));
    }

    public function test_a_room_type_reports_its_rooms(): void
    {
        $roomType = RoomType::factory()->create();
        Room::factory()->count(2)->create(['hotel_id' => $roomType->hotel_id, 'room_type_id' => $roomType->id]);

        $this->assertSame(2, $roomType->rooms()->count());
    }

    public function test_status_is_cast_to_the_room_status_enum(): void
    {
        $room = Room::factory()->cleaning()->create();

        $this->assertInstanceOf(RoomStatus::class, $room->status);
        $this->assertSame(RoomStatus::Cleaning, $room->status);
        $this->assertSame('cleaning', $room->status->value);

        $room->status = RoomStatus::Maintenance;
        $room->save();

        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'status' => 'maintenance']);
    }

    public function test_base_rate_is_cast_to_an_exact_decimal_string(): void
    {
        $roomType = RoomType::factory()->create(['base_rate' => 4500]);

        // Money is never a float (decision D-5): the cast keeps two places
        // as a string so no binary rounding can occur.
        $this->assertSame('4500.00', $roomType->base_rate);
    }

    public function test_max_occupancy_is_cast_to_an_integer(): void
    {
        $roomType = RoomType::factory()->create(['max_occupancy' => 3]);

        $this->assertSame(3, $roomType->max_occupancy);
    }

    public function test_is_active_is_cast_to_a_boolean(): void
    {
        $roomType = RoomType::factory()->inactive()->create();

        $this->assertFalse($roomType->is_active);
    }
}
