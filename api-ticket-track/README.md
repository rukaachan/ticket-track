# TicketTrack API

Laravel 12 API for TicketTrack, including auth, ticket lifecycle, dashboard metrics, notifications, assignment, escalation, and feedback.

## Requirements

- PHP 8.2+
- Composer
- Database (MySQL/PostgreSQL/SQLite)

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Base URL: `http://127.0.0.1:8000`

## Authentication

- `POST /api/register`
- `POST /api/login` (rate limit: 5 requests/minute)
- `GET /api/me`
- `POST /api/logout`

Use bearer token:

```http
Authorization: Bearer <token>
```

## Main Endpoints

### Tickets

- `GET /api/tickets`
  - Query: `search`, `status`, `priority`, `created_from`, `created_to`, `assigned_to`, `escalated`, `sort_by`, `sort_direction`, `per_page`, `page`
- `GET /api/tickets/{code}`
- `POST /api/tickets`
- `POST /api/tickets/{code}/replies`
- `GET /api/tickets/{code}/events`
- `POST /api/tickets/{code}/assign` (admin)
- `POST /api/tickets/{code}/feedback` (ticket owner, resolved ticket)

### Saved Views

- `GET /api/tickets/views`
- `POST /api/tickets/views`
- `DELETE /api/tickets/views/{view}`

### Dashboard

- `GET /api/dashboard/statistics`

### Notifications

- `GET /api/notifications`
- `GET /api/notifications/unread-count`
- `POST /api/notifications/{notification}/read`
- `POST /api/notifications/read-all`

### Users

- `GET /api/users/agents` (admin)

## Notes

- Roles: `admin`, `user`
- Ticket status: `open`, `onprogress`, `resolved`, `rejected`
- Ticket priority: `low`, `medium`, `high`
- SLA health: `on_track`, `warning`, `breached`, `resolved`

## Validation

```bash
php artisan test
```
