<?php

namespace App\Http\Controllers;

use App\Http\Requests\TicketAssignRequest;
use App\Http\Requests\TicketAttachmentUploadRequest;
use App\Http\Requests\TicketFeedbackStoreRequest;
use App\Http\Requests\TicketReplyStoreRequest;
use App\Http\Requests\TicketStoreRequest;
use App\Http\Requests\TicketViewStoreRequest;
use App\Http\Resources\TicketEventResource;
use App\Http\Resources\TicketReplyResource;
use App\Http\Resources\TicketResource;
use App\Http\Resources\TicketViewResource;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketView;
use App\Services\TicketEscalationService;
use App\Services\TicketIndexService;
use App\Services\TicketWorkflowService;
use App\Support\ApiErrorResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TicketController extends Controller
{
    public function __construct(
        private TicketEscalationService $ticketEscalationService,
        private TicketIndexService $ticketIndexService,
        private TicketWorkflowService $ticketWorkflowService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Ticket::class);

        $tickets = $this->ticketIndexService->paginate($request);

        return response()->json([
            'message' => 'Daftar tiket berhasil dimuat',
            'data' => TicketResource::collection($tickets->getCollection()),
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
            'attachments.user',
            'ticketReplies.user',
            'ticketEvents' => fn ($query) => $query->with('user')->orderBy('created_at', 'desc')->orderBy('id', 'desc'),
        ]);

        return response()->json([
            'message' => 'Detail tiket berhasil dimuat',
            'data' => new TicketResource($ticket),
        ]);
    }

    public function store(TicketStoreRequest $request): JsonResponse
    {
        $ticket = $this->ticketWorkflowService->createTicket($request);

        return response()->json([
            'message' => 'Tiket berhasil dibuat',
            'data' => new TicketResource($ticket),
        ], 201);
    }

    public function storeReply(TicketReplyStoreRequest $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('reply', $ticket);

        /** @var \App\Models\User $actor */
        $actor = $request->user();

        $ticketReply = $this->ticketWorkflowService->addReply(
            $ticket,
            $actor,
            $request->validated(),
        );

        return response()->json([
            'message' => 'Balasan berhasil dikirim',
            'data' => new TicketReplyResource($ticketReply),
        ], 201);
    }

    public function uploadAttachment(TicketAttachmentUploadRequest $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('reply', $ticket);

        /** @var \App\Models\User $actor */
        $actor = $request->user();

        $attachment = $this->ticketWorkflowService->uploadAttachment(
            $ticket,
            $actor,
            $request->file('file'),
        );

        return response()->json([
            'message' => 'Lampiran berhasil diunggah',
            'data' => [
                'id' => $attachment->id,
                'ticket_id' => $attachment->ticket_id,
                'original_name' => $attachment->original_name,
                'mime_type' => $attachment->mime_type,
                'size' => $attachment->size,
                'created_at' => $attachment->created_at,
            ],
        ], 201);
    }

    public function downloadAttachment(Request $request, Ticket $ticket, TicketAttachment $attachment)
    {
        $this->authorize('view', $ticket);

        if ($attachment->ticket_id !== $ticket->id) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($attachment->path)) {
            abort(404);
        }

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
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
            'message' => 'Riwayat aktivitas tiket berhasil dimuat',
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
            'message' => 'Daftar tampilan tiket berhasil dimuat',
            'data' => TicketViewResource::collection($views),
        ]);
    }

    public function storeView(TicketViewStoreRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $view = TicketView::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'filters' => $validated['filters'],
        ]);

        return response()->json([
            'message' => 'Tampilan tiket berhasil disimpan',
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
            'message' => 'Tampilan tiket berhasil dihapus',
        ]);
    }

    public function assign(TicketAssignRequest $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('assign', $ticket);

        $assigneeId = $request->validated('assignee_id');

        if ($assigneeId !== null && ! $this->ticketWorkflowService->resolveAdminAssignee($assigneeId)) {
            return ApiErrorResponse::make(
                request: $request,
                status: 422,
                code: 'VALIDATION_FAILED',
                message: 'Pilih admin penanggung jawab yang valid.',
                errors: ['assignee_id' => ['Pilih admin penanggung jawab yang valid.']],
            );
        }

        $updatedTicket = $this->ticketWorkflowService->assignTicket($ticket, $assigneeId);

        return response()->json([
            'message' => 'Penugasan tiket berhasil diperbarui',
            'data' => new TicketResource($updatedTicket),
        ]);
    }

    public function submitFeedback(TicketFeedbackStoreRequest $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('feedback', $ticket);

        if ($ticket->status !== 'resolved') {
            return ApiErrorResponse::make(
                request: $request,
                status: 422,
                code: 'VALIDATION_FAILED',
                message: 'Anda hanya bisa mengirim penilaian setelah tiket selesai.',
            );
        }

        /** @var \App\Models\User $actor */
        $actor = $request->user();

        $feedback = $this->ticketWorkflowService->submitFeedback(
            $ticket,
            $actor,
            $request->validated(),
        );

        return response()->json([
            'message' => 'Penilaian berhasil dikirim',
            'data' => [
                'id' => $feedback->id,
                'rating' => $feedback->rating,
                'comment' => $feedback->comment,
                'created_at' => $feedback->created_at,
            ],
        ], 201);
    }
}
