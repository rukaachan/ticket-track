<?php

namespace Database\Seeders;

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
        $this->call([
            UserAccountsSeeder::class,
            TicketSeeder::class,
            TicketReplySeeder::class,
            TicketFeedbackSeeder::class,
            TicketAttachmentSeeder::class,
            TicketViewSeeder::class,
            UserNotificationSeeder::class,
            TicketEventSeeder::class,
            PasswordResetTokenSeeder::class,
            PersonalAccessTokenSeeder::class,
        ]);
    }
}
