# Ride Lab (Web Development 2)

Road cycling catalogue, geometry comparison, tyre pressure estimates, personal setups, and Stripe test payments — **Vue 3 SPA** + **PHP JSON API**.

## Quick start

### Backend (Docker)

```bash
cp .env.example .env
docker compose up -d --build
```

- App (nginx + PHP + built SPA): http://localhost  
- MySQL: `127.0.0.1:3307` (user and password from your `.env`, database `ride_lab`)
- phpMyAdmin (optional): `docker compose --profile tools up -d`, then http://localhost:8081

First run loads `app/database/schema.sql`, `app/database/seed.sql` (bike catalogue and shop links) and
`app/database/demo_data.sql` (demo accounts, local only).

For the live site see [deploy/DEPLOY.md](deploy/DEPLOY.md) (Hetzner, Docker, Caddy with automatic HTTPS).

### Backend environment

Settings live in `.env` (copied from `.env.example`, never committed). Important:

| Variable | Purpose |
|----------|---------|
| `DB_USER`, `DB_PASSWORD`, `DB_ROOT_PASSWORD` | Database accounts, set when the database volume is first created |
| `JWT_SECRET` | Signing key for JWT. Optional locally, required (32+ random characters) in production |
| `APP_PUBLIC_URL` | Public URL of the SPA (no trailing slash), used in Stripe success/cancel URLs |
| `STRIPE_SECRET_KEY` | Stripe **test** secret key |
| `STRIPE_PUBLISHABLE_KEY` | Stripe **test** publishable key (exposed to frontend via `/api/premium/status`) |
| `STRIPE_WEBHOOK_SECRET` | Signing secret of the `/api/stripe/webhook` endpoint |
| `STRIPE_PRICE_SINGLE`, `STRIPE_PRICE_PASS` | Optional Price IDs; if empty, Checkout uses €9.99 / €19 from `StripePremiumService::PRODUCTS` |
| `STRIPE_INVOICES`, `STRIPE_AUTOMATIC_TAX`, `STRIPE_TAX_ID` | Optional, `1` = on: invoice per purchase, VAT by Stripe Tax, VAT number field (see `deploy/DEPLOY.md`) |

### Frontend (development with Vite proxy)

```bash
cd frontend
npm install
npm run dev
```

Vite proxies `/api` to `VITE_DEV_PROXY_TARGET` (default `http://127.0.0.1:80`). Set `APP_PUBLIC_URL=http://localhost:5173` when testing Stripe Checkout from the dev server so redirects return to Vite.

### Frontend (production build into `app/public`)

```bash
cd frontend
npm install
npm run build
```

This writes `index.html` and `assets/` next to `app/public/index.php`. Nginx serves the SPA and forwards `/api/*` to PHP.

## Demo accounts (local only, from `demo_data.sql`)

| Username | Password | Role |
|----------|----------|------|
| `demo_user` | `password` | user |
| `admin` | `password` | admin |

## API overview (JSON only)

- `POST /api/auth/register`, `POST /api/auth/login`, `GET /api/auth/me`, `POST /api/auth/logout` (logout is client-side token discard; endpoint confirms)
- `GET /api/bikes` (search, brand, category, sort, pagination), `GET/POST/PUT/DELETE /api/bikes/{id}` (admin for mutations)
- Body measurements: `GET /api/body-measurements/me`, `POST /api/body-measurements`, `PUT`/`DELETE` on `/me` or `/{id}`
- My bikes: `GET/POST/PUT/DELETE /api/my-bikes` (free: max 3 setups, premium: max 10). A bike can name a stock build
  (`build_key`, `build_size`) and send `parts` with only the fields the rider changed; responses list every part field
  with its stock value and status (stock / modified / own / empty).
- Stock builds: `GET /api/bike-builds` — brand → model → year → size → build, the parts list and the parts library
  (data in `app/database/data/builds.csv`, checks: `php app/tests/BikePartsTest.php`)
- `GET /api/compare?ids=1,2,3`
- `GET /api/ranking?discipline=road|gravel|mtb` (saved measurements) or `POST /api/ranking` with measurements in the body (guests): best one or two sizes per model
- `GET|POST /api/tyre-pressure/calculate` (no login): rider_weight_kg, tyre_width_mm, bike_type, surface, rim_internal_mm, tubeless, hookless, wet. Checks: `php app/tests/TyrePressureTest.php`
- Account recovery: `POST /api/auth/forgot` `{email}` (mails a one-hour link; needs `SMTP_*` settings), `POST /api/auth/reset` `{token, password}`.
  Login, sign-up, reset and the anonymous forms are rate limited per visitor (`App\Services\RateLimiter`).
- Fit for one model: `GET|POST /api/fit/bike/{id}` (saved or sent measurements) — every size's verdict and the best size
- Search pages (server-rendered, JSON for the app): `/size-guide`, `/size-guide/{model}` (`GET /api/size-guides[/{slug}]`),
  `/compare/{a}-vs-{b}` (`GET /api/model-compare/{pair}`); sample report `GET /api/reports/sample`
- Cookie-free counting: `POST /api/events`; admin numbers `GET /api/admin/stats`, `GET /api/admin/feedback` (page `/admin/stats`)
- Anonymous forms: `POST /api/feedback/fit`, `POST /api/bike-requests`
- `GET /api/health` (no login): 200 `{"status":"ok"}` when PHP and the database work, 503 otherwise. For uptime monitoring.
- Sizing report (what the site sells): `GET /api/premium/status` (prices, pass end date, unused reports),
  `POST /api/premium/checkout-session` with `{"product": "single"|"pass"}`, `POST /api/premium/verify-session` after the
  buyer returns, `POST /api/stripe/webhook` (Stripe, checked by signature), `GET|POST /api/reports`, `GET /api/reports/{id}`

## Bike catalogue

Geometry is real manufacturer data: 20 road, gravel and mountain bike models, 122 frame sizes, each with the page it
was copied from. The source of truth is `app/database/data/bikes.csv` (rules and coverage in
`app/database/data/README.md`). After editing it run `python3 app/database/tools/build_bikes_sql.py`, and load it into
an existing database with `app/database/update_bike_catalogue.sql`.

## How the fit check works

`App\Services\FitAnalysisService` places the saddle from the inseam, then works out where the hands should be from
torso and arm length, riding style (race, sport, comfort) and flexibility. For each frame size it searches stem lengths
and spacer stacks to get the bars as close to that point as possible, and gives a verdict: good fit (normal stem and
spacers), fits with changes, or poor fit. The constants were tuned against brands' own size advice in
`app/tests/reference_sizes.php`. Run the checks with `for t in app/tests/*Test.php; do php $t; done` (no database needed).
Existing databases: run `app/database/update_body_measurements.sql` once.

## Affiliate links (income)

Bike detail, compare and ranking pages show **Check price** buttons from the `bike_offers` table (one or more shops per
brand + model), with a short notice and a full `/affiliate-disclosure` page.

1. A button links to `/go/{offerId}`, never straight to the shop.
2. `OutboundController` records the click in `affiliate_clicks` (offer, bike, page, time; no user or IP address).
3. It then redirects. If that shop is enabled in `App\Config::AFFILIATE_RETAILERS`, the product URL is wrapped in your
   affiliate tracking link first.

To go live with a program: replace the placeholder IDs in that retailer's `link_template` and set `'enabled' => true`;
replace the placeholder `product_url` values in `bike_offers` with real product pages; put your contact email in
`frontend/src/siteInfo.js` and list your programs on the affiliate disclosure page. Existing databases: run
`app/database/update_add_affiliate_links.sql` once.

## Search engines

Bike pages have readable URLs (`/bikes/12-cannondale-supersix-evo-54`; only the number is used), and every page sets
its own title, description, canonical link and robots tag (`frontend/src/utils/seo.js`, route `meta` in the router).
All sizes of a model point to the model's first size as canonical. `/robots.txt` and `/sitemap.xml` are built by
`App\Controllers\SeoController` from the live catalogue, using `APP_PUBLIC_URL`, so set that to the real domain.
The bike pages (`/bikes` and `/bikes/{id}-{slug}`) are also rendered by `SeoController`: PHP sends the built
`index.html` with the title, description, canonical link, Product structured data (JSON-LD) and the geometry table
already in it, so search engines and link previews see the content without running JavaScript. The Vue app then
mounts over it. The production PHP image builds the frontend itself to get that `index.html`
(`SPA_INDEX_FILE` can point elsewhere). After launch, add the site in Google Search Console and submit the sitemap.

## Updating an existing database

New installs get everything from `schema.sql`. A database created before these changes needs these scripts, once
each, in this order: `update_bike_catalogue.sql`, `update_add_affiliate_links.sql`, `update_body_measurements.sql`,
`update_privacy.sql`, `update_sizing_report.sql`, `update_rider_profile.sql`, `update_next_level.sql`,
`update_bike_setup.sql`, `update_bike_builds.sql`, `update_version_photos.sql`, `update_body_v3.sql` (sternum, arm and
thigh length, toe-touch and plank), `update_video_checks.sql` (saved video fit checks). Run `update_bike_catalogue.sql` again too: it adds the BMC Gen 5 sizes and the checked Giant and Specialized numbers.

## Privacy

Guests' measurements stay in their browser. Accounts store measurements only after the user ticks the consent box
(`body_measurements.consent_at`). `GET /api/account/export` returns everything stored about the user as JSON, and
`DELETE /api/account` (with the password) deletes the account, measurements, bikes and uploaded photos; payment rows
are kept without the user for the tax records. Both are on the `/account` page.

## Upgrading an existing WD1 database

Run `app/database/migration_wd2_from_wd1.sql` once (adjust if columns already exist).

## AI disclosure (submission)

This project was developed with assistance from an AI coding assistant (ChatGPT/GPT) for scaffolding, refactoring, and documentation. All work was reviewed; the author understands the code and can explain design decisions, security choices (JWT, Stripe verification, role checks), and how to run and test the application.
