<?php

namespace App\Http\Controllers;

use App\Http\Requests\BrowseSpacesRequest;
use App\Http\Resources\AmenityResource;
use App\Http\Resources\SpaceResource;
use App\Models\Amenity;
use App\Models\Space;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class SpaceController extends Controller
{
    public function index(BrowseSpacesRequest $request, AvailabilityService $availability): Response
    {
        $capacity = $request->minCapacity();
        $amenityIds = $request->amenityIds();
        $date = $request->selectedDate();

        $spaces = Space::active()
            ->with('amenities')
            ->when($capacity, fn (Builder $query, int $capacity) => $query->where('capacity', '>=', $capacity))
            // Must have every selected amenity, not just one of them.
            ->when($amenityIds, fn (Builder $query, array $ids) => $query->whereHas(
                'amenities',
                fn (Builder $query) => $query->whereIn('amenities.id', $ids),
                '=',
                count($ids),
            ))
            ->orderBy('capacity')
            ->orderBy('name')
            ->get();

        $openSlots = $date === null ? null : $availability->openSlotCounts($spaces, $date);

        if ($openSlots !== null) {
            $spaces = $spaces->filter(fn (Space $space) => $openSlots[$space->id] > 0)->values();
        }

        return Inertia::render('spaces/index', [
            'spaces' => $spaces->map(fn (Space $space) => [
                ...(new SpaceResource($space))->resolve($request),
                'open_slots' => $openSlots[$space->id] ?? null,
            ]),
            'amenities' => AmenityResource::collection(Amenity::orderBy('name')->get())->resolve($request),
            'filters' => [
                'capacity' => $capacity,
                'amenities' => $amenityIds,
                'date' => $date?->toDateString(),
            ],
            'today' => CarbonImmutable::today()->toDateString(),
        ]);
    }

    public function show(BrowseSpacesRequest $request, Space $space, AvailabilityService $availability): Response
    {
        abort_unless($space->is_active, 404);

        $date = $request->selectedDate() ?? CarbonImmutable::today();

        return Inertia::render('spaces/show', [
            'space' => (new SpaceResource($space->load('amenities')))->resolve($request),
            'date' => $date->toDateString(),
            'today' => CarbonImmutable::today()->toDateString(),
            'slots' => $availability->slotsFor($space, $date),
        ]);
    }
}
