<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketFeedback;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardStatisticsService
{
    public function __construct(private TicketEscalationService $ticketEscalationService) {}

    public function getStatisticsForUser(?User $user): array
    {
        $baseQuery = Ticket::query();

        if ($user?->role === 'user') {
            $baseQuery->where('user_id', $user->id);
        }

        (clone $baseQuery)
            ->where('status', '!=', 'resolved')
            ->get()
            ->each(fn (Ticket $ticket) => $this->ticketEscalationService->escalateIfNeeded($ticket));

        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $ticketIds = (clone $baseQuery)->pluck('id');
        $csatQuery = TicketFeedback::query()->whereIn('ticket_id', $ticketIds);

        return [
            'total_tickets' => (clone $baseQuery)->count(),
            'active_tickets' => (clone $baseQuery)->where('status', '!=', 'resolved')->count(),
            'open_tickets' => (clone $baseQuery)->where('status', 'open')->count(),
            'resolved_tickets' => (clone $baseQuery)->where('status', 'resolved')->count(),
            'avg_resolution_time' => max(0, round($this->averageResolutionHours($baseQuery) ?? 0)),
            'avg_first_response_time_hours' => max(0, round($this->averageFirstResponseHours($baseQuery) ?? 0)),
            'overdue_tickets' => $this->overdueTicketCount($baseQuery),
            'csat_avg' => round((float) ($csatQuery->avg('rating') ?? 0), 2),
            'csat_total' => $csatQuery->count(),
            'status_distribution' => [
                'open' => (int) ($statusCounts['open'] ?? 0),
                'onprogress' => (int) ($statusCounts['onprogress'] ?? 0),
                'resolved' => (int) ($statusCounts['resolved'] ?? 0),
                'rejected' => (int) ($statusCounts['rejected'] ?? 0),
            ],
        ];
    }

    private function averageResolutionHours(Builder $baseQuery): float|int|null
    {
        return (clone $baseQuery)
            ->where('status', 'resolved')
            ->whereNotNull('completed_at')
            ->get(['created_at', 'completed_at'])
            ->avg(fn (Ticket $ticket) => $ticket->created_at->diffInHours($ticket->completed_at, false));
    }

    private function averageFirstResponseHours(Builder $baseQuery): float|int|null
    {
        return $this->firstResponseSamples($baseQuery)->avg();
    }

    private function firstResponseSamples(Builder $baseQuery): Collection
    {
        return (clone $baseQuery)
            ->whereHas('ticketReplies')
            ->with(['ticketReplies' => fn ($query) => $query->orderBy('created_at', 'asc')])
            ->get(['id', 'created_at'])
            ->map(function (Ticket $ticket) {
                $firstReply = $ticket->ticketReplies->first();

                if (! $firstReply) {
                    return null;
                }

                return $ticket->created_at->diffInHours($firstReply->created_at, false);
            })
            ->filter(static fn ($value) => is_int($value) || is_float($value));
    }

    private function overdueTicketCount(Builder $baseQuery): int
    {
        return (clone $baseQuery)
            ->where('status', '!=', 'resolved')
            ->get(['priority', 'created_at'])
            ->filter(function (Ticket $ticket) {
                $target = match ($ticket->priority) {
                    'high' => 8,
                    'medium' => 24,
                    default => 72,
                };

                return now()->greaterThan($ticket->created_at->copy()->addHours($target));
            })
            ->count();
    }
}
