<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketReply extends Model
{
    protected $fillable = ['ticket_id', 'user_id', 'content'];

    protected static function booted(): void
    {
        static::created(function (TicketReply $reply) {
            $reply->ticket->ticketEvents()->create([
                'user_id' => $reply->user_id,
                'type' => 'reply_added',
                'metadata' => [
                    'reply_id' => $reply->id,
                ],
            ]);
        });
    }

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
