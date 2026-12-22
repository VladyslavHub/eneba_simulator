# Deployment

Planned. Nothing is deployed yet.

```mermaid
flowchart LR
    browser([Browser])
    subgraph vercel["Vercel (free)"]
        web["React app<br/>static files"]
    end
    subgraph render["Render (free)"]
        api["Laravel API<br/>Docker container"]
    end
    subgraph aiven["Aiven (free)"]
        db[("PostgreSQL")]
    end
    browser -->|loads the app| web
    browser -->|calls /api| web
    web -->|rewrite /api| api
    api -->|SQL| db

    classDef planned stroke-dasharray: 5 5
    class web,api,db planned
```

- **The API sleeps** after 15 minutes without traffic and takes about a minute to wake, so the frontend needs clear loading states.
- **The browser sees one domain.** Vercel forwards `/api` to Render (a rewrite), so sign-in cookies work and no CORS setup is needed.
- **Locally**, all three parts run on one computer and Vite forwards `/api` to Laravel.
