<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TicketIndexService
{
    private const SORT_COLUMNS = ['created_at', 'updated_at', 'priority', 'status'];

    public function __construct(private TicketEscalationService $ticketEscalationService) {}

    public function paginate(Request $request): LengthAwarePaginator
    {
        $query = Ticket::query()
            ->with(['user', 'assignedTo'])
            ->withCount('attachments')
            ->withCount('ticketReplies')
            ->orderBy('created_at', 'desc');

        $this->applyFilters($query, $request);
        $this->applySorting($query, $request);

        if ($request->user()?->role === 'user') {
            $query->where('user_id', $request->user()->id);
        }

        $perPage = max(1, min(100, $request->integer('per_page', 10)));
        $tickets = $query->paginate($perPage)->withQueryString();

        $tickets->getCollection()->each(
            fn (Ticket $ticket) => $this->ticketEscalationService->escalateIfNeeded($ticket),
        );

        return $tickets;
    }

    private function applyFilters(Builder $query, Request $request): void
    {
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function (Builder $builder) use ($search) {
                $builder
                    ->where('code', 'like', '%'.$search.'%')
                    ->orWhere('title', 'like', '%'.$search.'%');
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority')->toString());
        }

        if ($request->filled('created_from')) {
            $query->where('created_at', '>=', Carbon::parse($request->string('created_from')->toString())->startOfDay());
        }

        if ($request->filled('created_to')) {
            $query->where('created_at', '<=', Carbon::parse($request->string('created_to')->toString())->endOfDay());
        }

        if ($request->filled('assigned_to')) {
            if ($request->string('assigned_to')->toString() === 'me') {
                $query->where('assigned_to', $request->user()?->id);
            } else {
                $query->where('assigned_to', $request->integer('assigned_to'));
            }
        }

        if ($request->boolean('escalated')) {
            $query->whereNotNull('escalated_at');
        }
    }

    private function applySorting(Builder $query, Request $request): void
    {
        $sortBy = $request->string('sort_by')->toString();
        $sortDirection = strtolower($request->string('sort_direction', 'desc')->toString());

        if (! in_array($sortBy, self::SORT_COLUMNS, true)) {
            return;
        }

        $direction = $sortDirection === 'asc' ? 'asc' : 'desc';
        $query->reorder()->orderBy($sortBy, $direction);
    }
}
