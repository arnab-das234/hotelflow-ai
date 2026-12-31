<?php

namespace App\Domain\Reservation;

/**
 * Lifecycle state of a reservation (FR-04). Today's groundwork covers the
 * two states the front desk can produce without a stay module: a reservation
 * is `confirmed` (the desk recorded it and it will be honoured) or
 * `cancelled` (recorded so the history keeps the row instead of deleting it).
 *
 * Deliberately absent: checked-in / completed / no-show. Those describe the
 * stay, not the booking, and are added by the stay module when check-in
 * exists (the same reason occupancy is not a stored room state, A-15).
 * A-16 records that cancellation policy (deadline, penalty, who may cancel)
 * is a product-owner decision before any transition endpoint is built.
 */
enum ReservationStatus: string
{
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
}
