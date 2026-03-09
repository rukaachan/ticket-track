<?php

namespace Database\Seeders;

use App\Models\TicketView;
use App\Models\User;
use Illuminate\Database\Seeder;

class TicketViewSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'email' => 'admin@tickettrack.com',
                'name' => 'High Priority Aktif',
                'filters' => ['priority' => 'high', 'status' => 'open', 'sort_by' => 'created_at', 'sort_direction' => 'desc'],
            ],
            [
                'email' => 'admin@tickettrack.com',
                'name' => 'Perlu Follow Up',
                'filters' => ['status' => 'onprogress', 'sort_by' => 'updated_at', 'sort_direction' => 'desc'],
            ],
            [
                'email' => 'user1@tickettrack.com',
                'name' => 'Tiket Saya Terbuka',
                'filters' => ['status' => 'open', 'sort_by' => 'updated_at', 'sort_direction' => 'desc'],
            ],
        ];

        foreach ($rows as $row) {
            $userId = User::where('email', $row['email'])->value('id');
            if (! $userId) {
                continue;
            }

            TicketView::updateOrCreate(
                ['user_id' => $userId, 'name' => $row['name']],
                ['filters' => $row['filters']],
            );
        }
    }
}
