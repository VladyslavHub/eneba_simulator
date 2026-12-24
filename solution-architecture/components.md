# Components

All parts are built.

```mermaid
flowchart TB
    visitor([Visitor or buyer])

    subgraph frontend["Frontend: React and TypeScript"]
        browse["Pages: store, product, sign-in, password reset,<br/>account, cart, orders, wishlist, header search"]
        pages["Homepage"]
        client[API client]
        cart[("Cart<br/>(browser localStorage)")]
    end

    subgraph backend["Backend: Laravel REST API"]
        health[Health check]
        auth["Authentication, email verification,<br/>password reset (Sanctum cookie sessions)"]
        catalog["Catalog and search"]
        product["Product and offers"]
        checkout["Checkout and orders"]
        mine["Wishlist and votes"]
        homepage["Homepage layout<br/>(ordered list of blocks)"]
        banner[Banner service]
        best[Best sellers service]
        deals[Deals service]
        genres[Genres service]
    end

    db[("PostgreSQL<br/>with pg_trgm")]
    payment["Simulated payment<br/>(success or decline)"]
    mail["Mailjet<br/>(email provider)"]

    visitor --> browse
    visitor --> pages
    browse --> client
    pages --> client
    browse --> cart
    client --> auth
    client --> catalog
    client --> product
    client --> checkout
    client --> homepage
    client --> mine
    client --> banner
    client --> best
    client --> deals
    client --> genres
    health --> db
    auth --> db
    catalog --> db
    product --> db
    checkout --> db
    homepage --> db
    mine --> db
    banner --> db
    best --> db
    deals --> db
    genres --> db
    checkout --> payment
    auth -->|HTTPS API| mail
    mail -.->|email with a link| visitor
```

- **The frontend only displays data.** It calls the API and has no homepage content of its own.
- **Homepage blocks are independent.** The layout endpoint says which blocks to show and in what order. Each block then loads from its own service, so one failing block does not break the page.
- **Search needs no extra server.** PostgreSQL handles typos and partial names with `pg_trgm`.
