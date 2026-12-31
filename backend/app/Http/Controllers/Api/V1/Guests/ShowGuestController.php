<?php

namespace App\Http\Controllers\Api\V1\Guests;

use App\Application\Actions\Tenant\ResolveCurrentHotel;
use App\Domain\Guest\Models\Guest;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Resources\Api\V1\GuestResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ShowGuestController extends Controller
{
    /**
     * One guest profile of the authenticated staff member's hotel (FR-02).
     * A profile of another hotel renders as 404 — out-of-scope identifiers
     * do not reveal whether they exist — while a profile of the caller's
     * hotel without the registry capability renders as 403.
     */
    public function __invoke(Request $request, ResolveCurrentHotel $resolve, Guest $guest): GuestResource
    {
        $hotel = $resolve($request->user());

        if ($hotel === null) {
            throw new HttpException(403, 'Your staff account is not assigned to a hotel.');
        }

        if ($guest->hotel_id !== $hotel->id) {
            throw new NotFoundHttpException('Guest not found.');
        }

        Gate::authorize('view', $guest);

        return new GuestResource($guest);
    }
}
