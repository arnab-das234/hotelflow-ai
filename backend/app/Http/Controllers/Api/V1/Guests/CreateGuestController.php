<?php

namespace App\Http\Controllers\Api\V1\Guests;

use App\Application\Actions\Tenant\ResolveCurrentHotel;
use App\Domain\Guest\Models\Guest;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Requests\Api\V1\Guests\CreateGuestRequest;
use App\Http\Resources\Api\V1\GuestResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CreateGuestController extends Controller
{
    /**
     * Register a guest profile in the authenticated staff member's hotel
     * (FR-02). The tenant scope and the audit stamp both come from server
     * state: the guest always lands in the caller's hotel and records who
     * created it, never what the request claims.
     */
    public function __invoke(CreateGuestRequest $request, ResolveCurrentHotel $resolve): JsonResponse
    {
        $hotel = $resolve($request->user());

        if ($hotel === null) {
            throw new HttpException(403, 'Your staff account is not assigned to a hotel.');
        }

        Gate::authorize('create', Guest::class);

        $data = $request->validated();
        $consent = (bool) ($data['whatsapp_consent'] ?? false);

        // Attributes are assigned explicitly instead of through one mass
        // assignment: `created_by` is deliberately not fillable, so the
        // registering staff member is stamped from the authenticated user,
        // never from request input.
        $guest = new Guest($data);
        $guest->hotel_id = $hotel->id;
        $guest->whatsapp_consent = $consent;
        $guest->whatsapp_consent_at = $consent ? now() : null;
        $guest->created_by = $request->user()->uuid;
        $guest->save();

        return (new GuestResource($guest))->response()->setStatusCode(201);
    }
}
