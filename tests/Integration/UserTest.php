<?php

namespace Tests\Integration;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function testUsersCanBeCreatedListedReadUpdatedAndDeleted(): void
    {
        $created = $this->postJson('/api/users', ['name' => 'Example User'])
            ->assertCreated()
            ->assertJsonPath('name', 'Example User')
            ->json();

        $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $created['id']);

        $this->getJson('/api/users/' . $created['id'])
            ->assertOk()
            ->assertJsonPath('name', 'Example User');

        $this->patchJson('/api/users/' . $created['id'], ['name' => 'Updated User'])
            ->assertOk()
            ->assertJsonPath('name', 'Updated User');

        $this->deleteJson('/api/users/' . $created['id'])
            ->assertNoContent();

        $this->getJson('/api/users/' . $created['id'])
            ->assertNotFound();
    }

    public function testUserNamesAreRequiredAndLimitedToFiftyCharacters(): void
    {
        $this->postJson('/api/users', ['name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->postJson('/api/users', ['name' => str_repeat('a', 51)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->postJson('/api/users', ['name' => str_repeat('a', 50)])
            ->assertCreated();
    }

    public function testDatabaseSeederCreatesThreeExampleUsers(): void
    {
        $this->seed();

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseHas('users', ['name' => 'example user 1']);
        $this->assertDatabaseHas('users', ['name' => 'example user 2']);
        $this->assertDatabaseHas('users', ['name' => 'example user 3']);
        $this->assertDatabaseCount('buildings', 1);
        $this->assertDatabaseHas('buildings', ['name' => 'Example Building']);
    }

    public function testUserWithBookingsCannotBeDeleted(): void
    {
        $user = User::query()->create(['name' => 'Example User']);
        $building = Building::query()->create(['name' => 'Example Building']);
        $room = Room::query()->create([
            'building_id' => $building->id,
            'name' => 'Room 1',
            'capacity' => 4,
        ]);
        Booking::query()->create([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'starts_at' => '2030-01-05 10:00:00',
            'ends_at' => '2030-01-05 11:00:00',
        ]);

        $this->deleteJson('/api/users/' . $user->id)
            ->assertStatus(409);

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }
}
