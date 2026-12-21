<?php

namespace App\Application\Actions\Tenant;

use App\Domain\Hotel\Models\Hotel;
use App\Models\User;

/**
 * Resolves the hotel the authenticated staff member belongs to. This is the
 * tenant-scoping seam required by rule R9 ("code must not assume a single
 * hotel"): hotel-scoped endpoints resolve the current hotel from the
 * authenticated user here and scope their reads and writes by it, instead of
 * relying on global state or a single-row assumption. Endpoints that later
 * query hotel-owned tables should reuse this action (or a query scope derived
 * from it) rather than re-implementing the resolution.
 */
class ResolveCurrentHotel
{
    public function __invoke(User $user): ?Hotel
    {
        if ($user->hotel_id === null) {
            return null;
        }

        return $user->hotel()->first();
    }
}
