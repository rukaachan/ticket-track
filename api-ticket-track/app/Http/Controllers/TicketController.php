<?php

namespace App\Http\Controllers;

use App\Http\Requests\TicketReplyStoreRequest;
use App\Http\Requests\TicketStoreRequest;
use App\Http\Resources\TicketEventResource;
use App\Http\Resources\TicketReplyResource;
use App\Http\Resources\TicketResource;
use App\Http\Resources\TicketViewResource;
use App\Models\Ticket;
use App\Models\TicketFeedback;
use App\Models\TicketReply;
use App\Models\TicketView;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\TicketEscalationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TicketController extends Controller
{
    private const INDEX_SORT_COLUMNS = ['created_at', 'updated_at', 'priority', 'status'];

    public function __construct(private TicketEscalationService $ticketEscalationService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Ticket::class);

        $query = $this->buildIndexQuery($request);

        $perPage = max(1, min(100, $request->integer('per_page', 10)));
        $tickets = $query->paginate($perPage)->withQueryString();
        $ticketItems = $tickets->getCollection();
        $ticketItems->each(fn (Ticket $ticket) => $this->ticketEscalationService->escalateIfNeeded($ticket));

        return response()->json([
            'message' => 'Tickets fetched successfully',
            'data' => TicketResource::collection($ticketItems->all()),
            'meta' => [
                'current_page' => $tickets->currentPage(),
                'last_page' => $tickets->lastPage(),
                'per_page' => $tickets->perPage(),
                'total' => $tickets->total(),
            ],
        ]);
    }

    public function show(Ticket $ticket): JsonResponse
    {
        $this->authorize('view', $ticket);
        $this->ticketEscalationService->escalateIfNeeded($ticket);

        $ticket->load([
            'user',
            'assignedTo',
            'feedback.user',
            'ticketReplies.user',
            'ticketEvents' => fn ($query) => $query->with('user')->orderBy('created_at', 'desc')->orderBy('id', 'desc'),
        ]);

        return response()->json([
            'message' => 'Ticket fetched successfully',
            'data' => new TicketResource($ticket),
        ]);
    }

    public function store(TicketStoreRequest $request): JsonResponse
    {
        $ticket = DB::transaction(fn () => $this->createTicketFromRequest($request));

        $ticket->load(['user', 'ticketReplies.user']);

        $this->notifyAdmins(
            'ticket_created',
            'Tiket baru dibuat',
            "Ticket {$ticket->code} dibuat oleh {$ticket->user->name}.",
            ['ticket_code' => $ticket->code],
        );

        return response()->json([
            'message' => 'Ticket created successfully',
            'data' => new TicketResource($ticket),
        ], 201);
    }

    public function storeReply(TicketReplyStoreRequest $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('reply', $ticket);

        $data = $request->validated();

        $ticketReply = DB::transaction(function () use ($data, $request, $ticket) {
            $reply = new TicketReply;
            $reply->ticket_id = $ticket->id;
            $reply->user_id = $request->user()->id;
            $reply->content = $data['content'];
            $reply->save();

            $this->applyReplyStatusChange($ticket, $data['status'] ?? null);

            $this->ticketEscalationService->escalateIfNeeded($ticket);

            $this->dispatchReplyNotifications($ticket, $request->user()->id, $data['status'] ?? null);

            return $reply;
        });

        return response()->json([
            'message' => 'Reply created successfully',
            'data' => new TicketReplyResource($ticketReply->load('user')),
        ], 201);
    }

    public function events(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('view', $ticket);

        $events = $ticket
            ->ticketEvents()
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'message' => 'Ticket events fetched successfully',
            'data' => TicketEventResource::collection($events),
        ]);
    }

    public function indexViews(Request $request): JsonResponse
    {
        $views = TicketView::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'message' => 'Ticket views fetched successfully',
            'data' => TicketViewResource::collection($views),
        ]);
    }

    public function storeView(Request $request): JsonResponse
    {
        $validated = $this->validateViewStoreRequest($request);

        $view = TicketView::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'filters' => $validated['filters'],
        ]);

        return response()->json([
            'message' => 'Ticket view saved successfully',
            'data' => new TicketViewResource($view),
        ], 201);
    }

    public function destroyView(Request $request, TicketView $view): JsonResponse
    {
        if ($view->user_id !== $request->user()->id) {
            abort(403);
        }

        $view->delete();

        return response()->json([
            'message' => 'Ticket view deleted successfully',
        ]);
    }

    public function assign(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('assign', $ticket);

        $validated = $request->validate([
            'assignee_id' => 'nullable|exists:users,id',
        ]);

        $assigneeId = $validated['assignee_id'] ?? null;

        if ($assigneeId !== null) {
            $assignee = User::where('id', $assigneeId)
                ->where('role', 'admin')
                ->first();

            if (! $assignee) {
                return response()->json([
                    'message' => 'Assignee must be an admin user',
                    'data' => null,
                ], 422);
            }
        }

        $ticket->assigned_to = $assigneeId;
        $ticket->save();

        if ($assigneeId) {
            $this->createNotification(
                $assigneeId,
                'ticket_assigned',
                'Tiket ditugaskan',
                "Anda ditugaskan ke ticket {$ticket->code}.",
                ['ticket_code' => $ticket->code],
            );
        }

        $this->createNotification(
            $ticket->user_id,
            'ticket_assigned',
            'Penanggung jawab diperbarui',
            "Penanggung jawab untuk ticket {$ticket->code} telah diperbarui.",
            ['ticket_code' => $ticket->code],
        );

        return response()->json([
            'message' => 'Ticket assignment updated successfully',
            'data' => new TicketResource($ticket->fresh(['user', 'assignedTo'])),
        ]);
    }

    public function submitFeedback(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('feedback', $ticket);

        if ($ticket->status !== 'resolved') {
            return response()->json([
                'message' => 'Feedback can only be submitted for resolved tickets',
                'data' => null,
            ], 422);
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $feedback = TicketFeedback::updateOrCreate(
            ['ticket_id' => $ticket->id],
            [
                'user_id' => $request->user()->id,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ],
        );

        $this->notifyAdmins(
            'ticket_feedback',
            'Feedback baru diterima',
            "Ticket {$ticket->code} menerima rating {$feedback->rating}/5.",
            ['ticket_code' => $ticket->code, 'rating' => $feedback->rating],
        );

        return response()->json([
            'message' => 'Feedback submitted successfully',
            'data' => [
                'id' => $feedback->id,
                'rating' => $feedback->rating,
                'comment' => $feedback->comment,
                'created_at' => $feedback->created_at,
            ],
        ], 201);
    }

    private function dispatchReplyNotifications(Ticket $ticket, int $actorId, ?string $newStatus): void
    {
        if ($actorId !== $ticket->user_id) {
            $this->createNotification(
                $ticket->user_id,
                'ticket_reply',
                'Balasan baru pada tiket Anda',
                "Ada balasan baru untuk ticket {$ticket->code}.",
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
                "Ada balasan baru untuk ticket {$ticket->code}.",
                ['ticket_code' => $ticket->code],
            );
        }

        if ($newStatus !== null) {
            $this->createNotification(
                $ticket->user_id,
                'ticket_status_changed',
                'Status tiket diperbarui',
                "Status ticket {$ticket->code} berubah menjadi {$newStatus}.",
                ['ticket_code' => $ticket->code, 'status' => $newStatus],
            );
        }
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

    private function generateUniqueCode(): string
    {
        do {
            $code = 'TIC-'.random_int(100000, 999999);
        } while (Ticket::where('code', $code)->exists());

        return $code;
    }

    private function buildIndexQuery(Request $request)
    {
        $query = Ticket::query()
            ->with(['user', 'assignedTo'])
            ->withCount('ticketReplies')
            ->orderBy('created_at', 'desc');

        $this->applyIndexFilters($query, $request);
        $this->applyIndexSorting($query, $request);

        if ($request->user()?->role === 'user') {
            $query->where('user_id', $request->user()->id);
        }

        return $query;
    }

    private function applyIndexFilters($query, Request $request): void
    {
        if ($request->filled('search')) {
            $query->where(function ($builder) use ($request) {
                $builder
                    ->where('code', 'like', '%'.$request->string('search').'%')
                    ->orWhere('title', 'like', '%'.$request->string('search').'%');
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority'));
        }

        if ($request->filled('created_from')) {
            $query->whereDate('created_at', '>=', $request->string('created_from'));
        }

        if ($request->filled('created_to')) {
            $query->whereDate('created_at', '<=', $request->string('created_to'));
        }

        if ($request->filled('assigned_to')) {
            if ($request->string('assigned_to')->toString() === 'me') {
                $query->where('assigned_to', $request->user()->id);
            } else {
                $query->where('assigned_to', $request->integer('assigned_to'));
            }
        }

        if ($request->boolean('escalated')) {
            $query->whereNotNull('escalated_at');
        }
    }

    private function applyIndexSorting($query, Request $request): void
    {
        $sortBy = $request->string('sort_by')->toString();
        $sortDirection = strtolower($request->string('sort_direction', 'desc')->toString());

        if (! in_array($sortBy, self::INDEX_SORT_COLUMNS, true)) {
            return;
        }

        $direction = $sortDirection === 'asc' ? 'asc' : 'desc';
        $query->reorder()->orderBy($sortBy, $direction);
    }

    private function createTicketFromRequest(TicketStoreRequest $request): Ticket
    {
        $data = $request->validated();

        $ticket = new Ticket;
        $ticket->user_id = $request->user()->id;
        $ticket->assigned_to = null;
        $ticket->code = $this->generateUniqueCode();
        $ticket->title = $data['title'];
        $ticket->description = $data['description'];
        $ticket->priority = $data['priority'];
        $ticket->save();

        return $ticket;
    }

    private function applyReplyStatusChange(Ticket $ticket, ?string $status): void
    {
        if ($status === null) {
            return;
        }

        $ticket->status = $status;
        $ticket->completed_at = $status === 'resolved' ? now() : null;
        $ticket->save();
    }

    private function validateViewStoreRequest(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:80',
            'filters' => 'required|array',
            'filters.search' => 'nullable|string|max:255',
            'filters.status' => 'nullable|in:open,onprogress,resolved,rejected',
            'filters.priority' => 'nullable|in:low,medium,high',
            'filters.created_from' => 'nullable|date',
            'filters.created_to' => 'nullable|date',
            'filters.assigned_to' => 'nullable',
            'filters.escalated' => 'nullable',
            'filters.sort_by' => 'nullable|in:created_at,updated_at,priority,status',
            'filters.sort_direction' => 'nullable|in:asc,desc',
        ]);
    }
}
