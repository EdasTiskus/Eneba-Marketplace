# Eneba Marketplace

An Eneba-style game-key marketplace, built for the **Eneba Intern Assignment 2027**:
a store with filters and typo-tolerant search, a backend-driven homepage,
product pages with several sellers per product, a cart, and a checkout that
delivers digital keys.

| | |
|---|---|
| **Live site** | https://eneba-marketplace-indol.vercel.app |
| **API** | https://eneba-marketplace-api-vpge.onrender.com ([health](https://eneba-marketplace-api-vpge.onrender.com/api/health)) |
| **Design notes** | [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) |
| **Agent chat log** | [docs/chat-log.md](docs/chat-log.md) |

> The API runs on Render's free tier: after ~15 idle minutes it sleeps, and the
> first request can take up to a minute. After that it's fast.

## Try it

**Demo account** (shared, for reviewers): `demo@example.com` / `eneba-demo-2027`.
You can also register your own account; checkout and order history need one.

**Test cards** (no real money is involved; any future expiry date and any CVC):

| Card number | Result |
|---|---|
| `4242 4242 4242 4242` | Payment succeeds, keys are shown on the order page |
| `4000 0000 0000 0002` | Declined: nothing is charged and the reserved keys are released |
| `1111 1111 1111 1111` | Rejected as invalid (fails the Luhn checksum) |

Things worth trying: search with typos (`eldn rign`, `pallworld`, `sekrio`),
abbreviations (`gta 5`, `re4`, `tlou`) or platform words (`elden ring xbox`);
combine filters and watch the counts update; open a product with several
sellers; double-click **Pay** (only one order is created).

The demo restocks itself: every time the API starts, keys that test purchases
used up are topped up again (`php artisan demo:restock`), while the catalog's
deliberately out-of-stock offers stay out of stock.

## Features

- **Homepage** built from the API: `GET /api/home` returns the layout (banner
  carousel, platform shortcuts, deals, best sellers) and each block loads its
  own data. Nothing on it is hardcoded in the frontend.
- **Store** with platform, region, type, price and in-stock filters, sorting and
  pagination, all in the URL (shareable, back button works). Filter counts
  follow the current search and filters, like on eneba.com.
- **Typo-tolerant search** with suggestions while typing, from every page.
- **Product page** with all sellers' offers, stock and a region check
  ("Europe key: can't be activated in North America").
- **Cart** in the browser, re-priced by the server on every visit; quantities
  are clamped to the available stock.
- **Checkout** that reserves keys, takes a (simulated or Stripe test-mode)
  payment and shows the keys in the order history.
- **Auth**: register, login, logout, order history; wishlist; mobile layout.
- **71 products** (45 games, 9 DLC, 17 gift cards) from 6 fictional sellers, with
  real cover images.

## Tech stack

- **Frontend:** React 19 + TypeScript, Vite, React Router, TanStack Query, CSS
  Modules with design tokens. Deployed on **Vercel**.
- **Backend:** Laravel 13 (PHP 8.5) REST API, Sanctum bearer tokens. Deployed on
  **Render** as a Docker container.
- **Database:** PostgreSQL on **Neon** (`pg_trgm` for search).

## Architecture overview

```
Browser (React SPA, Vercel)
   │  JSON over HTTPS, "Authorization: Bearer <token>"
   ▼
Laravel API (Render, Docker)
   FormRequest (validation) → Controller (thin) → Service (business logic) → API Resource (JSON)
   Policies for authorization, rate limiters on login/register/checkout
   ▼
PostgreSQL (Neon): CHECK constraints, row locks, trigram index
```

- **Backend:** controllers only validate, call a service and return a resource.
  The logic lives in `app/Services/` (`Catalog/ProductCatalog` for listing,
  filters and search, `Checkout/CheckoutService`, `Payments/*`, `Home/*` with one
  service per homepage block).
- **Frontend:** every HTTP call goes through the typed client in `src/api/`.
  Server data is cached by TanStack Query; cart, wishlist, region and the auth
  token live in React Context + `localStorage`.
- **Money** is always integer cents (`1999` = €19.99), never floats.

Data model, project structure and deployment details: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

## Key decisions and trade-offs

### Search: Postgres trigrams instead of a search service

The catalog is small, so search runs inside PostgreSQL with the `pg_trgm`
extension instead of a separate service (Elasticsearch, Algolia).

- A generated column `search_text` holds the normalized title plus aliases
  (lowercase, apostrophes removed), with a GIN trigram index.
- **Every word must match** (AND). A word that exists somewhere in the catalog
  must match **exactly** (as a substring); only unknown words, probably typos,
  fall back to **fuzzy** matching (`word_similarity ≥ 0.3`). Why: for short
  words a real typo and a wrong word score the same ("rign"→"ring" 0.40, but
  also "game"→"gate" 0.40), so no single threshold separates them.
- The 0.3 threshold was **measured** on the catalog (typos scored 0.40–0.81,
  unrelated words ≤ 0.20), and a table of ~26 queries in `SearchTest` locks it in.
  Raising it to 0.5 makes that test fail.
- Short numbers match whole words (`20` must not find `2077`); platform and
  region words become filters (`elden ring xbox`); aliases cover what letters
  can't (`gta 5` → *Grand Theft Auto V*). Results are ranked by relevance.
- **Trade-off:** hand-tuned rules and aliases instead of a search engine's
  stemming, synonyms and analytics. Fine for ~70 products; a large catalog
  would need a dedicated search service.

### Checkout: never sell a key twice

1. `POST /api/orders` **reserves** keys for 15 minutes inside a transaction with
   `SELECT … FOR UPDATE SKIP LOCKED`: two buyers going for the last key never
   wait for each other, and only one can get it. **Prices are re-read from the
   database**; the client only sends offer ids and quantities.
2. `POST /api/orders/{id}/pay` locks the order row, checks the reservation is
   still ours, charges the card and marks the keys sold, or releases them on a
   decline.

- **All or nothing:** if any line is short of stock, nothing is reserved and the
  API answers `409` with exactly which items are short.
- **Idempotent:** every checkout attempt sends an `Idempotency-Key`; a double
  click or network retry returns the same order, and paying twice charges once.
- **No cron needed:** an expired reservation simply counts as sellable again
  (Render's free tier has no scheduler).
- **Against key hoarding:** at most 10 keys per order and 3 unpaid orders per
  account, so one account can block at most 30 keys at a time. *Trade-off:*
  someone with many accounts could still block more; next steps would be email
  verification, a CAPTCHA at sign-up, or a per-IP reservation limit.
- **Payments** go through a `PaymentGateway` interface: a fake gateway (the test
  cards above, no network) and **Stripe in test mode**
  (`PAYMENT_GATEWAY=stripe` + a `sk_test_` key; a live key is refused). With
  Stripe, the order id is the idempotency key, so a retry can't charge twice.
  *Trade-off:* our form sends the card number to our server, which a real shop
  must not do; in test mode the test cards are mapped to Stripe's test payment
  methods (see Known limitations).
- **Keys** are encrypted at rest (Laravel's `encrypted` cast) and have a keyed
  HMAC fingerprint with a unique index, so the same key can't be imported twice
  and a leaked hash can't be used to guess keys. Only the owner of a paid order
  sees them (`OrderPolicy`; anyone else gets `404`, not `403`).
- Tested with a **real concurrency test**: a second database connection holds a
  lock while the API is called, proving it skips the locked key instead of
  waiting or double-selling.

### Auth: bearer tokens instead of cookies

The frontend (vercel.app) and API (onrender.com) are different sites, so
cookie-based sessions would need third-party cookies, which browsers
increasingly block. Sanctum **bearer tokens** avoid that:

- Tokens are stored hashed on the server, expire after 7 days and are revoked
  on logout.
- Login is throttled (5 attempts per minute per email + IP) and always answers
  *"Invalid email or password."*, with the same timing for unknown emails, so
  nobody can find out which emails are registered.
- After login the user returns to where they were (only internal paths are
  accepted, so the redirect can't be abused).
- **Trade-off:** the token is in `localStorage`, readable by any script on the
  page, so XSS must be prevented: React escapes all output and
  `dangerouslySetInnerHTML` is never used. With a shared domain, an
  `httpOnly` cookie would be the safer choice.

### Other decisions

- **Cart in the browser, prices from the server:** the cart survives refreshes
  and login without a database table, and editing a price in DevTools changes
  nothing because the server re-prices everything.
- **Database rules as a safety net:** PostgreSQL `CHECK` constraints (e.g. a
  reserved or sold key must belong to an order line, a paid order must have a
  payment reference, prices must be positive) and explicit foreign-key
  indexes, so a bug in PHP can't store an impossible state.
- **Seeders are deterministic and additive:** each product's offers and keys
  come from a random generator seeded with its slug, and re-running the seeders
  only adds what's missing. That's how production got 40 new products without
  touching existing orders.

## Run it locally

You need **PHP 8.3+** with Composer, **Node 20.19+ or 22.12+** and a **PostgreSQL** database
(a free Neon project works; use its *direct* connection
string, not the `-pooler` one).

```bash
# Backend (from backend/)
cp .env.example .env            # then set DB_URL to your PostgreSQL connection string
composer install
php artisan key:generate
php artisan migrate --seed      # creates the tables and the 71-product demo catalog
php artisan serve               # http://localhost:8000

# Frontend (from frontend/, in a second terminal)
npm install
npm run dev                     # http://localhost:5173, talks to localhost:8000
```

Optional settings in `backend/.env`: `DEMO_USER_PASSWORD` (creates the demo
account), `PAYMENT_GATEWAY=stripe` with `STRIPE_SECRET=sk_test_…` (Stripe test
mode).

**Tests** (73 backend tests, on real PostgreSQL because search and checkout
depend on Postgres features):

```bash
# from backend/: needs a SEPARATE test database in .env.testing (copy .env, change DB_URL).
# The tests refuse to run if .env.testing is missing or points at the same host as .env.
php artisan test
```

## Known limitations / next steps

- **Stripe Elements:** card details should go from the browser straight to
  Stripe (our server would only see a payment method id), plus a webhook to
  confirm payments. Today the test cards are mapped on the server.
- **Real payment timing:** the payment call happens while the order row is
  locked, which is fine for the instant fake gateway. With a real provider the
  order would be marked "processing", the provider called outside the
  transaction, and the result applied afterwards.
- **Keys by email:** keys are shown in the order history only.
- **More abuse protection:** email verification, CAPTCHA, per-IP limits on
  reservations (see checkout above).
- **No admin or seller panel:** catalog data comes from seeders.
- **One currency (EUR):** gift cards in GBP/USD are priced in EUR.
- **Frontend tests:** the frontend was tested manually in the browser (desktop
  and phone); there are no automated frontend tests yet.
- **Cold starts** on Render's free tier.
- If an offer sells out between adding it to the cart and paying, the user is
  told exactly which item is short, but isn't offered another seller's offer yet.

## How I used AI

I built this with **Claude Code** (Claude Opus 5.5) as a pair programmer, over
three days. I'm a 2nd-year student who knows C# and Java but was new to Laravel
and React, so my rule was that I had to understand and be able to explain every
line: the agent had to explain each command before running it, and project
conventions were written down in [CLAUDE.md](CLAUDE.md) (money in cents, thin
controllers, logic in services, never trust client prices, a test for every
search and checkout behaviour).

- **What I decided:** the scope (depth in search and checkout), the data model
  after discussing it first, a client-side cart re-priced by the server, a fake
  payment first and Stripe test mode later, placeholders first and real images
  at the end, and the styling direction compared against eneba.com.
- **What I questioned:** why trusting all proxies is safe on Render, the Neon
  pooler and prepared statements, why key fingerprints need a keyed hash, how
  the race for the last key is tested, and whether one user could lock the
  whole stock with pending orders (which led to the reservation limits).
- **What I tested myself on production:** registration, login throttling,
  cart and checkout, double clicks, other users' orders, sorting and filters on
  my phone. That found real issues that were then fixed: the password stayed in
  the field after a failed login, the mobile layout overflowed, invalid card
  numbers weren't rejected, the cart wasn't cleared on logout, navigation links
  appeared three times, and filter counts didn't follow the filters.
- **What the agent did:** wrote most of the code following those conventions,
  ran the tests, checked changes in a browser (desktop and phone widths), and
  explained its reasoning when I asked.
- Secrets (database URLs, keys) never went through the chat: I put them into
  `.env` files and the hosting dashboards myself.

The **full conversation** is in [docs/chat-log.md](docs/chat-log.md). It is
exported with `php scripts/export-chat-log.php docs/chat-log.md` and **redacted
only for secrets, email addresses and my Windows username** (replaced with
`<user>`). The agent's internal thinking blocks are not included, and very long
tool outputs are shortened; everything else is as it happened.

## Images

All game, DLC, gift card and banner images belong to their respective owners
and are used only for this non-commercial demo. Game covers, DLC art and banner
art are loaded from Steam's CDN; gift card, Minecraft and some DLC images are
loaded from eneba.com's image CDN. Nothing is copied into this repository: the
database only stores the image URLs (see `backend/database/seeders/ImageSeeder.php`).
If an image fails to load, the site shows a generated placeholder instead.
