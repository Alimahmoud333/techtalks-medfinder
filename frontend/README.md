# medFinder — web client

A Next.js (App Router) + TypeScript + Tailwind client for the medFinder Laravel API. It lives
inside this repository alongside the API; the two deploy separately.

## Running it locally

The client needs the API running. From the repository root:

```bash
# terminal 1 — the Laravel API on :8000
php artisan migrate --seed     # first run only
php artisan serve

# terminal 2 — this client on :3000
cd frontend
cp .env.example .env.local     # points at http://localhost:8000
npm install
npm run dev
```

Then open <http://localhost:3000>.

### Seeded accounts

All use the password `password` (from `database/seeders/UserSeeder.php`):

| Email | Role |
| --- | --- |
| `admin@medfinder.test` | admin |
| `customer1@medfinder.test` … `customer4@medfinder.test` | customer |
| `beirut.owner@medfinder.test`, `sidon.owner@medfinder.test`, `tyre.owner@medfinder.test` | pharmacy owner |

## How it is put together

- **Server components by default.** `"use client"` appears only on genuinely interactive leaves
  — the forms, the mobile drawer, the submit button.
- **Auth is an httpOnly cookie, not `localStorage`.** `app/actions/auth.ts` is the only code that
  touches the raw Sanctum token: it posts the credentials, puts the token in an httpOnly cookie,
  and server components read it back and send it as a `Bearer` header. Page JavaScript never sees
  it, and authenticated pages stay server-rendered.
- **Mutations are server actions**, in `app/actions/`. Each returns `{ message, errors }` so a
  Laravel 422 renders against the right field.
- **`lib/types.ts` mirrors the API**, read off the controllers and resources rather than guessed.
  Watch out: the API is inconsistent about pagination — some list endpoints return a Laravel
  paginator, others a bare array. The types say which.
- **Authorization is the API's job.** `lib/guard.ts` redirects rather than rendering a page that
  would only fill with 403s, but every rule is enforced server-side by Laravel's `role`
  middleware.

## The one product rule worth knowing

Recorded catalogue stock is **never** shown as confirmed availability, however large the number.
It renders as "Reported in stock", or as **Outdated** past the freshness threshold
(`STOCK_FRESHNESS_HOURS`, computed by the API and never recalculated here). Only a pharmacy's
reply to an inquiry confirms availability — that is the one state that gets the green treatment.

## Deployment

Netlify, with **base directory `frontend`**. See `netlify.toml` and the deployment plan in
`~/Desktop/medfinder-docs/10-deployment-and-testing.md` for the full variable list.

## Scripts

```bash
npm run dev     # development server
npm run build   # production build (also type-checks)
npm run lint    # eslint
```
