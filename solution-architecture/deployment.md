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
    mail["Mailjet (free)<br/>sends email"]
    browser -->|loads the app| web
    api -->|HTTPS| mail
    browser -->|calls /api| web
    web -->|rewrite /api| api
    api -->|SQL| db

    classDef planned stroke-dasharray: 5 5
    class web,api,db,mail planned
```

- **The API sleeps** after 15 minutes without traffic and takes about a minute to wake, so the frontend needs clear loading states.
- **The browser sees one domain.** Vercel forwards `/api` to Render (a rewrite), so sign-in cookies work and no CORS setup is needed.
- **Email goes through Mailjet's HTTPS API**, because Render's free plan blocks SMTP. Links in the emails point at the Vercel address.
- **Locally**, all three parts run on one computer, Vite forwards `/api` to Laravel and emails are written to a log instead of sent.
