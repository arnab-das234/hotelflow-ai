<?php

namespace App\Policies;

use App\Domain\Guest\Models\Guest;
use App\Domain\Staff\StaffRole;
use App\Models\User;

/**
 * Authorization for the guest registry (FR-02). The registry is front-desk
 * domain: administrators, managers and receptionists use it (docs/prd.md
 * role table — "Receptionist: register guests..."; docs/data-scope-boundaries.md
 * "Reservations, stays, room assignments ... reception and managers").
 * Department staff work tasks, the accountant works folios and invoices;
 * neither needs the registry. Discovered automatically by name convention
 * for App\Domain\Guest\Models\Guest.
 */
class GuestPolicy
{
    /**
     * Roles allowed to read and write the guest registry.
     *
     * @var list<StaffRole>
     */
    private const REGISTRY_ROLES = [
        StaffRole::Administrator,
        StaffRole::Manager,
        StaffRole::Receptionist,
    ];

    /**
     * Any registry role of an assigned hotel can list the hotel's guests.
     * Hotel scoping itself happens in the controller through the resolved
     * current hotel (rule R9); the policy gates the capability.
     */
    public function viewAny(User $user): bool
    {
        return $user->hotel_id !== null
            && in_array($user->role, self::REGISTRY_ROLES, true);
    }

    /**
     * Creating a guest profile needs the same capability as reading the
     * registry: every registry role registers guests.
     */
    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Reading one profile needs the same capability as the registry list,
     * plus the profile belonging to the reader's hotel. The hotel match is
     * also enforced by the controller (404 for out-of-hotel identifiers so
     * they do not reveal existence); the policy gates the capability.
     */
    public function view(User $user, Guest $guest): bool
    {
        return $this->viewAny($user)
            && $user->hotel_id === $guest->hotel_id;
    }
}
