# Eneba Imitation

A digital key marketplace in the style of eneba.com, built for the Eneba intern assignment.

- `frontend/`: React, TypeScript, Vite, Tailwind CSS, TanStack Query
- `backend/`: Laravel REST API
- Database: PostgreSQL with `pg_trgm` for typo-tolerant search

## Run locally (macOS)

    brew install php composer node postgresql@17
    brew services run postgresql@17
    /opt/homebrew/opt/postgresql@17/bin/createdb -h localhost eneba
    /opt/homebrew/opt/postgresql@17/bin/createdb -h localhost eneba_test

In `backend/`, run `cp .env.example .env`, set `DB_USERNAME` to your macOS user name, then:

    composer install
    php artisan key:generate
    php artisan migrate
    php artisan db:seed
    php artisan serve

In `frontend/`, in a second terminal:

    npm install
    npm run dev

Open http://localhost:5173.

## Deploy

See [docs/deploy.md](docs/deploy.md).

## Checks

- Backend: `php artisan test` and `vendor/bin/pint --test`
- Frontend: `npm run lint` and `npm run build`
