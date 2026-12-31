<?php

namespace App\Domain\Room;

/**
 * Operational state of a physical room (FR-04). The list covers what the
 * front desk and housekeeping control today: a room is bookable
 * (`available`), between stays (`cleaning`), or out of inventory
 * (`maintenance`). Occupancy is deliberately absent from this enum —
 * whether a room currently houses a stay is derived from the stay module,
 * not stored on the room (assumption A-15).
 */
enum RoomStatus: string
{
    case Available = 'available';
    case Cleaning = 'cleaning';
    case Maintenance = 'maintenance';
}
