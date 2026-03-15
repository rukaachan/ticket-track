<?php

namespace Database\Seeders;

use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'code' => 'TIC-100001',
                'user_email' => 'user1@tickettrack.com',
                'assigned_email' => 'admin@tickettrack.com',
                'title' => 'Tidak bisa login VPN kantor',
                'description' => 'Setelah update OS, koneksi VPN selalu gagal dengan error kredensial.',
                'status' => 'open',
                'priority' => 'high',
                'created_at' => Carbon::now()->subHours(6),
                'completed_at' => null,
            ],
            [
                'code' => 'TIC-100002',
                'user_email' => 'user2@tickettrack.com',
                'assigned_email' => 'admin@tickettrack.com',
                'title' => 'Printer lantai 2 tidak merespon',
                'description' => 'Antrian cetak menumpuk sejak pagi, printer tidak mengeluarkan halaman.',
                'status' => 'onprogress',
                'priority' => 'medium',
                'created_at' => Carbon::now()->subHours(20),
                'completed_at' => null,
            ],
            [
                'code' => 'TIC-100003',
                'user_email' => 'user3@tickettrack.com',
                'assigned_email' => 'admin@tickettrack.com',
                'title' => 'Akses email mobile terblokir',
                'description' => 'Tidak bisa sinkronisasi email kantor di perangkat mobile sejak kemarin.',
                'status' => 'resolved',
                'priority' => 'medium',
                'created_at' => Carbon::now()->subDays(2),
                'completed_at' => Carbon::now()->subDay(),
            ],
            [
                'code' => 'TIC-100004',
                'user_email' => 'user4@tickettrack.com',
                'assigned_email' => 'admin@tickettrack.com',
                'title' => 'Permintaan instalasi software non-standar',
                'description' => 'Butuh software desain tambahan untuk proyek sementara.',
                'status' => 'rejected',
                'priority' => 'low',
                'created_at' => Carbon::now()->subDays(3),
                'completed_at' => Carbon::now()->subDays(2),
            ],
            [
                'code' => 'TIC-100005',
                'user_email' => 'user5@tickettrack.com',
                'assigned_email' => 'admin@tickettrack.com',
                'title' => 'Aplikasi HR lambat saat submit cuti',
                'description' => 'Halaman submit cuti sering timeout di jam kerja padat.',
                'status' => 'onprogress',
                'priority' => 'high',
                'created_at' => Carbon::now()->subHours(30),
                'completed_at' => null,
            ],
            [
                'code' => 'TIC-100006',
                'user_email' => 'user1@tickettrack.com',
                'assigned_email' => null,
                'title' => 'Reset MFA akun internal',
                'description' => 'Perangkat autentikasi hilang, butuh reset MFA untuk akses dashboard.',
                'status' => 'open',
                'priority' => 'medium',
                'created_at' => Carbon::now()->subHours(4),
                'completed_at' => null,
            ],
            [
                'code' => 'TIC-100007',
                'user_email' => 'user2@tickettrack.com',
                'assigned_email' => 'admin@tickettrack.com',
                'title' => 'Wi-Fi meeting room sering putus',
                'description' => 'Koneksi internet di ruang rapat terputus setiap 10-15 menit.',
                'status' => 'open',
                'priority' => 'high',
                'created_at' => Carbon::now()->subHours(12),
                'completed_at' => null,
            ],
            [
                'code' => 'TIC-100008',
                'user_email' => 'user3@tickettrack.com',
                'assigned_email' => 'admin@tickettrack.com',
                'title' => 'Akses folder finance ditolak',
                'description' => 'Muncul access denied saat buka folder finance shared drive.',
                'status' => 'onprogress',
                'priority' => 'medium',
                'created_at' => Carbon::now()->subHours(16),
                'completed_at' => null,
            ],
            [
                'code' => 'TIC-100009',
                'user_email' => 'user4@tickettrack.com',
                'assigned_email' => 'admin@tickettrack.com',
                'title' => 'Laptop restart sendiri',
                'description' => 'Laptop restart acak saat menjalankan aplikasi desain berat.',
                'status' => 'resolved',
                'priority' => 'high',
                'created_at' => Carbon::now()->subDays(4),
                'completed_at' => Carbon::now()->subDays(3),
            ],
            [
                'code' => 'TIC-100010',
                'user_email' => 'user5@tickettrack.com',
                'assigned_email' => null,
                'title' => 'Permintaan akun tools monitoring',
                'description' => 'Butuh akun read-only ke tools monitoring untuk audit internal.',
                'status' => 'open',
                'priority' => 'low',
                'created_at' => Carbon::now()->subHours(2),
                'completed_at' => null,
            ],
        ];

        foreach ($rows as $row) {
            $ticket = Ticket::firstOrNew(['code' => $row['code']]);
            $ticket->user_id = User::where('email', $row['user_email'])->value('id');
            $ticket->assigned_to = $row['assigned_email']
                ? User::where('email', $row['assigned_email'])->value('id')
                : null;
            $ticket->title = $row['title'];
            $ticket->description = $row['description'];
            $ticket->status = $row['status'];
            $ticket->priority = $row['priority'];
            $ticket->completed_at = $row['completed_at'];
            $ticket->escalated_at = $row['priority'] === 'high' && $row['status'] !== 'resolved'
                ? Carbon::parse($row['created_at'])->copy()->addHours(9)
                : null;
            $ticket->created_at = $row['created_at'];
            $ticket->updated_at = Carbon::parse($row['created_at'])->copy()->addHours(2);
            $ticket->saveQuietly();
        }
    }
}
