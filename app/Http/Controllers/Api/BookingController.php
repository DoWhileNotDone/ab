<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request): JsonResponse
    {
        $booking = DB::transaction(function () use ($request): ?Booking {
            $room = Room::query()
                ->whereKey($request->integer('room_id'))
                ->lockForUpdate()
                ->firstOrFail();

            $overlaps = Booking::query()
                ->where('room_id', $room->id)
                ->whereNull('cancelled_at')
                ->where('starts_at', '<', $request->endsAt())
                ->where('ends_at', '>', $request->startsAt())
                ->exists();

            if ($overlaps) {
                return null;
            }

            return Booking::query()->create([
                'room_id' => $room->id,
                'user_id' => $request->integer('user_id'),
                'starts_at' => $request->startsAt(),
                'ends_at' => $request->endsAt(),
            ]);
        });

        if ($booking === null) {
            return response()->json(
                ['message' => 'The room is already booked for part of this period.'],
                Response::HTTP_CONFLICT,
            );
        }

        return response()->json($booking, Response::HTTP_CREATED);
    }

    public function destroy(Booking $booking): JsonResponse
    {
        if ($booking->cancelled_at === null) {
            $booking->cancelled_at = now();
            $booking->save();
        }

        return response()->json($booking->fresh());
    }
}
