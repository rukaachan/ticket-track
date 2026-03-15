<?php

namespace Database\Seeders;

use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\User;
use Illuminate\Database\Seeder;

class TicketEventSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['code' => 'TIC-100001', 'email' => 'user1@tickettrack.com', 'type' => 'ticket_created', 'metadata' => ['status' => 'open', 'priority' => 'high']],
            ['code' => 'TIC-100001', 'email' => 'admin@tickettrack.com', 'type' => 'reply_added', 'metadata' => ['source' => 'admin_reply']],
            ['code' => 'TIC-100002', 'email' => 'admin@tickettrack.com', 'type' => 'assigned', 'metadata' => ['to' => 'admin@tickettrack.com']],
            ['code' => 'TIC-100002', 'email' => 'admin@tickettrack.com', 'type' => 'status_changed', 'metadata' => ['from' => 'open', 'to' => 'onprogress']],
            ['code' => 'TIC-100003', 'email' => 'admin@tickettrack.com', 'type' => 'status_changed', 'metadata' => ['from' => 'onprogress', 'to' => 'resolved']],
            ['code' => 'TIC-100004', 'email' => 'admin@tickettrack.com', 'type' => 'status_changed', 'metadata' => ['from' => 'open', 'to' => 'rejected']],
            ['code' => 'TIC-100005', 'email' => 'admin@tickettrack.com', 'type' => 'reply_added', 'metadata' => ['source' => 'investigation']],
            ['code' => 'TIC-100006', 'email' => 'admin@tickettrack.com', 'type' => 'assigned', 'metadata' => ['to' => 'admin@tickettrack.com']],
            ['code' => 'TIC-100007', 'email' => 'admin@tickettrack.com', 'type' => 'reply_added', 'metadata' => ['source' => 'network_follow_up']],
            ['code' => 'TIC-100009', 'email' => 'admin@tickettrack.com', 'type' => 'status_changed', 'metadata' => ['from' => 'onprogress', 'to' => 'resolved']],
        ];

        foreach ($rows as $row) {
            $ticketId = Ticket::where('code', $row['code'])->value('id');
            $userId = User::where('email', $row['email'])->value('id');
            if (! $ticketId || ! $userId) {
                continue;
            }

            TicketEvent::updateOrCreate(
                [
                    'ticket_id' => $ticketId,
                    'user_id' => $userId,
                    'type' => $row['type'],
                ],
                ['metadata' => $row['metadata']],
            );
        }
    }
}
