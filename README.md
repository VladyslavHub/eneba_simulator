<h1 align="center">Keynest</h1>

<p align="center">
  <em>Find a game. Compare sellers. Get the key.</em>
</p>

<p align="center">
  <a href="https://eneba-simulator.vercel.app"><strong>Open the live site</strong></a><br>
  <sub>It runs on free hosting, so the first load can take about a minute.</sub>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/React-TypeScript-401da6?style=flat-square" alt="React and TypeScript">
  <img src="https://img.shields.io/badge/Laravel-REST%20API-401da6?style=flat-square" alt="Laravel REST API">
  <img src="https://img.shields.io/badge/PostgreSQL-pg__trgm-401da6?style=flat-square" alt="PostgreSQL with pg_trgm">
  <img src="https://img.shields.io/badge/Tailwind-CSS-401da6?style=flat-square" alt="Tailwind CSS">
</p>

<p align="center">
  <img src="docs/images/homepage.webp" width="880" alt="Keynest homepage: a menu bar, a winter sale banner, genre shortcuts and best sellers">
</p>

<p align="center">
  A marketplace for digital keys (games, gift cards, software and subscriptions)<br>
  in the style of eneba.com, built for the Eneba intern assignment.<br>
  <sub>It is a demo: the products and sellers are invented, and no real money is involved.</sub>
</p>

<p align="center">
  <a href="#features">Features</a> &middot;
  <a href="#how-it-works">How it works</a> &middot;
  <a href="#run-locally-macos">Run locally</a> &middot;
  <a href="#tests-and-checks">Tests</a> &middot;
  <a href="#known-limits">Known limits</a>
</p>

---

## Features

### Search that forgives typos

<p align="center">
  <img src="docs/images/search.webp" width="880" alt="Typing "starfal odysey" in the search box suggests Starfall Odyssey and Starfall Odyssey: Embers">
</p>

Type "starfal odysey" and still find Starfall Odyssey. Suggestions appear while you type, matched by product or developer name. This is PostgreSQL's `pg_trgm` extension, with no separate search engine.

### A store you can filter and share

<p align="center">
  <img src="docs/images/store.webp" width="880" alt="Store page filtered to RPG games, with filters on the left and product cards on the right">
</p>

Filter by type, platform, region, genre, developer, seller and price, then sort. Every choice is kept in the page address, so a filtered list can be bookmarked or sent to someone. The menu bar has shortcuts for cheap games, software, gift cards, subscriptions and the Winter Sale, which lists only discounted offers in stock.

### One product, several sellers

<p align="center">
  <img src="docs/images/product.webp" width="880" alt="Starfall Odyssey product page with wishlist and like buttons, comparing offers from three sellers">
</p>

Compare price, rating and stock on one page. Below the offers are redeem steps, similar products and recently viewed ones.

### Checkout that never sells a key twice

<p align="center">
  <img src="docs/images/checkout.webp" width="435" alt="Unpaid order showing the demo balance, a 10-minute countdown and buttons to pay or cancel">
  <img src="docs/images/keys.webp" width="435" alt="Paid order showing a digital key for each product with a copy button">
</p>

Checkout reserves your keys for 10 minutes. Pay from your balance, and they appear at once. Cancel, and they go back on sale. The balance is demo money: top it up for free on the account page. Signed-in buyers can find past orders and keys in their order history.

### Wishlist, likes and dislikes

<p align="center">
  <img src="docs/images/wishlist.webp" width="880" alt="Wishlist page with five saved games and their prices">
</p>

Signed-in buyers can save products to a wishlist. Those who have verified their email can also like or dislike them, one vote per product. Everyone sees the totals and the percentage liked, never who voted.

### Email verification and password reset

Sign-up sends a link to a page with a "Confirm my email" button (opening the link alone does nothing), and "Forgot password?" sends a one-time reset link. Locally no email leaves your computer: the message, with its link, is written to `backend/storage/logs/laravel.log`.

### Account page

<p align="center">
  <img src="docs/images/account.webp" width="880" alt="Account page with a demo balance of 100 euros, a top-up form and the account details">
</p>

The name in the header opens the account page: top up your demo balance, change your name or password, see whether your email is verified, and open your orders and wishlist. A new password signs out your other devices.

### A homepage run by the server

The server decides which blocks appear and in what order: banner, genres, best sellers and deals. Each block loads from its own endpoint, so one failing block does not break the page.

### Its own artwork

<p align="center">
  <img src="frontend/public/covers/starfall-odyssey.svg" width="130" alt="Starfall Odyssey cover">
  <img src="frontend/public/covers/neon-drift-kings.svg" width="130" alt="Neon Drift Kings cover">
  <img src="frontend/public/covers/verdant-protocol.svg" width="130" alt="Verdant Protocol cover">
  <img src="frontend/public/covers/ashen-crown.svg" width="130" alt="Ashen Crown cover">
  <img src="frontend/public/covers/gravel-and-glory.svg" width="130" alt="Gravel And Glory cover">
  <img src="frontend/public/covers/pixel-bakery.svg" width="130" alt="Pixel Bakery cover">
</p>

Each product has its own illustrated cover, so no publisher artwork is used.

## How it works

```mermaid
flowchart LR
    browser([Browser]) --> web["React app<br/>TypeScript, Vite, Tailwind CSS,<br/>TanStack Query"]
    web -->|"calls /api"| api["Laravel REST API<br/>JSON only"]
    api --> db[("PostgreSQL<br/>with pg_trgm")]
```

| Question | Answer |
|---|---|
| Two buyers want the last key. Who gets it? | Only one. Checkout locks key rows inside a database transaction and skips rows that another checkout has locked. |
| What if a buyer leaves without paying? | The reservation expires after 10 minutes, and the next checkout treats those keys as free. No background job is needed. |
| Can a buyer change the price? | No. The browser sends only offer ids and quantities. Prices come from the database. |
| Can a buyer spend more than their balance? | No. One account's payments run one at a time, and the database refuses a negative balance. |
| How does sign-in work? | With Laravel Sanctum cookie sessions, which scripts on the page cannot read. |

More detail: [architecture diagrams](solution-architecture/README.md) and [the scope and the reasons for it](spec/spec.md).

## Run locally (macOS)

**1. Install the tools and create the databases**

```bash
brew install php composer node postgresql@17
brew services run postgresql@17
/opt/homebrew/opt/postgresql@17/bin/createdb -h localhost eneba
/opt/homebrew/opt/postgresql@17/bin/createdb -h localhost eneba_test
```

**2. Start the API**, from `backend/`

```bash
cp .env.example .env
```

Set `DB_USERNAME` in `.env` to your macOS user name (no mail keys are needed), then:

```bash
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

**3. Start the frontend**, from `frontend/`, in a second terminal

```bash
npm install
npm run dev
```

Open http://localhost:5173.

## Tests and checks

| Where | Command | What it checks |
|---|---|---|
| `backend/` | `php artisan test` | API tests, including checkouts that compete for the same key. Needs the `eneba_test` database |
| `backend/` | `vendor/bin/pint --test` | PHP formatting |
| `frontend/` | `npm run lint` | Common code mistakes |
| `frontend/` | `npm run build` | Types, then the production build |

There are no frontend tests; the pages were checked by hand.

## Project structure

| Folder | Contents |
|---|---|
| [`frontend/`](frontend) | React app |
| [`backend/`](backend) | Laravel API, database tables and sample data |
| [`solution-architecture/`](solution-architecture/README.md) | Diagrams: components, purchase flow, data model and deployment |
| [`spec/`](spec/spec.md) | Scope, decisions and tradeoffs |
| [`docs/`](docs/deploy.md) | Deployment guide and README images |

## Deploy

The setup uses free plans: Vercel for the frontend, Render for the API, Aiven for the database and Mailjet for email. Follow [docs/deploy.md](docs/deploy.md).

## Known limits

- **Payment is simulated:** orders are paid with free demo money, and there is no transaction history.
- **No refunds:** a refund makes sense when a key does not work, or when the buyer has not looked at it yet. The products are invented, so there is no way to tell whether a key is faulty. Refunding only unviewed keys was not worth building on its own, because people buy a key to look at it.
- **Purchase limits are per account only** (10 keys an order, 20 a day), so someone with many accounts can still empty the shop.
- **Visitors can share an IP address** behind the hosting proxies, so limits by address can affect other people. Someone who knows an email can block its sign-in for a minute, and if all visitors share one address, a flood of requests could block sign-in, sign-up and password reset for everyone.
- **Vote totals can still be inflated** by someone with many mailboxes (or aliases of one), because verification only proves that an address can be read.
- **Email is on a free plan** (200 a day). Enough requests could use it up, and without an own domain the emails may land in spam.
- **The cart is kept in the browser,** so it does not follow you to another device.
- **The free hosting sleeps** when idle, so the first load can take about a minute.
- No written reviews, seller dashboard or admin panel.
