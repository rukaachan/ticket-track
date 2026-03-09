<?php

namespace Database\Seeders;

use App\Models\Ticket;
use App\Models\TicketFeedback;
use App\Models\User;
use Illuminate\Database\Seeder;

class TicketFeedbackSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['code' => 'TIC-100003', 'email' => 'user3@tickettrack.com', 'rating' => 4, 'comment' => 'Masalah selesai cepat dan jelas.'],
            ['code' => 'TIC-100009', 'email' => 'user4@tickettrack.com', 'rating' => 5, 'comment' => 'Laptop kembali stabil setelah update.'],
        ];

        foreach ($rows as $row) {
            $ticket = Ticket::where('code', $row['code'])->first();
            $user = User::where('email', $row['email'])->first();
            if (! $ticket || ! $user) {
                continue;
            }

            TicketFeedback::updateOrCreate(
                ['ticket_id' => $ticket->id],
                [
                    'user_id' => $user->id,
                    'rating' => $row['rating'],
                    'comment' => $row['comment'],
                ],
            );
        }
    }
}
