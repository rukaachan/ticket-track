<?php

namespace App\Providers;

use App\Models\Ticket;
use App\Policies\TicketPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Ticket::class, TicketPolicy::class);

        ResetPassword::createUrlUsing(function ($user, string $token): string {
            $frontendBaseUrl = rtrim((string) env('FRONTEND_URL', 'http://localhost:5173'), '/');
            $email = urlencode($user->getEmailForPasswordReset());

            return "{$frontendBaseUrl}/reset-password?token={$token}&email={$email}";
        });
    }
}
