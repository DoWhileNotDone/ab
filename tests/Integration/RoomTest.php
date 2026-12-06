<?php

namespace Tests\Integration;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomTest extends TestCase
{
    use RefreshDatabase;

    public function testRoomsCanBeCreatedListedReadUpdatedAndDeleted(): void
    {
        $building = Building::query()->create(['name' => 'Example Building']);
        $created = $this->postJson('/api/rooms', [
            'name' => 'Conference Room',
            'capacity' => 8,
            'building_id' => 999,
        ])
            ->assertCreated()
            ->assertJsonPath('name', 'Conference Room')
            ->assertJsonPath('capacity', 8)
            ->assertJsonPath('building_id', $building->id)
            ->json();

        $another = $this->postJson('/api/rooms', [
            'name' => 'Meeting Room',
            'capacity' => 4,
        ])->assertCreated()->json();

        $this->getJson('/api/rooms')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $created['id'])
            ->assertJsonPath('1.id', $another['id']);

        $this->getJson('/api/rooms/' . $created['id'])
            ->assertOk()
            ->assertJsonPath('name', 'Conference Room');

        $this->patchJson('/api/rooms/' . $created['id'], [
            'name' => 'Updated Conference Room',
            'capacity' => 10,
        ])->assertOk()
            ->assertJsonPath('name', 'Updated Conference Room')
            ->assertJsonPath('capacity', 10);

        $this->deleteJson('/api/rooms/' . $another['id'])
            ->assertNoContent();

        $this->getJson('/api/rooms/' . $another['id'])
            ->assertNotFound();
    }

    public function testRoomNameAndCapacityAreValidated(): void
    {
        Building::query()->create(['name' => 'Example Building']);

        $this->postJson('/api/rooms', ['capacity' => 4])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->postJson('/api/rooms', ['name' => 'Room', 'capacity' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('capacity');

        $this->postJson('/api/rooms', [
            'name' => str_repeat('a', 101),
            'capacity' => 4,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->postJson('/api/rooms', [
            'name' => 'Room',
            'capacity' => 4_294_967_296,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('capacity');
    }

    public function testRoomWithBookingHistoryCannotBeDeleted(): void
    {
        $building = Building::query()->create(['name' => 'Example Building']);
        $user = User::query()->create(['name' => 'Example User']);
        $room = Room::query()->create([
            'building_id' => $building->id,
            'name' => 'Booked Room',
            'capacity' => 4,
        ]);
        Booking::query()->create([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'starts_at' => '2030-01-05 10:00:00',
            'ends_at' => '2030-01-05 11:00:00',
            'cancelled_at' => '2030-01-05 09:00:00',
        ]);

        $this->deleteJson('/api/rooms/' . $room->id)
            ->assertStatus(409)
            ->assertJsonPath('message', 'A room with booking history cannot be deleted.');

        $this->assertDatabaseHas('rooms', ['id' => $room->id]);
    }
}
