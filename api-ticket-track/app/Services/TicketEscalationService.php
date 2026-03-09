<?php

namespace App\Services;

use App\Models\Ticket;

class TicketEscalationService
{
    public function __construct(private TicketNotificationService $ticketNotificationService) {}

    public function escalateIfNeeded(Ticket $ticket): bool
    {
        if (! $ticket->shouldEscalate() || $ticket->escalated_at) {
            return false;
        }

        $ticket->escalated_at = now();
        $ticket->saveQuietly();

        $this->ticketNotificationService->notifyEscalated($ticket);

        return true;
    }

    /**
     * @param iterable<Ticket> $tickets
     */
    public function escalateCollection(iterable $tickets): void
    {
        foreach ($tickets as $ticket) {
            $this->escalateIfNeeded($ticket);
        }
    }
}
