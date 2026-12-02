# Architecture

Eneba-style game-key marketplace. This document records the design decisions and the reasons behind them.

- **Frontend:** React + TypeScript (Vite), deployed to Vercel
- **Backend:** Laravel REST API, deployed to Render (Docker)
- **Database:** PostgreSQL on Neon

## Scope

The brief says "a few features done extensively beat many fitting minimal requirements", so two areas get most of the effort:

| Area | Depth |
|---|---|
| **Search** | Deep: typo-tolerant, partial names, ranked, available from every page |
| **Checkout** | Deep: no double-selling, server-side pricing, idempotent, owner-only key access |
| Store / filters | Medium: platform, region, price, sort, pagination |
| Homepage | Medium: backend-driven layout, 4 block types (banner, platforms, deals, best sellers) |
| Product page | Medium: details + multi-seller offers |
| Auth | Simple: register, login, logout, order history |

**Deliberate shortcuts:** single currency (EUR); no admin panel (data comes from seeders); simulated payment by default (Stripe test mode optional, see Checkout); keys shown in order history instead of emailed.

## Data model

```
users ─┬─< orders ─< order_items >── offers >── products >── platforms
       │                 │            │  ^          └──────── regions
       │                 │            │  └── sellers
       │                 └──< product_keys >┘
       └─< personal_access_tokens (Sanctum)

banners, home_sections   (homepage)
```

### Catalog

- **products**: one sellable listing = game + platform + region (e.g. "Elden Ring – Steam Key – EUROPE"). `slug` (unique), `title`, `description`, `cover_image_url`, `platform_id`, `region_id`, `type` (game / dlc / gift_card), `release_date`, `list_price_cents` (original price, for discount badges and the Deals block).
  - *Why no separate `games` table:* Eneba itself shows a Steam key and an Xbox key as different items on different pages. A parent table would add joins and nothing we need.
- **platforms** (`slug`, `name`) and **regions** (`code`, `name`): lookup tables, so filter options come from the API instead of being hardcoded in React.
- **sellers**: `name`, `rating`, `completed_sales`.
- **offers**: one seller's price for one product. `product_id`, `seller_id`, `price_cents`, `is_active`. Unique (`product_id`, `seller_id`). Stock is **counted** from available keys, never stored, so it can't drift.
- **product_keys**: `offer_id`, `code` (**encrypted at rest**), `status` (available / reserved / sold), `reserved_until`, `order_item_id`. Index on (`offer_id`, `status`).

**Money is always integer cents** (`1999` = €19.99). Floats can't represent decimal fractions exactly.

### Orders

- **orders**: UUID primary key (not guessable), `user_id`, `status` (pending → paid | failed | expired), `total_cents`, `currency`, `payment_reference`, `paid_at`, `idempotency_key`. Unique (`user_id`, `idempotency_key`).
- **order_items**: `order_id`, `offer_id`, `quantity`, plus **snapshots** of `product_title` and `unit_price_cents`, so order history keeps showing what was paid even if the price changes later.

### Cart: client-side only

The cart is stored in `localStorage` as `[{offerId, quantity}]`, so guests can fill a cart before signing in. **The server never trusts client prices.** At checkout it re-reads every price from `offers`. The cart is a wish list; the order is the contract.

### Homepage

- **home_sections**: `type` (banner / best_sellers / deals), `title`, `position`, `is_active`, `config` (JSON).
- **banners**: `title`, `subtitle`, `image_url`, `link_url`, `position`, `active_from`, `active_to`.

How it works:

1. `GET /api/home` returns only the ordered layout: `[{type, title, source}]`.
2. React maps each `type` to a component through a registry.
3. Each block fetches its own `source` endpoint, backed by its own service: `BannerService` (banners table), `BestSellersService` (aggregates recent `order_items`, cached), `DealsService` (cheapest offer far below `list_price_cents`).
4. A failing block doesn't break the others, and reordering or disabling blocks is a database change, not a redeploy.

## Search

PostgreSQL **`pg_trgm`** extension (supported by Neon), so there's no extra search service.

- Text is split into 3-character chunks (trigrams); a typo still shares most chunks with the correct word.
- Match if the title contains the term (partial names) **or** `word_similarity(term, title)` is above a threshold (typos). Rank by similarity, then popularity.
- GIN trigram index on the normalized title.
- Header search bar: 250 ms debounce, top-5 suggestions, Enter opens full results in the Store page.
- A feature-test table of typo inputs → expected products is used to tune the threshold.

Rejected: Meilisearch / Algolia (another hosted service), Laravel Scout (would hide the logic we want to show).

## Checkout

Two steps, mirroring real payment providers.

**`POST /api/orders`** (authenticated, `Idempotency-Key` header). Inside one DB transaction:

1. Re-read offer prices from the DB; ignore anything price-related from the client.
2. Lock keys with `SELECT … FOR UPDATE SKIP LOCKED LIMIT qty`, so two buyers can never get the same key.
3. Mark keys `reserved`, `reserved_until = now + 15 min`; create a `pending` order.
4. Any failure rolls everything back.

**`POST /api/orders/{id}/pay`** with test card details:

- `PaymentGateway` interface, implemented by `FakePaymentGateway` (`4242…` succeeds, `4000…0002` declines) and `StripePaymentGateway` (Stripe test mode: one confirmed PaymentIntent, order id as idempotency key; the test cards map to Stripe's test payment methods because raw card numbers must not be sent to Stripe from our server). Laravel's service container injects the one chosen in `AppServiceProvider`; Stripe only with a test key. A provider outage → `503`, the order stays pending and can be retried.
- Reservation limits: at most 10 keys per order and 3 unpaid (unexpired) orders per user, checked with the user's row locked so parallel requests can't both pass.
- Success: order → `paid`, keys → `sold`. Failure: order → `failed`, keys → `available`.

Safety properties:

- **Idempotency:** the frontend generates a UUID when checkout opens; retries and double-clicks return the same order. Paying an already-paid order returns the existing result.
- **Expiring reservations without cron** (Render free has no scheduler): a key counts as available if `status = available` **or** (`status = reserved` and `reserved_until < now()`).
- **Authorization:** `OrderPolicy` ensures users only see their own orders; keys are decrypted only for paid orders.
- **Tests:** race for the last key, declined payment releases keys, duplicate requests are idempotent, another user's order is inaccessible.

## Authentication

**Laravel Sanctum, API-token mode (bearer tokens)**, not cookies.

- *Why:* the frontend (`*.vercel.app`) and API (`*.onrender.com`) are different registrable domains, so an API cookie is a third-party cookie. Safari blocks those by default, and Sanctum's cookie mode also needs JavaScript to read an `XSRF-TOKEN` cookie from the API's domain, which it can't. Bearer tokens are a header React adds itself, so domains don't matter.
- *How Sanctum works:* at login it generates a random token, stores only its **SHA-256 hash** in `personal_access_tokens`, and returns the plain token once. The `auth:sanctum` middleware hashes the incoming `Authorization: Bearer` token and looks it up. Logout deletes the row, so tokens are revocable (unlike JWT).
- *Trade-off:* a token in `localStorage` can be stolen by XSS. In return the app is immune to CSRF. Mitigations: React escapes output by default, no `dangerouslySetInnerHTML`, ~7-day token expiry, server-side revoke on logout, HTTPS only, CORS restricted to the frontend origin, rate-limited login.
- *Production alternative:* with a custom domain (`app.` + `api.` subdomains) we'd switch to HttpOnly same-site cookies.

## Project structure

One repository: Vercel builds `/frontend`, Render builds `/backend`.

```
backend/                  Laravel
  Dockerfile              Render has no native PHP runtime
  app/Http/Controllers/Api/   thin: validate → service → resource
  app/Http/Requests/      FormRequest validation (like DTO + annotations)
  app/Http/Resources/     JSON output shape
  app/Models/             Eloquent (Active Record)
  app/Policies/           OrderPolicy
  app/Services/           Search, Checkout, Payments, Home blocks
  database/               migrations, seeders, factories
  routes/api.php
  app/Console/Commands/   demo:restock
  tests/Feature/          Search, Catalog, Checkout (+ concurrency, Stripe), Auth, Home, seeders
frontend/                 Vite + React + TS
  src/api/                typed fetch client + types
  src/components/         shared UI (Header/SearchBar, ProductCard, PriceTag…)
  src/features/           home, catalog, product, cart, checkout, auth, orders
  src/pages/              one component per route
  src/styles/tokens.css   Eneba colors, fonts, spacing as CSS variables
docs/                     this file, exported agent chat log
```

**Frontend libraries:** `react-router` (routing), TanStack Query (server data fetching and caching), React Context + `localStorage` for cart and auth (no Redux), **CSS Modules** + CSS variables for styling (plain CSS, scoped per component).

**Hosting caveat:** Render's free tier sleeps after ~15 min idle (first request takes ~30–60 s) and Neon auto-suspends. The frontend shows a "waking up the server…" state.

## Deployment

| Part | Host | URL |
|---|---|---|
| Frontend | Vercel (root dir `frontend`) | https://eneba-marketplace-indol.vercel.app |
| API | Render, Docker, Frankfurt (root dir `backend`) | https://eneba-marketplace-api-vpge.onrender.com |
| Database | Neon, Frankfurt: Default branch = production, `dev` branch = local | — |

- Every push to `main` redeploys both Render and Vercel.
- The container's `entrypoint.sh` runs `config:cache`, `route:cache` and `migrate --force` on every start, so **changing an env var on Render needs a redeploy** to take effect.
- Render env vars: `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `LOG_CHANNEL=stderr`, `DB_CONNECTION=pgsql`, `DB_URL` (Neon direct), `DB_SSLMODE=require`, `FRONTEND_URLS` (Vercel origin only, no trailing slash). Demo: `SEED_DEMO_DATA=true` (on every start: seeders add only what's missing, then `demo:restock`), `DEMO_USER_PASSWORD`. Payments: `PAYMENT_GATEWAY=stripe` + `STRIPE_SECRET` (test key only; otherwise the fake gateway is used).
- Growing the catalog: add rows to `CatalogSeeder::PRODUCTS` (and images to `ImageSeeder`). The next deploy creates the products whose slug doesn't exist yet; existing products, offers, keys and orders are never modified.
- Vercel env var: `VITE_API_URL` (Render URL). Not secret: `VITE_*` values are compiled into the public bundle.
- Proxy trust: Render's load balancer terminates HTTPS. Laravel trusts only `X-Forwarded-For` and `X-Forwarded-Proto` (not Host/Port/Prefix), so the client IP is best effort and never the only security check.

### Lessons from day 1

- **Neon pooler vs. PHP:** through Neon's PgBouncer pooler, PDO's SQL-level `DEALLOCATE` fails silently and aborts the surrounding transaction, which broke migrations. We use the **direct** connection: one instance opens far fewer connections than Neon's limit. *Scaling path:* with many instances or serverless, run the app through the pooler with `PDO::ATTR_EMULATE_PREPARES` and keep the direct URL for migrations.
- **Silent config fallback:** the first Render deploy had no `DB_CONNECTION` and the wrong branch in `DB_URL`; it "worked" against the dev database. Found from an odd "Nothing to migrate" log on a fresh database. Fixed the URL and changed the default connection to `pgsql` so a missing variable can't silently switch databases.
