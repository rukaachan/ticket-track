<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@tickettrack.com']);
        $admin->name = 'Admin';
        $admin->password = Hash::make('password');
        $admin->role = 'admin';
        $admin->save();

        $users = [
            ['name' => 'User One', 'email' => 'user1@tickettrack.com'],
            ['name' => 'User Two', 'email' => 'user2@tickettrack.com'],
            ['name' => 'User Three', 'email' => 'user3@tickettrack.com'],
            ['name' => 'User Four', 'email' => 'user4@tickettrack.com'],
            ['name' => 'User Five', 'email' => 'user5@tickettrack.com'],
        ];

        foreach ($users as $userData) {
            $user = User::firstOrNew(['email' => $userData['email']]);
            $user->name = $userData['name'];
            $user->password = Hash::make('password');
            $user->role = 'user';
            $user->save();
        }
    }
}
