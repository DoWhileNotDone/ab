<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoomRequest;
use App\Models\Building;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class RoomController extends Controller
{
    public function index(): JsonResponse
    {
        $building = Building::query()->sole();

        return response()->json($building->rooms()->orderBy('id')->get());
    }

    public function store(RoomRequest $request): JsonResponse
    {
        $building = Building::query()->sole();
        $room = Room::query()->create(array_merge(
            $request->validated(),
            ['building_id' => $building->id],
        ));

        return response()->json($room, Response::HTTP_CREATED);
    }

    public function show(Room $room): JsonResponse
    {
        return response()->json($room);
    }

    public function update(RoomRequest $request, Room $room): JsonResponse
    {
        $room->update($request->validated());
        $room->refresh();

        return response()->json($room);
    }

    public function destroy(Room $room): Response|JsonResponse
    {
        if ($room->bookings()->exists()) {
            return response()->json(
                ['message' => 'A room with booking history cannot be deleted.'],
                Response::HTTP_CONFLICT,
            );
        }

        $room->delete();

        return response()->noContent();
    }
}
