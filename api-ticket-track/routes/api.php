<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware(
    'throttle:5,1',
);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/dashboard/statistics', [
        DashboardController::class,
        'getStatistics',
    ]);
    Route::get('/dashboard/recent-tickets', [
        DashboardController::class,
        'getRecentTickets',
    ]);

    Route::get('/users/agents', [UserController::class, 'agents']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead']);

    Route::get('/tickets/views', [TicketController::class, 'indexViews']);
    Route::post('/tickets/views', [TicketController::class, 'storeView']);
    Route::delete('/tickets/views/{view}', [TicketController::class, 'destroyView']);

    Route::get('/tickets', [TicketController::class, 'index']);
    Route::post('/tickets', [TicketController::class, 'store']);
    Route::get('/tickets/{ticket}/events', [TicketController::class, 'events']);
    Route::post('/tickets/{ticket}/replies', [
        TicketController::class,
        'storeReply',
    ]);
    Route::post('/tickets/{ticket}/attachments', [TicketController::class, 'uploadAttachment']);
    Route::get('/tickets/{ticket}/attachments/{attachment}', [TicketController::class, 'downloadAttachment']);
    Route::post('/tickets/{ticket}/assign', [TicketController::class, 'assign']);
    Route::post('/tickets/{ticket}/feedback', [TicketController::class, 'submitFeedback']);
    Route::get('/tickets/{ticket}', [TicketController::class, 'show']);
});
