<?php

use App\Models\Ticket;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('assignment, escalation, notifications, and csat feedback workflow works', function () {
    Carbon::setTestNow('2026-03-03 08:00:00');

    $adminOne = User::factory()->create(['role' => 'admin']);
    $adminTwo = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['role' => 'user']);

    $ticket = Ticket::create([
        'user_id' => $user->id,
        'code' => 'TIC-888001',
        'title' => 'Portal is unreachable',
        'description' => 'Cannot open customer portal',
        'priority' => 'high',
        'status' => 'open',
    ]);

    $ticket->created_at = Carbon::now()->subHours(9);
    $ticket->updated_at = Carbon::now()->subHours(9);
    $ticket->saveQuietly();

    Sanctum::actingAs($adminOne);
    $assignResponse = $this->postJson("/api/tickets/{$ticket->code}/assign", [
        'assignee_id' => $adminTwo->id,
    ]);

    $assignResponse->assertOk();
    $assignResponse->assertJsonPath('data.assigned_to.id', $adminTwo->id);

    $this->assertDatabaseHas('user_notifications', [
        'user_id' => $adminTwo->id,
        'type' => 'ticket_assigned',
    ]);

    $this->assertDatabaseHas('user_notifications', [
        'user_id' => $user->id,
        'type' => 'ticket_assigned',
    ]);

    Carbon::setTestNow('2026-03-03 10:00:00');
    Sanctum::actingAs($adminTwo);
    $replyResponse = $this->postJson("/api/tickets/{$ticket->code}/replies", [
        'content' => 'Issue is being handled now.',
        'status' => 'onprogress',
    ]);

    $replyResponse->assertCreated();

    $ticket->refresh();
    expect($ticket->escalated_at)->not()->toBeNull();

    $this->assertDatabaseHas('user_notifications', [
        'user_id' => $user->id,
        'type' => 'ticket_escalated',
    ]);

    $notification = UserNotification::query()
        ->where('user_id', $user->id)
        ->latest('id')
        ->first();

    Sanctum::actingAs($user);
    $this->postJson("/api/notifications/{$notification->id}/read")
        ->assertOk();

    $this->getJson('/api/notifications/unread-count')
        ->assertOk()
        ->assertJsonPath('data.unread_count', UserNotification::query()->where('user_id', $user->id)->whereNull('read_at')->count());

    Sanctum::actingAs($adminTwo);
    $this->postJson("/api/tickets/{$ticket->code}/replies", [
        'content' => 'Issue fixed.',
        'status' => 'resolved',
    ])->assertCreated();

    Sanctum::actingAs($user);
    $this->postJson("/api/tickets/{$ticket->code}/feedback", [
        'rating' => 5,
        'comment' => 'Fast and helpful support.',
    ])->assertCreated()->assertJsonPath('data.rating', 5);

    Sanctum::actingAs($adminOne);
    $this->getJson('/api/dashboard/statistics')
        ->assertOk()
        ->assertJsonPath('data.csat_avg', 5)
        ->assertJsonPath('data.csat_total', 1);
});

test('overdue ticket escalates when listing tickets without new reply', function () {
    Carbon::setTestNow('2026-03-03 08:00:00');

    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['role' => 'user']);

    $ticket = Ticket::create([
        'user_id' => $user->id,
        'code' => 'TIC-888002',
        'title' => 'Payment page timeout',
        'description' => 'Checkout keeps timing out',
        'priority' => 'high',
        'status' => 'open',
    ]);

    $ticket->created_at = Carbon::now()->subHours(10);
    $ticket->updated_at = Carbon::now()->subHours(10);
    $ticket->saveQuietly();

    Sanctum::actingAs($admin);
    $this->getJson('/api/tickets')->assertOk();

    $ticket->refresh();
    expect($ticket->escalated_at)->not()->toBeNull();

    $this->assertDatabaseHas('user_notifications', [
        'user_id' => $user->id,
        'type' => 'ticket_escalated',
    ]);
});

test('user cannot access agents endpoint', function () {
    $user = User::factory()->create(['role' => 'user']);

    Sanctum::actingAs($user);

    $this->getJson('/api/users/agents')->assertForbidden();
});
