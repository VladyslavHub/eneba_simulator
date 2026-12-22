# Components

Solid boxes are built. Dashed boxes are planned.

```mermaid
flowchart TB
    visitor([Visitor or buyer])

    subgraph frontend["Frontend: React and TypeScript"]
        status[Temporary status page]
        pages["Pages: homepage, store, product,<br/>cart, checkout, orders"]
        client[API client]
        cart[("Cart<br/>(browser localStorage)")]
    end

    subgraph backend["Backend: Laravel REST API"]
        health[Health check]
        auth["Authentication<br/>(Sanctum cookie sessions)"]
        catalog["Catalog and search"]
        product["Product and offers"]
        checkout["Checkout and orders"]
        homepage["Homepage layout<br/>(ordered list of blocks)"]
        banner[Banner service]
        best[Best sellers service]
        deals[Deals service]
    end

    db[("PostgreSQL<br/>with pg_trgm")]
    payment["Simulated payment<br/>(success or decline)"]

    visitor --> status
    visitor --> pages
    status --> client
    pages --> client
    pages --> cart
    client --> health
    client --> auth
    client --> catalog
    client --> product
    client --> checkout
    client --> homepage
    client --> banner
    client --> best
    client --> deals
    health --> db
    auth --> db
    catalog --> db
    product --> db
    checkout --> db
    homepage --> db
    banner --> db
    best --> db
    deals --> db
    checkout --> payment

    classDef planned stroke-dasharray: 5 5
    class pages,cart,auth,catalog,product,checkout,homepage,banner,best,deals,payment planned
```

- **The frontend only displays data.** It calls the API and has no homepage content of its own.
- **Homepage blocks are independent.** The layout endpoint says which blocks to show and in what order. Each block then loads from its own service, so one failing block does not break the page.
- **Search needs no extra server.** PostgreSQL handles typos and partial names with `pg_trgm`.
