<?php

namespace App\Policies;

use App\Domain\Room\Models\Room;
use App\Domain\Staff\StaffRole;
use App\Models\User;

/**
 * Authorization for physical rooms (FR-04 groundwork). Reading the room
 * inventory is front-desk domain: administrators, managers and receptionists
 * (docs/prd.md role table — "Receptionist: ... assign rooms"). Changing the
 * inventory setup is hotel-configuration work: administrators and managers,
 * matching HotelPolicy::update. Department staff and the accountant use
 * neither. Discovered automatically by name convention for
 * App\Domain\Room\Models\Room.
 */
class RoomPolicy
{
    /**
     * Roles allowed to read the room inventory.
     *
     * @var list<StaffRole>
     */
    private const READER_ROLES = [
        StaffRole::Administrator,
        StaffRole::Manager,
        StaffRole::Receptionist,
    ];

    /**
     * Roles allowed to change the inventory setup, matching the hotel
     * configuration roles (HotelPolicy::update).
     *
     * @var list<StaffRole>
     */
    private const CONFIGURATION_ROLES = [
        StaffRole::Administrator,
        StaffRole::Manager,
    ];

    /**
     * Any reader role of an assigned hotel can list the hotel's rooms.
     * Hotel scoping itself happens in the controller through the resolved
     * current hotel (rule R9); the policy gates the capability.
     */
    public function viewAny(User $user): bool
    {
        return $user->hotel_id !== null
            && in_array($user->role, self::READER_ROLES, true);
    }

    /**
     * Adding a room is configuration, not front-desk work.
     */
    public function create(User $user): bool
    {
        return $user->hotel_id !== null
            && in_array($user->role, self::CONFIGURATION_ROLES, true);
    }
}
