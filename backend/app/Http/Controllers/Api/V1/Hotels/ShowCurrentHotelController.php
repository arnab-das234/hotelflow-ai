<?php

namespace App\Http\Controllers\Api\V1\Hotels;

use App\Application\Actions\Tenant\ResolveCurrentHotel;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Resources\Api\V1\HotelResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ShowCurrentHotelController extends Controller
{
    /**
     * The hotel profile of the authenticated staff member's hotel. Any staff
     * role may read it (FR-01); a token without an assigned hotel is an
     * authorization failure, not a lookup miss, so it renders as 403.
     */
    public function __invoke(Request $request, ResolveCurrentHotel $resolve): JsonResource
    {
        $hotel = $resolve($request->user());

        if ($hotel === null) {
            throw new HttpException(403, 'Your staff account is not assigned to a hotel.');
        }

        Gate::authorize('view', $hotel);

        return new HotelResource($hotel);
    }
}
