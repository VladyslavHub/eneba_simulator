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
    browser -->|calls /api| api
    api -->|SQL| db

    classDef planned stroke-dasharray: 5 5
    class web,api,db planned
```

- **The API sleeps** after 15 minutes without traffic and takes about a minute to wake, so the frontend needs clear loading states.
- **The frontend and API are on different domains**, so production needs either a rewrite on Vercel or a CORS configuration.
- **Locally**, all three parts run on one computer and Vite forwards `/api` to Laravel.
