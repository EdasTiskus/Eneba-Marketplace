# Eneba Marketplace: project conventions

Eneba-style game-key marketplace (internship assignment).
Full design and the reasons behind it: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

- `backend/`: Laravel 13 REST API (PHP 8.5), deployed to Render via Docker
- `frontend/`: React + TypeScript (Vite), deployed to Vercel
- Database: PostgreSQL on Neon (`dev` branch locally, `main` in production)

## Working with the developer

- The developer is new to Laravel and React (knows C# and Java) and must be able to explain every line in an interview.
- **Before running any command or making a config change, explain in 1–2 simple sentences what it does and why we need it.** Relate concepts to C#/Java where it helps.
- Prefer fewer, well-understood libraries over clever ones.
- Never ask for secrets in chat (the chat log is submitted). Secrets go in `backend/.env` (gitignored) or the hosting dashboards.

## Backend conventions

- **Money is always integer cents** (`price_cents`, `1999` = €19.99). Never floats.
- **Thin controllers:** validate with a FormRequest → call a Service → return an API Resource.
- **Business logic lives in `app/Services/`** (Search, Checkout, Payments, Home blocks), not in controllers or models.
- **Never trust the client for prices or totals.** The server re-reads prices from `offers` at checkout.
- Anything touching key stock runs inside a DB transaction with row locks (`FOR UPDATE SKIP LOCKED`).
- Authorization through Policies (e.g. `OrderPolicy`), not ad-hoc checks in controllers.
- Every new behaviour in search or checkout gets a feature test in `backend/tests/Feature/`.

## Frontend conventions

- All HTTP calls go through `frontend/src/api/` (typed client). Components never call `fetch` directly.
- Styling: CSS Modules + CSS variables from `src/styles/tokens.css`. No hardcoded colors in components.
- Server data via TanStack Query; cart and auth token via React Context + `localStorage`.
- No `dangerouslySetInnerHTML` (bearer tokens live in `localStorage`, so XSS must be avoided).

## Environment gotchas

- Use Neon's **direct** connection string (no `-pooler` in the host). Through the pooler, PHP's prepared-statement cleanup silently aborts transactions.
- Herd's PHP/Node may be missing from the agent shell's PATH; reload it from the registry before running `php`, `composer` or `npm`.
- Run backend commands from `backend/` and frontend commands from `frontend/`.
