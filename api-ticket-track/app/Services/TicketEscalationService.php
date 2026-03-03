<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use App\Models\UserNotification;

class TicketEscalationService
{
    public function escalateIfNeeded(Ticket $ticket): bool
    {
        if (! $ticket->shouldEscalate() || $ticket->escalated_at) {
            return false;
        }

        $ticket->escalated_at = now();
        $ticket->saveQuietly();

        $this->notifyAdmins(
            'ticket_escalated',
            'Ticket diekskalasi',
            "Ticket {$ticket->code} membutuhkan perhatian (SLA {$ticket->slaHealth()}).",
            ['ticket_code' => $ticket->code, 'sla_health' => $ticket->slaHealth()],
        );

        $this->createNotification(
            $ticket->user_id,
            'ticket_escalated',
            'Ticket Anda diprioritaskan',
            "Ticket {$ticket->code} sedang diprioritaskan oleh tim support.",
            ['ticket_code' => $ticket->code],
        );

        return true;
    }

    private function notifyAdmins(string $type, string $title, string $body, array $data = []): void
    {
        $adminIds = User::query()->where('role', 'admin')->pluck('id');
        foreach ($adminIds as $adminId) {
            $this->createNotification($adminId, $type, $title, $body, $data);
        }
    }

    private function createNotification(int $userId, string $type, string $title, string $body, array $data = []): void
    {
        UserNotification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ]);
    }
}
