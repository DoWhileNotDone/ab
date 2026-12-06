<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AvailabilityRequest;
use App\Models\Booking;
use App\Models\Building;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class RoomAvailabilityController extends Controller
{
    public function __invoke(AvailabilityRequest $request): JsonResponse
    {
        $building = Building::query()->sole();

        $rooms = $building->rooms()
            ->where('capacity', '>=', $request->integer('max_capacity'))
            ->whereDoesntHave('bookings', function (Builder $query) use ($request): void {
                $query->whereNull('cancelled_at')
                    ->where('starts_at', '<', $request->endsAt())
                    ->where('ends_at', '>', $request->startsAt());
            })
            ->orderBy('id')
            ->get();

        return response()->json($rooms);
    }
}
