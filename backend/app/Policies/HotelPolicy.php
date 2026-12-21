<?php

namespace App\Policies;

use App\Domain\Hotel\Models\Hotel;
use App\Domain\Staff\StaffRole;
use App\Models\User;

/**
 * Authorization for hotel records. Every staff member may read the hotel they
 * belong to; only administrators and managers may change its configuration
 * (docs/prd.md FR-01, docs/data-scope-boundaries.md "Hotel configuration":
 * administrators through the dashboard). Discovered automatically by name
 * convention for App\Domain\Hotel\Models\Hotel.
 */
class HotelPolicy
{
    /**
     * Staff can view only the hotel they are assigned to.
     */
    public function view(User $user, Hotel $hotel): bool
    {
        return $user->hotel_id !== null
            && $user->hotel_id === $hotel->id;
    }

    /**
     * Administrators and managers of the same hotel may update it.
     * Receptionist, department staff and accountant cannot.
     */
    public function update(User $user, Hotel $hotel): bool
    {
        return $this->view($user, $hotel)
            && in_array($user->role, [StaffRole::Administrator, StaffRole::Manager], true);
    }
}
