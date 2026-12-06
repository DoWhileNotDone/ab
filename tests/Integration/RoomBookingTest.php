<?php

namespace Tests\Integration;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomBookingTest extends TestCase
{
    use RefreshDatabase;

    public function testAvailabilityFiltersByCapacityAndActiveOverlaps(): void
    {
        $building = Building::query()->create(['name' => 'Example Building']);
        $user = User::query()->create(['name' => 'Example User']);
        $availableRoom = Room::query()->create([
            'building_id' => $building->id,
            'name' => 'Available',
            'capacity' => 4,
        ]);
        $bookedRoom = Room::query()->create([
            'building_id' => $building->id,
            'name' => 'Booked',
            'capacity' => 4,
        ]);
        $smallRoom = Room::query()->create([
            'building_id' => $building->id,
            'name' => 'Small',
            'capacity' => 2,
        ]);

        Booking::query()->create([
            'room_id' => $bookedRoom->id,
            'user_id' => $user->id,
            'starts_at' => '2030-01-05 10:00:00',
            'ends_at' => '2030-01-05 11:00:00',
        ]);

        $this->getJson('/api/rooms/availability?date=2030-01-05&time_from=11:00&time_to=11:15&max_capacity=4')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $availableRoom->id)
            ->assertJsonPath('1.id', $bookedRoom->id)
            ->assertJsonMissing(['id' => $smallRoom->id]);

        $this->getJson('/api/rooms/availability?date=2030-01-05&time_from=10:30&time_to=10:45&max_capacity=1')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonMissing(['id' => $bookedRoom->id]);

        $this->getJson('/api/rooms/availability?date=2030-01-05&time_from=10:00&time_to=10:15&max_capacity=10')
            ->assertOk()
            ->assertExactJson([]);
    }

    public function testBookingCanBeCreatedCancelledRepeatedlyAndRebooked(): void
    {
        $building = Building::query()->create(['name' => 'Example Building']);
        $user = User::query()->create(['name' => 'Example User']);
        $room = Room::query()->create([
            'building_id' => $building->id,
            'name' => 'Room 1',
            'capacity' => 4,
        ]);
        $bookingData = [
            'room_id' => $room->id,
            'user_id' => $user->id,
            'date' => '2030-01-05',
            'time_from' => '10:00',
            'time_to' => '11:00',
        ];

        $booking = $this->postJson('/api/bookings', $bookingData)
            ->assertCreated()
            ->assertJsonPath('room_id', $room->id)
            ->assertJsonPath('user_id', $user->id)
            ->json();

        $this->postJson('/api/bookings', $bookingData)
            ->assertStatus(409);

        $cancelled = $this->deleteJson('/api/bookings/' . $booking['id'])
            ->assertOk()
            ->assertJsonPath('id', $booking['id'])
            ->json();
        $this->assertNotNull($cancelled['cancelled_at']);

        $repeatedCancellation = $this->deleteJson('/api/bookings/' . $booking['id'])
            ->assertOk()
            ->assertJsonPath('id', $booking['id'])
            ->json();
        $this->assertSame($cancelled['cancelled_at'], $repeatedCancellation['cancelled_at']);

        $this->postJson('/api/bookings', $bookingData)
            ->assertCreated();
    }

    public function testAvailabilityAndBookingRejectPeriodsUnderFifteenMinutesAndOutsideHours(): void
    {
        $building = Building::query()->create(['name' => 'Example Building']);
        $user = User::query()->create(['name' => 'Example User']);
        $room = Room::query()->create([
            'building_id' => $building->id,
            'name' => 'Room 1',
            'capacity' => 4,
        ]);

        $this->getJson('/api/rooms/availability?date=2030-01-05&time_from=09:00&time_to=20:00&max_capacity=4')
            ->assertOk()
            ->assertJsonCount(1);

        $this->postJson('/api/bookings', [
            'room_id' => $room->id,
            'user_id' => $user->id,
            'date' => '2030-01-05',
            'time_from' => '09:00',
            'time_to' => '09:15',
        ])->assertCreated();

        $this->getJson('/api/rooms/availability?date=2030-01-05&time_from=10:00&time_to=10:14&max_capacity=1')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('time_to');

        $this->getJson('/api/rooms/availability?date=2030-01-05&time_from=10:15&time_to=10:00&max_capacity=1')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('time_to');

        $this->getJson('/api/rooms/availability?date=2030-01-05&time_from=08:59&time_to=09:14&max_capacity=1')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('time_from');

        $this->getJson('/api/rooms/availability?date=2030-01-05&time_from=19:45&time_to=20:01&max_capacity=1')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('time_to');

        $this->getJson('/api/rooms/availability?date=2030-01-05&time_from=10:00&time_to=10:15&max_capacity=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('max_capacity');

        $this->postJson('/api/bookings', [
            'room_id' => $room->id,
            'user_id' => $user->id,
            'date' => '2030-01-05',
            'time_from' => '10:00',
            'time_to' => '10:14',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('time_to');
    }

    public function testBookingRequiresExistingRoomAndUser(): void
    {
        $this->postJson('/api/bookings', [
            'room_id' => 999,
            'user_id' => 999,
            'date' => '2030-01-05',
            'time_from' => '10:00',
            'time_to' => '10:15',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['room_id', 'user_id']);
    }
}
