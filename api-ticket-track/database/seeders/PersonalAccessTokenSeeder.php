<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class PersonalAccessTokenSeeder extends Seeder
{
    public function run(): void
    {
        $emails = [
            'admin@tickettrack.com',
            'lead@tickettrack.com',
            'user1@tickettrack.com',
        ];

        foreach ($emails as $email) {
            $user = User::where('email', $email)->first();
            if (! $user) {
                continue;
            }

            $tokenName = 'seeded-token';
            $exists = $user->tokens()->where('name', $tokenName)->exists();
            if (! $exists) {
                $user->createToken($tokenName);
            }
        }
    }
}
