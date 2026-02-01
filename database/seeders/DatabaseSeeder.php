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
        // Seed roles
        $this->call([
            RoleSeeder::class,
        ]);

        // Create admin user
        $admin = \App\Models\User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@zique.com',
        ]);
        $admin->roles()->attach(1); // admin role

        // Create creator user
        $creator = \App\Models\User::factory()->create([
            'name' => 'Creator User',
            'email' => 'creator@zique.com',
        ]);
        $creator->roles()->attach(2); // creator role

        // Create member user
        $member = \App\Models\User::factory()->create([
            'name' => 'Member User',
            'email' => 'member@zique.com',
        ]);
        $member->roles()->attach(3); // member role
    }
}
