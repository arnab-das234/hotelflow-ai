<?php

namespace App\Http\Controllers\Api\V1\Guests;

use App\Application\Actions\Tenant\ResolveCurrentHotel;
use App\Domain\Guest\Models\Guest;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Resources\Api\V1\GuestResource;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ListGuestsController extends Controller
{
    /**
     * Paginated guest registry of the authenticated staff member's hotel
     * (FR-02). A token without an assigned hotel is an authorization
     * failure, not a lookup miss, so it renders as 403.
     *
     * Query parameters: `per_page` (1-100, default 15) and
     * `filter[search]`, a case-insensitive partial match against name,
     * phone and email that serves the returning-guest lookup.
     */
    public function __invoke(Request $request, ResolveCurrentHotel $resolve): AnonymousResourceCollection
    {
        $hotel = $resolve($request->user());

        if ($hotel === null) {
            throw new HttpException(403, 'Your staff account is not assigned to a hotel.');
        }

        Gate::authorize('viewAny', Guest::class);

        $guests = Guest::query()
            ->where('hotel_id', $hotel->id)
            ->when($request->filled('filter.search'), function (Builder $query) use ($request): void {
                $search = (string) $request->string('filter.search')->trim();

                $query->where(function (Builder $query) use ($search): void {
                    $query->where('full_name', 'ilike', "%{$search}%")
                        ->orWhere('phone', 'ilike', "%{$search}%")
                        ->orWhere('email', 'ilike', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(min(max((int) $request->query('per_page', 15), 1), 100));

        return GuestResource::collection($guests);
    }
}
