<?php

namespace Database\Seeders;

use App\Models\Ticket;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Seeder;

class UserNotificationSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['email' => 'admin@tickettrack.com', 'type' => 'ticket_created', 'title' => 'Tiket baru dibuat', 'body' => 'Tiket TIC-100001 dibuat oleh User One.', 'code' => 'TIC-100001', 'read' => false],
            ['email' => 'admin@tickettrack.com', 'type' => 'ticket_reply', 'title' => 'Balasan tiket baru', 'body' => 'Ada balasan baru untuk tiket TIC-100002.', 'code' => 'TIC-100002', 'read' => false],
            ['email' => 'admin@tickettrack.com', 'type' => 'ticket_assigned', 'title' => 'Tiket ditugaskan', 'body' => 'Anda ditugaskan ke tiket TIC-100007.', 'code' => 'TIC-100007', 'read' => false],
            ['email' => 'user1@tickettrack.com', 'type' => 'ticket_reply', 'title' => 'Balasan baru pada tiket Anda', 'body' => 'Ada balasan baru untuk tiket TIC-100001.', 'code' => 'TIC-100001', 'read' => false],
            ['email' => 'user2@tickettrack.com', 'type' => 'ticket_status_changed', 'title' => 'Status tiket diperbarui', 'body' => 'Status tiket TIC-100002 berubah menjadi diproses.', 'code' => 'TIC-100002', 'read' => true],
            ['email' => 'user3@tickettrack.com', 'type' => 'ticket_status_changed', 'title' => 'Status tiket diperbarui', 'body' => 'Status tiket TIC-100003 berubah menjadi selesai.', 'code' => 'TIC-100003', 'read' => true],
            ['email' => 'user4@tickettrack.com', 'type' => 'ticket_status_changed', 'title' => 'Status tiket diperbarui', 'body' => 'Status tiket TIC-100004 berubah menjadi ditolak.', 'code' => 'TIC-100004', 'read' => true],
            ['email' => 'user5@tickettrack.com', 'type' => 'ticket_reply', 'title' => 'Balasan baru pada tiket Anda', 'body' => 'Ada balasan baru untuk tiket TIC-100005.', 'code' => 'TIC-100005', 'read' => false],
            ['email' => 'admin@tickettrack.com', 'type' => 'ticket_feedback', 'title' => 'Penilaian baru diterima', 'body' => 'Tiket TIC-100009 menerima nilai 5/5.', 'code' => 'TIC-100009', 'read' => false],
        ];

        foreach ($rows as $row) {
            $userId = User::where('email', $row['email'])->value('id');
            $ticketId = Ticket::where('code', $row['code'])->value('id');
            if (! $userId || ! $ticketId) {
                continue;
            }

            UserNotification::updateOrCreate(
                [
                    'user_id' => $userId,
                    'type' => $row['type'],
                    'title' => $row['title'],
                    'body' => $row['body'],
                ],
                [
                    'data' => ['ticket_code' => $row['code']],
                    'read_at' => $row['read'] ? now()->subDay() : null,
                ],
            );
        }
    }
}
