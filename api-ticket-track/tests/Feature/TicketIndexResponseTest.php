<?php

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('ticket index returns lightweight payload with replies count', function () {
    $admin = User::factory()->create();
    $admin->role = 'admin';
    $admin->save();

    $ticket = Ticket::create([
        'user_id' => $admin->id,
        'code' => 'TIC-123456',
        'title' => 'Test Ticket',
        'description' => 'Testing lightweight index payload',
        'priority' => 'medium',
        'status' => 'open',
    ]);

    TicketReply::create([
        'ticket_id' => $ticket->id,
        'user_id' => $admin->id,
        'content' => 'Reply 1',
    ]);

    TicketReply::create([
        'ticket_id' => $ticket->id,
        'user_id' => $admin->id,
        'content' => 'Reply 2',
    ]);

    Sanctum::actingAs($admin);

    $response = $this->getJson('/api/tickets');

    $response->assertOk();
    $response->assertJsonPath('data.0.ticket_replies_count', 2);
    $response->assertJsonMissingPath('data.0.ticket_replies');
});
