<?php

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('ticket events endpoint returns timeline events and show includes sla indicators', function () {
    Carbon::setTestNow('2026-03-01 08:00:00');

    $admin = User::factory()->create();
    $admin->role = 'admin';
    $admin->save();

    $ticket = Ticket::create([
        'user_id' => $admin->id,
        'code' => 'TIC-100001',
        'title' => 'VPN access issue',
        'description' => 'Cannot connect to VPN',
        'priority' => 'high',
        'status' => 'open',
    ]);

    Carbon::setTestNow('2026-03-01 09:00:00');

    TicketReply::create([
        'ticket_id' => $ticket->id,
        'user_id' => $admin->id,
        'content' => 'We are checking this issue.',
    ]);

    Carbon::setTestNow('2026-03-01 10:00:00');

    $ticket->status = 'onprogress';
    $ticket->save();

    Sanctum::actingAs($admin);

    $eventsResponse = $this->getJson("/api/tickets/{$ticket->code}/events");
    $eventsResponse->assertOk();
    $eventsResponse->assertJsonPath('data.0.type', 'status_changed');
    $eventsResponse->assertJsonPath('data.1.type', 'reply_added');
    $eventsResponse->assertJsonPath('data.2.type', 'ticket_created');

    Carbon::setTestNow('2026-03-01 14:00:00');

    $showResponse = $this->getJson("/api/tickets/{$ticket->code}");
    $showResponse->assertOk();
    $showResponse->assertJsonPath('data.sla_target_hours', 8);
    $showResponse->assertJsonPath('data.sla_health', 'warning');
});

test('saved views are persisted and dashboard returns extra visibility metrics', function () {
    Carbon::setTestNow('2026-03-01 12:00:00');

    $admin = User::factory()->create();
    $admin->role = 'admin';
    $admin->save();

    $user = User::factory()->create();
    $user->role = 'user';
    $user->save();

    $oldTicket = Ticket::create([
        'user_id' => $user->id,
        'code' => 'TIC-100002',
        'title' => 'Email not syncing',
        'description' => 'Mailbox not updating',
        'priority' => 'high',
        'status' => 'open',
    ]);

    $oldTicket->created_at = Carbon::now()->subHours(9);
    $oldTicket->updated_at = Carbon::now()->subHours(9);
    $oldTicket->saveQuietly();

    $reply = TicketReply::create([
        'ticket_id' => $oldTicket->id,
        'user_id' => $admin->id,
        'content' => 'Please share screenshot.',
    ]);

    $reply->created_at = Carbon::now()->subHours(7);
    $reply->updated_at = Carbon::now()->subHours(7);
    $reply->saveQuietly();

    Sanctum::actingAs($admin);

    $createViewResponse = $this->postJson('/api/tickets/views', [
        'name' => 'High Priority Open',
        'filters' => [
            'status' => 'open',
            'priority' => 'high',
        ],
    ]);

    $createViewResponse->assertCreated();
    $createViewResponse->assertJsonPath('data.name', 'High Priority Open');

    $listViewsResponse = $this->getJson('/api/tickets/views');
    $listViewsResponse->assertOk();
    $listViewsResponse->assertJsonPath('data.0.filters.priority', 'high');

    $dashboardResponse = $this->getJson('/api/dashboard/statistics');
    $dashboardResponse->assertOk();
    $dashboardResponse->assertJsonPath('data.overdue_tickets', 1);
    $dashboardResponse->assertJsonPath('data.avg_first_response_time_hours', 2);
});
