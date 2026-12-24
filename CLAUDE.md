# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

A digital key marketplace in the style of eneba.com, built for the Eneba intern assignment. Read `spec/spec.md` before making scope decisions, and the original `spec/Eneba Internship Assignment.pdf` if it is present (it is ignored by Git, so a fresh clone does not have it). Constraints that are easy to miss:

- The app must be publicly deployed on a free tier.
- The full AI chat history must be submitted as Markdown or a link.
- The author must be able to explain the code and justify the scope. A few features done extensively beat many minimal ones.

The project is currently a skeleton: a health endpoint and a temporary status page (`frontend/src/App.tsx`). Marketplace features are not built yet.

## Code style: keep it simple

The author has to explain every part of this code to reviewers, so simple code matters more than clever code.

- Choose the most straightforward solution that fully works, using standard Laravel and React features.
- Write short functions with clear names, and follow the same patterns across the project.
- Do not add abstractions, design patterns or packages unless the current feature needs them.
- Comment on why something is done when it is not obvious, such as row locking in checkout.
- After building a feature, explain in plain language how it works and why it was built that way.

## Asking the author questions

When you have more than 5 questions for the author at one time, publish them as an artifact (a page they can answer on) instead of listing them only in the chat.

The author's background is Python, not web development. Explain critical web concepts simply and briefly, and weigh tradeoffs against that experience.

## Keep the spec and diagrams up to date

- `spec/spec.md` is the working spec: scope, feature status, technical choices and open decisions. The PDF beside it is the original assignment: do not edit it or commit it.
- `solution-architecture/` holds high-level Mermaid diagrams: components, purchase flow, data model and deployment.

Update both in the same change as the code, without being asked, when:

- **The spec changes** (a requirement, scope or technical choice): update `spec/spec.md`, then every diagram it affects.
- **A new component is introduced, removed or replaced** (such as a service, page, database table or external provider): update the affected diagrams, then `spec/spec.md` if the scope, status or a choice changed.
- **A planned part is built:** change its status in `spec/spec.md` and its dashed box to solid in the diagrams.

Keep the diagrams high level: show components, not individual classes or files. Check that changed diagrams still render.

## Commands

PostgreSQL must be running for the API and the backend tests. It does not start automatically after a reboot:

    brew services run postgresql@17

First-time setup is in `README.md`.

Backend, from `backend/`:

    php artisan serve                          # http://localhost:8000
    php artisan migrate
    php artisan test
    php artisan test --filter=test_method_name # single test
    vendor/bin/pint                            # format; add --test to only check

Frontend, from `frontend/`:

    npm run dev                                # http://localhost:5173
    npm run build                              # type-checks, then builds
    npm run lint                               # oxlint

There is no frontend test runner yet. `.claude/launch.json` defines both dev servers as `api` and `web`.

## Architecture

Two independent apps share this repository: a Laravel REST API (`backend/`) and a React single-page app (`frontend/`). Laravel serves only JSON; its default Vite, Blade and npm files were removed on purpose.

- **Requests:** the frontend calls relative `/api/...` URLs through `frontend/src/api/client.ts`, wrapped in TanStack Query. In development, Vite proxies `/api` to port 8000, so there is no CORS setup. Production uses an equivalent Vercel rewrite, so there is no CORS setup there either.
- **Database:** PostgreSQL everywhere, including tests, because search relies on the `pg_trgm` extension, which a migration enables. Do not switch tests to SQLite. Tests use the separate `eneba_test` database, set in `backend/phpunit.xml`; the username and password still come from `backend/.env`.
- **Authentication:** Sanctum is installed and `User` has `HasApiTokens`, but there are no sign-up or sign-in endpoints yet. They will use Sanctum cookie sessions with CSRF protection, not API tokens.

## Decisions for upcoming work

- **Search:** use `pg_trgm` for typos and partial names, not a separate search engine. Free hosting for one was not available.
- **Homepage:** one endpoint returns the ordered list of blocks, and each block loads from its own endpoint and backend service class. The frontend must not hardcode block content, because the assignment requires this.
- **Checkout:** assign digital keys inside a database transaction with row locking, so a key cannot be sold twice. Reservations last 10 minutes and expire lazily, with no background job. Payment is simulated: a paid order is taken from a demo-money balance the buyer tops up, and an unpaid order can be cancelled. The cart is kept in the browser.
- **Planned hosting:** frontend on Vercel, API on Render in Docker, database on Aiven for PostgreSQL. Render's free service sleeps when idle and takes about a minute to wake, so the frontend needs clear loading states.

## Agent team

The lead (the main session) plans, delegates and integrates. The roles are in `.claude/agents/`: developer, tester, code-reviewer and security-lead, all on Sonnet.

- Each unrelated piece of work gets its own branch. Parallel work on different components uses separate worktrees in `.claude/worktrees/`.
- Parallel backend tests need separate databases, for example `DB_DATABASE=eneba_test_search php artisan test`.
- A feature loops developer, then tester, reviewer and security lead, then fixes, for at most five iterations. After that the lead asks the author.
- The lead consults the author on key decisions and opens a pull request at each milestone.
