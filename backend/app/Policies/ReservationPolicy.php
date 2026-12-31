<?php

namespace App\Policies;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Staff\StaffRole;
use App\Models\User;

/**
 * Authorization for reservations (FR-04). Reservations are front-office
 * domain: administrators, managers and receptionists manage them
 * (docs/prd.md role table — "Receptionist: ... manage reservations ...";
 * docs/data-scope-boundaries.md "Reservations, stays, room assignments ...
 * reception and managers"). Department staff work tasks, the accountant
 * works folios and invoices; neither books rooms. Discovered automatically
 * by name convention for App\Domain\Reservation\Models\Reservation.
 */
class ReservationPolicy
{
    /**
     * Roles allowed to read and write reservations.
     *
     * @var list<StaffRole>
     */
    private const FRONT_OFFICE_ROLES = [
        StaffRole::Administrator,
        StaffRole::Manager,
        StaffRole::Receptionist,
    ];

    /**
     * Any front-office role of an assigned hotel can list the hotel's
     * reservations. Hotel scoping itself happens in the controller through
     * the resolved current hotel (rule R9); the policy gates the capability.
     */
    public function viewAny(User $user): bool
    {
        return $user->hotel_id !== null
            && in_array($user->role, self::FRONT_OFFICE_ROLES, true);
    }

    /**
     * Creating a reservation needs the same capability as reading the list:
     * every front-office role records bookings and walk-ins.
     */
    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Reading one reservation needs the same capability as the list, plus
     * the reservation belonging to the reader's hotel. The hotel match is
     * also enforced by the controller (404 for out-of-hotel identifiers so
     * they do not reveal existence); the policy gates the capability.
     */
    public function view(User $user, Reservation $reservation): bool
    {
        return $this->viewAny($user)
            && $user->hotel_id === $reservation->hotel_id;
    }
}
