<?php

namespace App\Services;

use App\Http\Requests\TicketStoreRequest;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketFeedback;
use App\Models\TicketReply;
use App\Models\User;
use App\Support\ApiErrorResponseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class TicketWorkflowService
{
    public function __construct(
        private TicketEscalationService $ticketEscalationService,
        private TicketNotificationService $ticketNotificationService,
    ) {}

    public function createTicket(TicketStoreRequest $request): Ticket
    {
        $ticket = DB::transaction(function () use ($request) {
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
        });

        $ticket->load(['user', 'assignedTo', 'ticketReplies.user']);
        $this->ticketNotificationService->notifyTicketCreated($ticket);

        return $ticket;
    }

    public function addReply(Ticket $ticket, User $actor, array $data): TicketReply
    {
        return DB::transaction(function () use ($ticket, $actor, $data) {
            $reply = new TicketReply;
            $reply->ticket_id = $ticket->id;
            $reply->user_id = $actor->id;
            $reply->content = $data['content'];
            $reply->save();

            $this->applyReplyStatusChange($ticket, $data['status'] ?? null);
            $this->ticketEscalationService->escalateIfNeeded($ticket);
            $this->ticketNotificationService->notifyReplyParticipants($ticket, $actor->id, $data['status'] ?? null);

            return $reply->load('user');
        });
    }

    public function uploadAttachment(Ticket $ticket, User $actor, UploadedFile $file): TicketAttachment
    {
        $storedName = uniqid('att_', true).'_'.$file->getClientOriginalName();
        $path = $file->storeAs("ticket-attachments/{$ticket->id}", $storedName, 'local');

        return TicketAttachment::create([
            'ticket_id' => $ticket->id,
            'user_id' => $actor->id,
            'original_name' => $file->getClientOriginalName(),
            'stored_name' => $storedName,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize() ?: 0,
            'path' => $path,
        ])->load('user');
    }

    public function resolveAdminAssignee(?int $assigneeId): ?User
    {
        if ($assigneeId === null) {
            return null;
        }

        return User::query()
            ->where('id', $assigneeId)
            ->where('role', 'admin')
            ->first();
    }

    public function assignTicket(Ticket $ticket, ?int $assigneeId): Ticket
    {
        if ($assigneeId !== null && ! $this->resolveAdminAssignee($assigneeId)) {
            throw ApiErrorResponseException::fromPayload(
                status: 422,
                code: 'VALIDATION_FAILED',
                message: 'Pilih admin penanggung jawab yang valid.',
                errors: ['assignee_id' => ['Pilih admin penanggung jawab yang valid.']],
            );
        }

        $ticket->assigned_to = $assigneeId;
        $ticket->save();
        $ticket->load(['user', 'assignedTo']);

        $this->ticketNotificationService->notifyAssignmentUpdated($ticket, $assigneeId);

        return $ticket;
    }

    public function submitFeedback(Ticket $ticket, User $actor, array $data): TicketFeedback
    {
        $feedback = TicketFeedback::updateOrCreate(
            ['ticket_id' => $ticket->id],
            [
                'user_id' => $actor->id,
                'rating' => $data['rating'],
                'comment' => $data['comment'] ?? null,
            ],
        );

        $this->ticketNotificationService->notifyFeedbackReceived($ticket, $feedback->rating);

        return $feedback->load('user');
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

    private function generateUniqueCode(): string
    {
        do {
            $code = 'TIC-'.random_int(100000, 999999);
        } while (Ticket::query()->where('code', $code)->exists());

        return $code;
    }
}
