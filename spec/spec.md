# Project spec

This is our working spec: what we are building and the scope we chose. The original assignment is a PDF kept only on the author's computer, not in Git. If the two disagree, the PDF wins.

Diagrams are in [solution-architecture](../solution-architecture/README.md).

## Timeline and priorities

- **Deadline:** 28 December 2026. We aim to finish by 27 December and keep a day in reserve.
- **Understanding the code:** after each step is built, the author goes through it at a basic level before moving on.
- **Depth:** checkout and search get the extra effort. The other parts work and look right, but stay simple. Both are mostly backend and database logic, closest to the author's Python background.

## Features

| Feature | Required by the assignment | Our approach | Status |
|---|---|---|---|
| Store | Browse all products, filter (for example platform, region, price), sort, search by name | One product list endpoint with filters and sorting in the URL, see [behaviour](#behaviour) | Built |
| Homepage | Several blocks, each with content from its own backend service or database, nothing hardcoded in the frontend | One endpoint lists the blocks in order, and each block has its own endpoint and service class | Built |
| Search | Search from anywhere, coping with typos and partial names where possible | PostgreSQL `pg_trgm` | Built |
| Product page | Product details and offers from several sellers | One product has many offers | Built |
| Similar products, recently viewed, redeem steps | Not required, small additions | Similar products share the type and genre and are in stock. Recently viewed is kept in the browser. Redeem steps are fixed text per platform | Built |
| Gift cards, software, subscriptions | Not required, added to resemble eneba.com | A product type on each product, with a store filter. All are delivered as codes, so checkout is unchanged. Top-ups, mobile recharge, eSIM and accounts are left out: each needs a different delivery | Built |
| Developers | Not required, small addition | Each game has an invented developer. Search matches it, the store filters by it and the product page links to it | Built |
| Checkout | Cart, payment, receive the digital key | Keys are reserved with row locking so none is sold twice. Paid from a demo-money balance | Built |
| Demo balance | Not required, small addition | Free top-ups on the account page, spent when an order is paid | Built |
| Authentication | Sign up, sign in, checkout and order history only for signed-in users | Laravel Sanctum | Built |
| Wishlist | Not required, small addition | Signed-in users save products and see them on their own page | Built |
| Likes and dislikes | Not required, small addition | One vote per user and product, totals and share of likes shown to everyone | Built |
| Email verification | Not required, small addition | Sign-up sends a signed link to a page with a confirm button. Only voting needs a verified address | Built |
| Account page | Not required, small addition | Change the name or password, see the email and whether it is verified, open orders and wishlist, top up the demo balance. No email change | Built |
| Password reset | Not required, small addition | "Forgot password?" emails a one-time link, using Laravel's password broker | Built |
| Eneba styling | Colors, typography, spacing and components follow eneba.com on every screen | Tailwind CSS with shared design values, own name "Keynest" and no Eneba logo or artwork | Built |

## Technical choices

| Part | Choice | Reason |
|---|---|---|
| Frontend | React, TypeScript, Vite | React is required and TypeScript is preferred |
| Backend | PHP with Laravel, REST | PHP is listed first, and Laravel covers the routine parts |
| API server | FrankenPHP in Docker | Render has no native PHP runtime, and one program both serves requests in parallel and runs PHP |
| Database | PostgreSQL | Free hosting is available, and `pg_trgm` avoids a separate search engine |
| Email | Mailjet's free plan through its HTTPS API (Symfony's mailer bridge) | Render's free plan blocks SMTP. Locally and in tests, emails are written to the log or kept in memory |
| Code style | Simple and conventional | The author must be able to explain all of it |

The database tables and seed data behind these features are built (`php artisan db:seed`). A feature stays "Planned" until buyers can use it.

## Out of scope

| Left out | Reason |
|---|---|
| Seller dashboard, admin panel | Not asked for. Products, sellers and keys come from a seed script (code that fills the database with sample data) |
| Written reviews | Not asked for, and time is better spent on checkout and search |
| Real or test-mode payment provider | Simulated payment is allowed, see below |
| Transaction history, welcome bonus | The balance is demo money and paid orders already show what was bought |
| Refunds | The products are invented, so we cannot tell whether a key is faulty. The other case, a key the buyer has not viewed, is not worth building alone: people buy a key to look at it |

## Deliverables

- [ ] GitHub link
- [ ] Public URL on a free-tier service
- [ ] Full AI chat history as Markdown or a link

## Decisions

| Decision | Choice | Tradeoff |
|---|---|---|
| Payment | Simulated: free demo money is added to an account balance, and paying takes the total from it | We still build reserve, pay and release, plus a balance that cannot be overspent, without learning Stripe and its webhooks. No real money moves |
| Cart | Kept in the browser (localStorage) | Visitors can fill it before signing in and no cart tables or endpoints are needed. It does not follow the user to another device. Prices and stock still come from the database at checkout |
| Sign-in | Sanctum cookie sessions, with a Vercel rewrite so the frontend and API share one domain | Scripts on the page cannot read the cookie. Needs CSRF protection (proof that a request came from our own page) and more configuration than a token |
| Reservation | A key is held for 10 minutes. No background job: an expired reservation counts as free at the next purchase | Works on sleeping free hosting. Expired rows keep the "reserved" status until reused |
| Catalog data | About 50 invented games and 12 gift cards, software and subscriptions, with generated illustrated covers (one SVG per product), 1 to 4 sellers each | No publisher artwork, but it looks less like eneba.com |
| Tests | Backend tests for checkout (including no double selling) and search, a few basic ones elsewhere, no frontend tests | The frontend is checked by hand |

## Behaviour

- **Search:** a box in the header shows up to 5 suggestions while typing, and Enter opens the store with all matches, best match first. It searches product names and developer names. Either matches if it contains the text or has a word at least 0.3 alike (`pg_trgm` word similarity). A developer needs more than 0.5, so that a weak match does not list all of its games.
- **Store:** filters for type, platform, region, genre, developer, seller and price range. A menu bar under the header opens the store by type, and its Winter Sale button (also on the banner, with the biggest discount) lists only discounted offers in stock. With a seller chosen, the store lists what that seller offers, at that seller's price. Sorting by price (up or down), name or popularity. Numbered pages of 20 products. The price shown is the cheapest offer in stock, and a price filter hides products that are out of stock.
- **Sign-up and sign-in:** name, email and a password of at least 8 characters. Sign-up refuses an email whose domain cannot receive mail (a made-up mailbox at a real domain still passes). Sign-in attempts are limited per minute: 5 per email and IP address, 20 per email, 60 per IP address. Behind the hosting proxies many visitors can share an address, so there someone who knows an email may still block its sign-in for a minute.
- **Email verification:** sign-up sends a link valid for 60 minutes. Opening it changes nothing, because mail scanners open links: only the "Confirm my email" button verifies. It works signed out and on another device, and a mail failure does not stop sign-up. Buying, the wishlist and sign-in are open to unverified users; liking and disliking are not, and the product page offers to send the email again (once a minute, 5 an hour). At most 150 verification emails go out a day, to keep part of the free quota for password resets. Accounts made before this feature are unverified.
- **Account page:** the header shows the user's name, which links to it. A new password needs the current one, follows the sign-up rules, signs out the other sessions but not this one, cancels unused reset links and is limited to 5 tries a minute and 30 a day. Someone who forgot the current password can have a reset link sent from the same page. The email cannot be changed.
- **Password reset:** the answer is the same whether or not the account exists, and the email is sent after the answer. The link works once, for 60 minutes, and a new one can be sent once a minute. A reset signs out the account's other sessions and marks the email verified. Requests are limited to 3 an hour and 5 a day per email and 30 a minute per IP address; submitting a new password to 5 a minute per email and 60 per IP address.
- **Wishlist:** a heart button on the product page, and a page listing saved products, newest first. Signed-out clicks go to sign-in and back.
- **Likes and dislikes:** a signed-in user with a verified email, with or without a purchase, has at most one vote per product and can switch it or take it back. The product page shows both counts and the percentage liked, or "No votes yet". Nobody can see who voted. Database constraints keep one row per user and product, and each change states the wanted result, so a repeated request changes nothing.
- **Checkout:** at most 10 keys in one order (5 per offer), and at most 20 paid keys per account in 24 hours, because the money is free and one account could otherwise empty the shop. Creating, paying and cancelling orders are each limited to 10 per minute per account. All lines are reserved or none. A new checkout releases the buyer's earlier pending order. An expired order stays "pending" but cannot be paid. A pending order can be cancelled, which releases its keys.
- **Demo balance:** starts at 0. A top-up adds 0.01 to 500 EUR, the balance holds at most 10000 EUR, and top-ups are limited to 10 a minute per account. Paying takes the order total from the balance in the same transaction that sells the keys. With too little money nothing changes, the order stays pending, and the order page shows the shortfall and a link to top up and come back. The header shows the balance.
- **Homepage:** four blocks. A banner from the database, genre shortcuts into the store with a Show all button, best sellers counted from paid orders (with seeded orders to start), and deals (offers in stock with a higher old price stored, biggest discount first). Each product block shows up to 8 products. A block that fails to load shows its own retry button, and the frontend skips block types it does not know.

## Build order

1. Deploy the skeleton, and check that the Vercel rewrite waits long enough for Render to wake up.
2. Data model and seed data.
3. Store, search and product page.
4. Sign-in, cart and checkout.
5. Homepage and styling.
6. Fixes, README and final study of the code.
