<?php

namespace Database\Seeders;

use App\Domain\Hotel\Models\Hotel;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomType;
use App\Domain\Room\RoomStatus;
use Illuminate\Database\Seeder;

/**
 * Demo room inventory for the seeded hotel (FR-04): five room categories and
 * 34 physical rooms across four floors, in a shape a small Indian property
 * would actually have. Rates are nightly rack rates in INR — the fallback a
 * reservation will price at until tariff plans (FR-01) supersede them
 * (assumption A-14).
 *
 * The inventory is fully deterministic (no faker) so documentation and
 * examples can reference exact room numbers. A few rooms deliberately start
 * in non-`available` states so the dashboard lists (filter[status]) and the
 * future housekeeping board have something to show.
 *
 * Re-runnable: `firstOrCreate` on the per-hotel unique keys `(hotel_id, name)`
 * and `(hotel_id, room_number)`.
 */
class RoomInventorySeeder extends Seeder
{
    /**
     * Rooms currently between stays (housekeeping state, FR-04).
     */
    private const CLEANING_ROOMS = ['306', '402'];

    /**
     * Rooms out of inventory for maintenance (FR-04).
     */
    private const MAINTENANCE_ROOMS = ['404'];

    /**
     * Each category with the floor ranges of its physical rooms as
     * [first room, last room, floor label] triples. Room numbers run x01..x10
     * per floor, so 305-310 reads "rooms 5 to 10 on floor 3".
     * `base_rate` is written as a string so the value reaches the
     * numeric(14,2) column exactly (decision D-5).
     *
     * @var list<array{name: string, description: string, max_occupancy: int, base_rate: string, floors: list<array{int, int, string}>}>
     */
    private const ROOM_TYPES = [
        [
            'name' => 'Standard Twin',
            'description' => 'Two single beds, work desk and garden-facing windows. Breakfast for two included.',
            'max_occupancy' => 2,
            'base_rate' => '3200.00',
            'floors' => [[101, 106, '1'], [201, 206, '2']],
        ],
        [
            'name' => 'Deluxe Double',
            'description' => 'King bed, city view, tea maker and minibar. Breakfast for two included.',
            'max_occupancy' => 2,
            'base_rate' => '4500.00',
            'floors' => [[107, 110, '1'], [207, 210, '2']],
        ],
        [
            'name' => 'Premium Balcony Room',
            'description' => 'King bed with a private balcony overlooking Marine Drive. Breakfast for two included.',
            'max_occupancy' => 3,
            'base_rate' => '6800.00',
            'floors' => [[305, 310, '3']],
        ],
        [
            'name' => 'Family Room',
            'description' => 'One king bed and two single beds, connecting-door ready. Breakfast for four included.',
            'max_occupancy' => 4,
            'base_rate' => '7500.00',
            'floors' => [[311, 314, '3']],
        ],
        [
            'name' => 'Executive Suite',
            'description' => 'Separate living room, king bed, bathtub and lounge access. Breakfast for two included.',
            'max_occupancy' => 2,
            'base_rate' => '9500.00',
            'floors' => [[401, 404, '4']],
        ],
    ];

    public function run(): void
    {
        $hotel = Hotel::query()->where('name', 'Sea Breeze Inn')->where('city', 'Kolkata')->firstOrFail();

        $roomTotal = 0;
        $statusCounts = [
            RoomStatus::Available->value => 0,
            RoomStatus::Cleaning->value => 0,
            RoomStatus::Maintenance->value => 0,
        ];

        foreach (self::ROOM_TYPES as $category) {
            $roomType = RoomType::query()->firstOrCreate(
                ['hotel_id' => $hotel->id, 'name' => $category['name']],
                [
                    'description' => $category['description'],
                    'max_occupancy' => $category['max_occupancy'],
                    'base_rate' => $category['base_rate'],
                    'is_active' => true,
                ],
            );

            $rooms = [];
            foreach ($category['floors'] as [$from, $to, $floor]) {
                $rooms = [...$rooms, ...$this->roomsOnFloor($from, $to, $floor)];
            }

            foreach ($rooms as ['number' => $number, 'floor' => $floor]) {
                $room = Room::query()->firstOrCreate(
                    ['hotel_id' => $hotel->id, 'room_number' => $number],
                    [
                        'room_type_id' => $roomType->id,
                        'floor' => $floor,
                        'status' => $this->statusFor($number),
                    ],
                );
                $roomTotal++;
                $statusCounts[$room->status->value]++;
            }

            $this->command->info(sprintf(
                '%-22s %2d rooms  INR %s/night  floors %s',
                $roomType->name,
                count($rooms),
                $roomType->base_rate,
                implode('/', array_values(array_unique(array_column($rooms, 'floor')))),
            ));
        }

        $this->command->info(sprintf(
            'Total %d rooms: %d available, %d cleaning, %d maintenance.',
            $roomTotal,
            $statusCounts[RoomStatus::Available->value],
            $statusCounts[RoomStatus::Cleaning->value],
            $statusCounts[RoomStatus::Maintenance->value],
        ));
    }

    /**
     * The physical rooms $from..$to all sit on one floor.
     *
     * @return list<array{number: string, floor: string}>
     */
    private function roomsOnFloor(int $from, int $to, string $floor): array
    {
        return array_map(
            fn (int $number): array => ['number' => (string) $number, 'floor' => $floor],
            range($from, $to),
        );
    }

    /**
     * The demo operational state of a room: mostly available, with a fixed
     * few between stays or blocked for maintenance (see the consts above).
     */
    private function statusFor(string $roomNumber): RoomStatus
    {
        if (in_array($roomNumber, self::MAINTENANCE_ROOMS, true)) {
            return RoomStatus::Maintenance;
        }

        if (in_array($roomNumber, self::CLEANING_ROOMS, true)) {
            return RoomStatus::Cleaning;
        }

        return RoomStatus::Available;
    }
}
