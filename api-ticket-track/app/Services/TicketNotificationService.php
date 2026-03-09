<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use App\Models\UserNotification;

class TicketNotificationService
{
    public function notifyTicketCreated(Ticket $ticket): void
    {
        $this->notifyAdmins(
            'ticket_created',
            'Tiket baru dibuat',
            "Tiket {$ticket->code} dibuat oleh {$ticket->user->name}.",
            ['ticket_code' => $ticket->code],
        );
    }

    public function notifyReplyParticipants(Ticket $ticket, int $actorId, ?string $newStatus): void
    {
        if ($actorId !== $ticket->user_id) {
            $this->createNotification(
                $ticket->user_id,
                'ticket_reply',
                'Balasan baru pada tiket Anda',
                "Ada balasan baru untuk tiket {$ticket->code}.",
                ['ticket_code' => $ticket->code],
            );
        }

        $targetAdminId = $ticket->assigned_to;
        if (! $targetAdminId) {
            $targetAdminId = User::query()->where('role', 'admin')->value('id');
        }

        if ($targetAdminId && $targetAdminId !== $actorId) {
            $this->createNotification(
                $targetAdminId,
                'ticket_reply',
                'Balasan tiket baru',
                "Ada balasan baru untuk tiket {$ticket->code}.",
                ['ticket_code' => $ticket->code],
            );
        }

        if ($newStatus !== null) {
            $this->createNotification(
                $ticket->user_id,
                'ticket_status_changed',
                'Status tiket diperbarui',
                "Status tiket {$ticket->code} berubah menjadi {$this->statusLabel($newStatus)}.",
                ['ticket_code' => $ticket->code, 'status' => $newStatus],
            );
        }
    }

    public function notifyAssignmentUpdated(Ticket $ticket, ?int $assigneeId): void
    {
        if ($assigneeId) {
            $this->createNotification(
                $assigneeId,
                'ticket_assigned',
                'Tiket ditugaskan',
                "Anda ditugaskan ke tiket {$ticket->code}.",
                ['ticket_code' => $ticket->code],
            );
        }

        $this->createNotification(
            $ticket->user_id,
            'ticket_assigned',
            'Penanggung jawab diperbarui',
            "Penanggung jawab untuk tiket {$ticket->code} telah diperbarui.",
            ['ticket_code' => $ticket->code],
        );
    }

    public function notifyFeedbackReceived(Ticket $ticket, int $rating): void
    {
        $this->notifyAdmins(
            'ticket_feedback',
            'Penilaian baru diterima',
            "Tiket {$ticket->code} menerima nilai {$rating}/5.",
            ['ticket_code' => $ticket->code, 'rating' => $rating],
        );
    }

    public function notifyEscalated(Ticket $ticket): void
    {
        $this->notifyAdmins(
            'ticket_escalated',
            'Tiket mendekati/melewati SLA',
            "Tiket {$ticket->code} membutuhkan perhatian segera.",
            ['ticket_code' => $ticket->code],
        );
    }

    public function notifyAdmins(string $type, string $title, string $body, array $data = []): void
    {
        $adminIds = User::query()->where('role', 'admin')->pluck('id');

        foreach ($adminIds as $adminId) {
            $this->createNotification($adminId, $type, $title, $body, $data);
        }
    }

    public function createNotification(int $userId, string $type, string $title, string $body, array $data = []): void
    {
        UserNotification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ]);
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'open' => 'terbuka',
            'onprogress' => 'diproses',
            'resolved' => 'selesai',
            'rejected' => 'ditolak',
            default => $status,
        };
    }
}
