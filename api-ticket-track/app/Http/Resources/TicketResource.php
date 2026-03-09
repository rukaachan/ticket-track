<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $attachmentsCount = isset($this->attachments_count)
            ? (int) $this->attachments_count
            : ($this->relationLoaded('attachments') ? $this->attachments->count() : 0);

        return [
            'id' => $this->id,
            'user' => new UserResource($this->user),
            'assigned_to' => $this->assignedTo
                ? new UserResource($this->assignedTo)
                : null,
            'code' => $this->code,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'priority' => $this->priority,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'completed_at' => $this->completed_at,
            'escalated_at' => $this->escalated_at,
            'is_escalated' => $this->escalated_at !== null,
            'sla_target_hours' => $this->slaTargetHours(),
            'sla_remaining_hours' => $this->slaRemainingHours(),
            'sla_health' => $this->slaHealth(),
            'ticket_replies_count' => (int) ($this->ticket_replies_count ?? 0),
            'attachments_count' => $attachmentsCount,
            'attachments' => TicketAttachmentResource::collection(
                $this->whenLoaded('attachments'),
            ),
            'ticket_replies' => TicketReplyResource::collection(
                $this->whenLoaded('ticketReplies'),
            ),
            'events' => TicketEventResource::collection(
                $this->whenLoaded('ticketEvents'),
            ),
            'feedback' => new TicketFeedbackResource(
                $this->whenLoaded('feedback'),
            ),
        ];
    }
}
