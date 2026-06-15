# Ride Lab (Web Development 2)

Road cycling catalogue, geometry comparison, tyre pressure estimates, personal setups, and Stripe test payments — **Vue 3 SPA** + **PHP JSON API**.

## Quick start

### Backend (Docker)

```bash
docker compose up -d --build
```

- App (nginx + PHP + built SPA): http://localhost  
- phpMyAdmin: http://localhost:8081  
- MySQL: `localhost:3307` (user `root`, password `secret123`, database `ride_lab`)

First run loads `app/database/schema.sql` and `app/database/seed.sql`.

### Backend environment

Copy `.env.example` to your shell or add variables to `docker-compose.yml` under `php.environment`. Important:

| Variable | Purpose |
|----------|---------|
| `JWT_SECRET` | Signing key for JWT (change in production) |
| `APP_PUBLIC_URL` | Public URL of the SPA (no trailing slash), used in Stripe success/cancel URLs |
| `STRIPE_SECRET_KEY` | Stripe **test** secret key |
| `STRIPE_PUBLISHABLE_KEY` | Stripe **test** publishable key (exposed to frontend via `/api/premium/status`) |
| `STRIPE_PREMIUM_PRICE_ID` | Optional Price ID; if empty, Checkout uses inline `price_data` (test mode) |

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

## Demo accounts (from seed)

| Username | Password | Role |
|----------|----------|------|
| `demo_user` | `password` | user |
| `admin` | `password` | admin |

## API overview (JSON only)

- `POST /api/auth/register`, `POST /api/auth/login`, `GET /api/auth/me`, `POST /api/auth/logout` (logout is client-side token discard; endpoint confirms)
- `GET /api/bikes` (search, brand, category, sort, pagination), `GET/POST/PUT/DELETE /api/bikes/{id}` (admin for mutations)
- Body measurements: `GET /api/body-measurements/me`, `POST /api/body-measurements`, `PUT`/`DELETE` on `/me` or `/{id}`
- My bikes: `GET/POST/PUT/DELETE /api/my-bikes` (free: max 3 setups, premium: max 10)
- `GET /api/compare?ids=1,2,3`
- `GET /api/ranking` (auth + measurements)
- `GET|POST /api/tyre-pressure/calculate`
- Premium: `POST /api/premium/checkout-session`, `GET /api/premium/status`, `POST /api/premium/verify-session` (server-side Stripe session verification)

## Upgrading an existing WD1 database

Run `app/database/migration_wd2_from_wd1.sql` once (adjust if columns already exist).

## AI disclosure (submission)

This project was developed with assistance from an AI coding assistant (ChatGPT/GPT) for scaffolding, refactoring, and documentation. All work was reviewed; the author understands the code and can explain design decisions, security choices (JWT, Stripe verification, role checks), and how to run and test the application.
