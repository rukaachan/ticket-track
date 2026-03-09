<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PasswordResetTokenSeeder extends Seeder
{
    public function run(): void
    {
        $emails = [
            'admin@tickettrack.com',
            'user1@tickettrack.com',
        ];

        foreach ($emails as $email) {
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                [
                    'token' => hash('sha256', Str::random(40)),
                    'created_at' => now(),
                ],
            );
        }
    }
}
