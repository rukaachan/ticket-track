<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Ticket extends Model
{
    protected $fillable = [
        'user_id',
        'assigned_to',
        'code',
        'title',
        'description',
        'status',
        'priority',
        'completed_at',
        'escalated_at',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'escalated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Ticket $ticket) {
            $ticket->ticketEvents()->create([
                'user_id' => $ticket->user_id,
                'type' => 'ticket_created',
                'metadata' => [
                    'status' => $ticket->status,
                    'priority' => $ticket->priority,
                ],
            ]);
        });

        static::updated(function (Ticket $ticket) {
            if (! $ticket->wasChanged('status')) {
                if (! $ticket->wasChanged('assigned_to')) {
                    return;
                }

                $ticket->ticketEvents()->create([
                    'user_id' => auth()->id(),
                    'type' => 'assigned',
                    'metadata' => [
                        'from' => $ticket->getOriginal('assigned_to'),
                        'to' => $ticket->assigned_to,
                    ],
                ]);

                return;
            }

            $ticket->ticketEvents()->create([
                'user_id' => auth()->id(),
                'type' => 'status_changed',
                'metadata' => [
                    'from' => $ticket->getOriginal('status'),
                    'to' => $ticket->status,
                ],
            ]);
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function ticketReplies()
    {
        return $this->hasMany(TicketReply::class);
    }

    public function ticketEvents()
    {
        return $this->hasMany(TicketEvent::class);
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function feedback()
    {
        return $this->hasOne(TicketFeedback::class);
    }

    public function attachments()
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function slaTargetHours(): int
    {
        return match ($this->priority) {
            'high' => 8,
            'medium' => 24,
            default => 72,
        };
    }

    public function slaRemainingHours(): int
    {
        if ($this->status === 'resolved') {
            return 0;
        }

        $deadline = $this->created_at->copy()->addHours($this->slaTargetHours());

        return Carbon::now()->diffInHours($deadline, false);
    }

    public function slaHealth(): string
    {
        if ($this->status === 'resolved') {
            return 'resolved';
        }

        $remaining = $this->slaRemainingHours();
        if ($remaining < 0) {
            return 'breached';
        }

        $warningThreshold = max(2, (int) ceil($this->slaTargetHours() * 0.25));
        if ($remaining <= $warningThreshold) {
            return 'warning';
        }

        return 'on_track';
    }

    public function shouldEscalate(): bool
    {
        return in_array($this->slaHealth(), ['warning', 'breached'], true) &&
            $this->status !== 'resolved';
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }
}
