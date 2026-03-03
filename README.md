# TicketTrack Monorepo

TicketTrack is a ticket management application with:

- `api-ticket-track` → Laravel 12 REST API
- `fe-ticket-track` → Vue 3 + TypeScript frontend

## Project Structure

- `api-ticket-track/` backend API, auth, tickets, dashboard metrics, notifications
- `fe-ticket-track/` web app for admin and user workflows
- `TicketTrack/` collection/config assets

## Quick Start

### 1) Run API

```bash
cd api-ticket-track
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

API default: `http://127.0.0.1:8000`

### 2) Run Frontend

```bash
cd fe-ticket-track
pnpm install
pnpm dev
```

Frontend default: `http://127.0.0.1:5173`

## Validation Commands

### API

```bash
cd api-ticket-track
php artisan test
```

### Frontend

```bash
cd fe-ticket-track
pnpm lint
pnpm type-check
pnpm test:unit --run
pnpm build
```
