<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['name' => 'Admin', 'email' => 'admin@tickettrack.com', 'role' => 'admin'],
            ['name' => 'Support Lead', 'email' => 'lead@tickettrack.com', 'role' => 'admin'],
            ['name' => 'User One', 'email' => 'user1@tickettrack.com', 'role' => 'user'],
            ['name' => 'User Two', 'email' => 'user2@tickettrack.com', 'role' => 'user'],
            ['name' => 'User Three', 'email' => 'user3@tickettrack.com', 'role' => 'user'],
            ['name' => 'User Four', 'email' => 'user4@tickettrack.com', 'role' => 'user'],
            ['name' => 'User Five', 'email' => 'user5@tickettrack.com', 'role' => 'user'],
        ];

        foreach ($rows as $row) {
            $user = User::firstOrNew(['email' => $row['email']]);
            $user->name = $row['name'];
            $user->role = $row['role'];
            $user->password = Hash::make('password');
            $user->email_verified_at = now();
            $user->save();
        }
    }
}
