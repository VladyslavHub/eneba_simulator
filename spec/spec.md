# Project spec

This is our working spec: what we are building and the scope we chose. The original assignment is a PDF kept only on the author's computer, not in Git. If the two disagree, the PDF wins.

Diagrams are in [solution-architecture](../solution-architecture/README.md).

## Features

| Feature | Required by the assignment | Our approach | Status |
|---|---|---|---|
| Store | Browse all products, filter (for example platform, region, price), sort, search by name | One product list endpoint with filters in the URL | Planned |
| Homepage | Several blocks, each with content from its own backend service or database, nothing hardcoded in the frontend | One endpoint lists the blocks in order, and each block has its own endpoint and service class | Planned |
| Search | Search from anywhere, coping with typos and partial names where possible | PostgreSQL `pg_trgm` | Extension enabled, product search planned |
| Product page | Product details and offers from several sellers | One product has many offers | Planned |
| Checkout | Cart, payment, receive the digital key | Keys are reserved with row locking so none is sold twice | Planned |
| Authentication | Sign up, sign in, checkout and order history only for signed-in users | Laravel Sanctum | Package installed, endpoints planned |
| Eneba styling | Colors, typography, spacing and components follow eneba.com on every screen | Tailwind CSS with shared design values | Planned |

## Technical choices

| Part | Choice | Reason |
|---|---|---|
| Frontend | React, TypeScript, Vite | React is required and TypeScript is preferred |
| Backend | PHP with Laravel, REST | PHP is listed first, and Laravel covers the routine parts |
| Database | PostgreSQL | Free hosting is available, and `pg_trgm` avoids a separate search engine |
| Code style | Simple and conventional | The author must be able to explain all of it |

## Deliverables

- [ ] GitHub link
- [ ] Public URL on a free-tier service
- [ ] Full AI chat history as Markdown or a link

## Open decisions

- Payment: simulated, or Stripe test mode
- Cart: kept in the browser (proposed, because visitors can fill a cart before signing in), or stored in the database
