# Deploying

Four free services: **Aiven** runs the database, **Render** runs the Laravel API, **Vercel** serves the React app and forwards `/api` to Render, and **Mailjet** sends the verification and password reset emails. Do the steps in order. The code must be on the `main` branch on GitHub first.

An **environment variable** is a setting given to a running program from outside the code. It is where passwords go, so they never reach Git.

## 0. Email (Mailjet)

Render's free plan blocks the usual mail protocol (SMTP), so the API sends through Mailjet's HTTPS API. The free plan allows 200 emails a day and 6,000 a month ([pricing](https://www.mailjet.com/pricing/)). Menu names on Mailjet may differ a little from these.

1. Sign up at https://www.mailjet.com, choose the **Free** plan and activate the account from the email they send.
2. Open **Account settings > Senders & Domains > Add a sender address**, enter the address emails should come from and click the confirmation link sent to it ([how to](https://documentation.mailjet.com/hc/en-us/articles/360042759253-How-to-add-a-sender-address)). Without a domain of your own, this has to be your own mailbox address, and such emails often land in spam.
3. Open **Account settings > API Key Management** and copy the **API Key** and the **Secret Key**. The secret is shown only once. Treat both as passwords.
4. Enter them in Render (step 2.4 for a new service). If the service already exists, open its **Environment** tab and add these, then save:

   | Variable | Value |
   |---|---|
   | `MAIL_MAILER` | `mailjet` |
   | `MAILJET_API_KEY` | The API Key |
   | `MAILJET_SECRET_KEY` | The Secret Key |
   | `MAIL_FROM_ADDRESS` | The address confirmed in step 2 |

5. Check it on the live site: sign up with an address you can read, open the link in the email and press **Confirm my email**, then try **Forgot password?**. If nothing arrives, look in the spam folder, then in Render's **Logs** and in Mailjet's message statistics.

Email links are built from `APP_URL` (step 4), so it must be the Vercel address.

## 1. Database (Aiven)

1. Sign up at https://aiven.io and create a **PostgreSQL** service on the **Free** plan. If you can choose a region, pick one in Europe.
2. Wait until the service shows **Running**.
3. On its **Overview** page, copy the **Service URI** (`postgres://avnadmin:...@...:.../defaultdb?sslmode=require`). It contains the password: do not put it in a file or a chat.

The database tables are created automatically when the API starts. `pg_trgm` is enabled the same way.

## 2. API (Render)

1. In a terminal, in `backend/`, run `php artisan key:generate --show` and copy the whole output, including `base64:`. This is the production `APP_KEY`, which Laravel uses to encrypt cookies.
2. If Aiven put your database outside Europe, first change `region` in `render.yaml` (`oregon`, `ohio`, `virginia`, `frankfurt` or `singapore`). It cannot be changed later. Commit the change and merge it to `main`, because Render reads the file from there.
3. Sign up at https://render.com with GitHub. Choose **New > Blueprint** and select this repository. A Blueprint is Render's name for setting up a service from a settings file in the repository, here `render.yaml`, instead of filling in forms.
4. Render asks for these values:

   | Variable | Value |
   |---|---|
   | `APP_KEY` | The output from step 1 |
   | `DB_URL` | The Aiven Service URI |
   | `APP_URL` | `https://example.vercel.app` for now (fixed in step 4) |
   | `SANCTUM_STATEFUL_DOMAINS` | `example.vercel.app` for now (fixed in step 4) |
   | `MAILJET_API_KEY`, `MAILJET_SECRET_KEY`, `MAIL_FROM_ADDRESS` | From step 0 |

5. Deploy. The first build takes several minutes. Then open `https://<your-service>.onrender.com/api/health`. It should show `{"status":"ok","search":"ok"}`. If not, read the **Logs** tab.

## 3. Frontend (Vercel)

1. In `frontend/vercel.json`, replace `REPLACE-WITH-YOUR-RENDER-SERVICE` with your Render service name (the part before `.onrender.com`; Render may add letters to it). Commit and merge to `main`.
2. Sign up at https://vercel.com with GitHub and choose **Add New > Project** for this repository.
3. Set **Root Directory** to `frontend`. Vercel detects Vite, so leave the build settings as they are. No environment variables are needed.
4. Deploy and copy the address, such as `https://your-project.vercel.app`.

## 4. Tell the API its public address

In Render, open the service's **Environment** tab, set these and save (the service redeploys):

- `APP_URL`: `https://your-project.vercel.app`
- `SANCTUM_STATEFUL_DOMAINS`: `your-project.vercel.app` (no `https://`, no slash). Sign-in will only work from this address.

Then open the Vercel address. The homepage should show the banner, best sellers and deals.

Also open `/api/health` on both addresses, `https://<your-service>.onrender.com` and `https://your-project.vercel.app`. The answers must match. If they differ, check the service name in `frontend/vercel.json`.

## 5. Check the wake-up wait

Render stops a free service after 15 minutes without traffic, and starting it takes about a minute ([Render docs](https://render.com/docs/free)). Vercel waits at most 120 seconds for a forwarded request ([Vercel limits](https://vercel.com/docs/limits)). Check that this is enough:

1. Leave both addresses closed for 20 minutes.
2. Run this in a terminal, with your Vercel address:

       curl -s -w '\n%{http_code} after %{time_total}s\n' -H 'Accept: application/json' https://your-project.vercel.app/api/health

3. Good: the JSON from step 2.5, then `200`, in under 120 seconds. Bad: `502` or `504`, or a web page instead of JSON (Render's "loading" page). Report which one you got.
4. Repeat the 20-minute wait and open the site in a browser, to see what a first visitor sees.

## Good to know

- **Sample data** is loaded when the API first starts on an empty database, and not again.
- **Aiven powers off** free services that stay unused. It emails first, and you can power it back on in the console. Check it before showing the project to anyone.
- **Secrets added to `render.yaml` later** are not asked for again: add them in the **Environment** tab.
- **Proxy limit:** the Render address is also reachable directly, and the API sees a proxy's address instead of the visitor's. Any rate limit must not rely on the IP address alone.
- **Database encryption:** `sslmode=require` encrypts the connection but does not verify the server's certificate. Verifying it needs Aiven's CA file, which we skip for this demo.
