<?php

namespace App\Http\Controllers;

use App\Http\Resources\DashboardResource;
use App\Models\Ticket;
use App\Models\TicketFeedback;
use App\Services\TicketEscalationService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private TicketEscalationService $ticketEscalationService) {}

    public function getStatistics(Request $request)
    {
        $baseQuery = Ticket::query();
        if ($request->user()?->role === 'user') {
            $baseQuery->where('user_id', $request->user()->id);
        }

        (clone $baseQuery)
            ->where('status', '!=', 'resolved')
            ->get()
            ->each(fn (Ticket $ticket) => $this->ticketEscalationService->escalateIfNeeded($ticket));

        $totalTickets = (clone $baseQuery)->count();

        $activeTickets = (clone $baseQuery)
            ->where('status', '!=', 'resolved')
            ->count();

        $openTickets = (clone $baseQuery)->where('status', 'open')->count();

        $resolvedTickets = (clone $baseQuery)
            ->where('status', 'resolved')
            ->count();

        $avgResolutionTime = (clone $baseQuery)
            ->where('status', 'resolved')
            ->whereNotNull('completed_at')
            ->get(['created_at', 'completed_at'])
            ->avg(function ($ticket) {
                return $ticket->created_at->diffInHours($ticket->completed_at, false);
            });

        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $firstResponseSamples = (clone $baseQuery)
            ->whereHas('ticketReplies')
            ->with(['ticketReplies' => fn ($query) => $query->orderBy('created_at', 'asc')])
            ->get(['id', 'created_at'])
            ->map(function ($ticket) {
                $firstReply = $ticket->ticketReplies->first();
                if (! $firstReply) {
                    return null;
                }

                return $ticket->created_at->diffInHours($firstReply->created_at, false);
            })
            ->filter(static fn ($value) => is_int($value) || is_float($value));

        $avgFirstResponseTime = $firstResponseSamples->avg();

        $overdueTickets = (clone $baseQuery)
            ->where('status', '!=', 'resolved')
            ->get(['priority', 'created_at'])
            ->filter(function ($ticket) {
                $target = match ($ticket->priority) {
                    'high' => 8,
                    'medium' => 24,
                    default => 72,
                };

                return now()->greaterThan($ticket->created_at->copy()->addHours($target));
            })
            ->count();

        $statusDistribution = [
            'open' => (int) ($statusCounts['open'] ?? 0),
            'onprogress' => (int) ($statusCounts['onprogress'] ?? 0),
            'resolved' => (int) ($statusCounts['resolved'] ?? 0),
            'rejected' => (int) ($statusCounts['rejected'] ?? 0),
        ];

        $ticketIds = (clone $baseQuery)->pluck('id');
        $csatQuery = TicketFeedback::query()->whereIn('ticket_id', $ticketIds);
        $csatAvg = $csatQuery->avg('rating');
        $csatTotal = $csatQuery->count();

        $dashboardData = [
            'total_tickets' => $totalTickets,
            'active_tickets' => $activeTickets,
            'open_tickets' => $openTickets,
            'resolved_tickets' => $resolvedTickets,
            'avg_resolution_time' => max(0, round($avgResolutionTime ?? 0)),
            'avg_first_response_time_hours' => max(0, round($avgFirstResponseTime ?? 0)),
            'overdue_tickets' => $overdueTickets,
            'csat_avg' => round((float) ($csatAvg ?? 0), 2),
            'csat_total' => $csatTotal,
            'status_distribution' => $statusDistribution,
        ];

        return response()->json([
            'message' => 'Dashboard statistics fetched successfully',
            'data' => new DashboardResource($dashboardData),
        ]);
    }
}
