<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the two demo accounts.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin Event',
            'email' => 'admin@example.test',
            'role' => Role::Admin,
        ]);

        User::factory()->create([
            'name' => 'Petugas Scan',
            'email' => 'petugas@example.test',
            'role' => Role::Petugas,
        ]);
    }
}
