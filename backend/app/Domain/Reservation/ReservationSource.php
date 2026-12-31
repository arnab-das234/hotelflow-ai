<?php

namespace App\Domain\Reservation;

/**
 * Where a reservation came from (FR-04: "Reservations, walk-ins"). The two
 * channels a single-hotel front desk knows today: a `booking` arrives ahead
 * of the stay (phone, walk-up enquiry, future website/AI channels all end
 * here), a `walk_in` is recorded by the desk while the guest stands at the
 * counter — usually to be checked in immediately once the stay module
 * exists. The source matters for statistics and for the AI assistant's
 * conversation start, not for pricing: pricing follows the same rate rules
 * either way.
 */
enum ReservationSource: string
{
    case Booking = 'booking';
    case WalkIn = 'walk_in';
}
