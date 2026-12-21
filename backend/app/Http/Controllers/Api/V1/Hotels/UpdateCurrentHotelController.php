<?php

namespace App\Http\Controllers\Api\V1\Hotels;

use App\Application\Actions\Tenant\ResolveCurrentHotel;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Requests\Api\V1\Hotels\UpdateCurrentHotelRequest;
use App\Http\Resources\Api\V1\HotelResource;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class UpdateCurrentHotelController extends Controller
{
    /**
     * Partial update of the authenticated staff member's hotel profile
     * (FR-01). Only administrators and managers pass the policy; validation
     * and the fields that may be changed are defined by the request class.
     */
    public function __invoke(UpdateCurrentHotelRequest $request, ResolveCurrentHotel $resolve): JsonResource
    {
        $hotel = $resolve($request->user());

        if ($hotel === null) {
            throw new HttpException(403, 'Your staff account is not assigned to a hotel.');
        }

        Gate::authorize('update', $hotel);

        $hotel->fill($request->validated());
        $hotel->save();

        return new HotelResource($hotel->fresh());
    }
}
