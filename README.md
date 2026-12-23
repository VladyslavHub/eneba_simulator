# Keynest

A marketplace for digital keys (games, gift cards, software and subscriptions) in the style of eneba.com, built for the Eneba intern assignment. It is a demo: the games and sellers are invented, the covers are generated, and no real money is involved.

## Features

- **Homepage:** a banner, genre shortcuts, best sellers and deals. The server decides which blocks appear and in what order.
- **Store:** filters (type, platform, region, genre, developer, seller, price), sorting and pages, all kept in the address.
- **Search:** suggestions while typing, by game or developer name, coping with typos and partial names.
- **Product page:** one product, offers from several sellers with their stock, redeem steps, similar and recently viewed products.
- **Checkout:** a cart, a 10-minute key reservation, simulated payment and the digital keys.
- **Accounts:** sign up, sign in and order history.

The scope and the reasons for it are in [spec/spec.md](spec/spec.md).

## Architecture

- `frontend/`: React, TypeScript, Vite, Tailwind CSS and TanStack Query. It calls `/api/...` on its own domain.
- `backend/`: a Laravel REST API that returns only JSON.
- Database: PostgreSQL. The `pg_trgm` extension powers the search.
- Each homepage block has its own endpoint and service class, so one failing block does not break the page.
- Checkout locks key rows inside a transaction, so a key cannot be sold twice.

Diagrams are in [solution-architecture](solution-architecture/README.md).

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

## Tests and checks

- Backend, from `backend/`: `php artisan test` (needs the `eneba_test` database) and `vendor/bin/pint --test`
- Frontend, from `frontend/`: `npm run lint` and `npm run build`. There are no frontend tests; the pages were checked by hand.

## Deploy

See [docs/deploy.md](docs/deploy.md).

## Known limits

- **Payment is simulated:** the buyer picks success or decline.
- **Purchase limits are per account only** (10 keys an order, 20 a day), so someone with many accounts can still empty the shop.
- **Visitors can share an IP address** behind the hosting proxies, so limits by address can affect other people. Someone who knows an email can block its sign-in for a minute, and if all visitors share one address, a flood of requests could block sign-in and sign-up for everyone.
- **The cart is kept in the browser,** so it does not follow you to another device.
- **The free hosting sleeps** when idle, so the first load can take about a minute.
- No password reset, email, reviews, seller dashboard or admin panel.
