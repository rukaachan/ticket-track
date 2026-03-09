<?php

namespace Database\Seeders;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class TicketAttachmentSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['code' => 'TIC-100005', 'email' => 'user5@tickettrack.com', 'file' => 'log-timeout.csv', 'mime' => 'text/csv', 'size' => 1280],
            ['code' => 'TIC-100005', 'email' => 'user5@tickettrack.com', 'file' => 'error-report.pdf', 'mime' => 'application/pdf', 'size' => 2048],
            ['code' => 'TIC-100001', 'email' => 'user1@tickettrack.com', 'file' => 'vpn-screenshot.xlsx', 'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'size' => 1728],
        ];

        foreach ($rows as $row) {
            $ticket = Ticket::where('code', $row['code'])->first();
            $user = User::where('email', $row['email'])->first();
            if (! $ticket || ! $user) {
                continue;
            }

            $path = "ticket-attachments/{$ticket->id}/{$row['file']}";
            if (! Storage::disk('local')->exists($path)) {
                Storage::disk('local')->put($path, 'Sample attachment for TicketTrack.');
            }

            TicketAttachment::updateOrCreate(
                [
                    'ticket_id' => $ticket->id,
                    'original_name' => $row['file'],
                ],
                [
                    'user_id' => $user->id,
                    'stored_name' => $row['file'],
                    'mime_type' => $row['mime'],
                    'size' => $row['size'],
                    'path' => $path,
                ],
            );
        }
    }
}
