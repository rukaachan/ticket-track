<?php

namespace App\Services;

use App\Http\Resources\DashboardRecentTicketResource;
use App\Models\Ticket;
use App\Models\TicketFeedback;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardStatisticsService
{
    private const CACHE_TTL_SECONDS = 15;

    public function getStatisticsForUser(?User $user): array
    {
        $cacheKey = sprintf('dashboard:overview:%s', $user?->id ?? 'guest');

        return Cache::remember($cacheKey, now()->addSeconds(self::CACHE_TTL_SECONDS), function () use ($user) {
            $baseQuery = $this->scopedTicketQuery($user);

            $ticketAggregates = (clone $baseQuery)
                ->selectRaw('COUNT(*) as total_tickets')
                ->selectRaw("SUM(CASE WHEN status != 'resolved' THEN 1 ELSE 0 END) as active_tickets")
                ->selectRaw("SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open_tickets")
                ->selectRaw("SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_tickets")
                ->selectRaw("SUM(CASE WHEN status = 'onprogress' THEN 1 ELSE 0 END) as onprogress_tickets")
                ->selectRaw("SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_tickets")
                ->first();

            $scopedTicketIds = (clone $baseQuery)->select('id');
            $csatQuery = TicketFeedback::query()->whereIn('ticket_id', $scopedTicketIds);

            return [
                'total_tickets' => (int) ($ticketAggregates->total_tickets ?? 0),
                'active_tickets' => (int) ($ticketAggregates->active_tickets ?? 0),
                'open_tickets' => (int) ($ticketAggregates->open_tickets ?? 0),
                'resolved_tickets' => (int) ($ticketAggregates->resolved_tickets ?? 0),
                'avg_resolution_time' => max(0, round($this->averageResolutionHours($baseQuery) ?? 0)),
                'avg_first_response_time_hours' => max(0, round($this->averageFirstResponseHours($baseQuery) ?? 0)),
                'overdue_tickets' => $this->overdueTicketCount($baseQuery),
                'csat_avg' => round((float) ($csatQuery->avg('rating') ?? 0), 2),
                'csat_total' => $csatQuery->count(),
                'status_distribution' => [
                    'open' => (int) ($ticketAggregates->open_tickets ?? 0),
                    'onprogress' => (int) ($ticketAggregates->onprogress_tickets ?? 0),
                    'resolved' => (int) ($ticketAggregates->resolved_tickets ?? 0),
                    'rejected' => (int) ($ticketAggregates->rejected_tickets ?? 0),
                ],
                'unread_notification_count' => $this->unreadNotificationCount($user),
            ];
        });
    }

    public function getRecentTicketsForUser(?User $user): array
    {
        $cacheKey = sprintf('dashboard:recent-tickets:%s', $user?->id ?? 'guest');

        return Cache::remember($cacheKey, now()->addSeconds(self::CACHE_TTL_SECONDS), function () use ($user) {
            $baseQuery = $this->scopedTicketQuery($user);

            return DashboardRecentTicketResource::collection(
                (clone $baseQuery)
                    ->select([
                        'id',
                        'code',
                        'title',
                        'status',
                        'created_at',
                    ])
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id')
                    ->limit(3)
                    ->get(),
            )->resolve();
        });
    }

    private function scopedTicketQuery(?User $user): Builder
    {
        $baseQuery = Ticket::query();

        if ($user?->role === 'user') {
            $baseQuery->where('user_id', $user->id);
        }

        return $baseQuery;
    }

    private function averageResolutionHours(Builder $baseQuery): float|int|null
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            return (clone $baseQuery)
                ->where('status', 'resolved')
                ->whereNotNull('completed_at')
                ->selectRaw('AVG((julianday(completed_at) - julianday(created_at)) * 24) as aggregate')
                ->value('aggregate');
        }

        if ($driver === 'mysql') {
            return (clone $baseQuery)
                ->where('status', 'resolved')
                ->whereNotNull('completed_at')
                ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, completed_at)) as aggregate')
                ->value('aggregate');
        }

        return (clone $baseQuery)
            ->where('status', 'resolved')
            ->whereNotNull('completed_at')
            ->get(['created_at', 'completed_at'])
            ->avg(fn (Ticket $ticket) => $ticket->created_at->diffInHours($ticket->completed_at, false));
    }

    private function averageFirstResponseHours(Builder $baseQuery): float|int|null
    {
        $driver = DB::connection()->getDriverName();
        $firstReplies = DB::table('ticket_replies')
            ->selectRaw('ticket_id, MIN(created_at) as first_reply_at')
            ->groupBy('ticket_id');

        if ($driver === 'sqlite') {
            return (clone $baseQuery)
                ->joinSub($firstReplies, 'first_replies', function ($join) {
                    $join->on('tickets.id', '=', 'first_replies.ticket_id');
                })
                ->selectRaw('AVG((julianday(first_replies.first_reply_at) - julianday(tickets.created_at)) * 24) as aggregate')
                ->value('aggregate');
        }

        if ($driver === 'mysql') {
            return (clone $baseQuery)
                ->joinSub($firstReplies, 'first_replies', function ($join) {
                    $join->on('tickets.id', '=', 'first_replies.ticket_id');
                })
                ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, tickets.created_at, first_replies.first_reply_at)) as aggregate')
                ->value('aggregate');
        }

        return (clone $baseQuery)
            ->joinSub($firstReplies, 'first_replies', function ($join) {
                $join->on('tickets.id', '=', 'first_replies.ticket_id');
            })
            ->get(['tickets.created_at', 'first_replies.first_reply_at'])
            ->avg(fn ($ticket) => Carbon::parse($ticket->created_at)->diffInHours(Carbon::parse($ticket->first_reply_at), false));
    }

    private function overdueTicketCount(Builder $baseQuery): int
    {
        return (clone $baseQuery)
            ->where('status', '!=', 'resolved')
            ->where(function (Builder $query) {
                $query
                    ->where(fn (Builder $builder) => $builder
                        ->where('priority', 'high')
                        ->where('created_at', '<=', Carbon::now()->subHours(8)))
                    ->orWhere(fn (Builder $builder) => $builder
                        ->where('priority', 'medium')
                        ->where('created_at', '<=', Carbon::now()->subHours(24)))
                    ->orWhere(fn (Builder $builder) => $builder
                        ->where('priority', 'low')
                        ->where('created_at', '<=', Carbon::now()->subHours(72)));
            })
            ->count();
    }

    private function unreadNotificationCount(?User $user): int
    {
        if (! $user) {
            return 0;
        }

        return UserNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();
    }
}
