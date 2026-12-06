<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['example user 1', 'example user 2', 'example user 3'] as $name) {
            User::query()->firstOrCreate(['name' => $name]);
        }

        Building::query()->firstOrCreate(['name' => 'Example Building']);
    }
}
