<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::firstOrCreate(
            ['email' => 'volunteer@dotteens.com'],
            [
                'name' => 'Volunteer / Usher DOT',
                'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::password(20)),
                'role' => 'volunteer',
                'status' => 'approved'
            ]
        );

        $this->call(CashVolunteerSeeder::class);
    }
}
