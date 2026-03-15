<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['name' => 'Admin', 'email' => 'admin@tickettrack.com', 'role' => 'admin'],
            ['name' => 'User One', 'email' => 'user1@tickettrack.com', 'role' => 'user'],
            ['name' => 'User Two', 'email' => 'user2@tickettrack.com', 'role' => 'user'],
            ['name' => 'User Three', 'email' => 'user3@tickettrack.com', 'role' => 'user'],
            ['name' => 'User Four', 'email' => 'user4@tickettrack.com', 'role' => 'user'],
            ['name' => 'User Five', 'email' => 'user5@tickettrack.com', 'role' => 'user'],
        ];

        foreach ($rows as $row) {
            $user = User::firstOrNew(['email' => $row['email']]);
            $user->name = $row['name'];
            $user->role = $row['role'];
            $user->password = Hash::make('password');
            $user->email_verified_at = now();
            $user->save();
        }

        $this->cleanupLegacySupportLead();
    }

    private function cleanupLegacySupportLead(): void
    {
        $leadEmail = 'lead@tickettrack.com';
        $lead = User::where('email', $leadEmail)->first();
        $adminId = User::where('email', 'admin@tickettrack.com')->value('id');

        if (! $lead || ! $adminId) {
            return;
        }

        DB::table('tickets')->where('assigned_to', $lead->id)->update(['assigned_to' => $adminId]);
        DB::table('ticket_replies')->where('user_id', $lead->id)->update(['user_id' => $adminId]);
        DB::table('ticket_events')->where('user_id', $lead->id)->update(['user_id' => $adminId]);
        DB::table('ticket_views')->where('user_id', $lead->id)->update(['user_id' => $adminId]);
        DB::table('ticket_attachments')->where('user_id', $lead->id)->update(['user_id' => $adminId]);
        DB::table('ticket_feedback')->where('user_id', $lead->id)->update(['user_id' => $adminId]);
        DB::table('user_notifications')->where('user_id', $lead->id)->update(['user_id' => $adminId]);
        DB::table('personal_access_tokens')
            ->where('tokenable_type', User::class)
            ->where('tokenable_id', $lead->id)
            ->delete();
        DB::table('password_reset_tokens')->where('email', $leadEmail)->delete();

        $lead->delete();
    }
}
