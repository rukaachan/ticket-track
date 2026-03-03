# TicketTrack Frontend

Vue 3 + TypeScript + Vite client for TicketTrack.

## Tech Stack

- Vue 3
- Vue Router
- Pinia
- Tailwind CSS
- Vitest
- oxlint / oxfmt

## Setup

```bash
pnpm install
```

## Run

```bash
pnpm dev
```

Default URL: `http://127.0.0.1:5173`

## Features Covered

- Auth flow (login/register/logout)
- User and admin ticket views
- Ticket filters + saved views
- Ticket detail timeline + replies
- SLA indicators and escalation badges
- Notification pages (admin/user)
- Admin assignment controls
- Dashboard KPI widgets (including CSAT)

## Validation

```bash
pnpm format
pnpm lint
pnpm type-check
pnpm test:unit --run
pnpm build
```
