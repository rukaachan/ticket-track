<?php

namespace Database\Seeders;

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Database\Seeder;

class TicketReplySeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['code' => 'TIC-100001', 'email' => 'admin@tickettrack.com', 'content' => 'Kami sedang memeriksa kebijakan VPN terbaru.'],
            ['code' => 'TIC-100001', 'email' => 'user1@tickettrack.com', 'content' => 'Baik, saya tunggu update dari tim IT.'],
            ['code' => 'TIC-100002', 'email' => 'admin@tickettrack.com', 'content' => 'Tim onsite dijadwalkan cek printer sore ini.'],
            ['code' => 'TIC-100003', 'email' => 'admin@tickettrack.com', 'content' => 'Akses email sudah dipulihkan, silakan verifikasi.'],
            ['code' => 'TIC-100004', 'email' => 'admin@tickettrack.com', 'content' => 'Permintaan ditolak karena lisensi tidak tersedia.'],
            ['code' => 'TIC-100005', 'email' => 'admin@tickettrack.com', 'content' => 'Kami butuh log aplikasi untuk investigasi timeout.'],
            ['code' => 'TIC-100006', 'email' => 'admin@tickettrack.com', 'content' => 'Reset MFA diproses, silakan cek email OTP cadangan.'],
            ['code' => 'TIC-100007', 'email' => 'admin@tickettrack.com', 'content' => 'Akan dilakukan penggantian access point besok pagi.'],
            ['code' => 'TIC-100008', 'email' => 'admin@tickettrack.com', 'content' => 'Akses sementara diberikan, menunggu approval manager.'],
            ['code' => 'TIC-100009', 'email' => 'admin@tickettrack.com', 'content' => 'Driver grafis diperbarui, mohon konfirmasi stabilitas.'],
        ];

        foreach ($rows as $row) {
            $ticket = Ticket::where('code', $row['code'])->first();
            $user = User::where('email', $row['email'])->first();
            if (! $ticket || ! $user) {
                continue;
            }

            $reply = TicketReply::firstOrNew([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'content' => $row['content'],
            ]);

            if (! $reply->exists) {
                $reply->created_at = $ticket->created_at->copy()->addHour();
                $reply->updated_at = $reply->created_at;
                $reply->saveQuietly();
            }
        }
    }
}
