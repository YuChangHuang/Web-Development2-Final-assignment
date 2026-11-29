# Deploying Ride Lab with a domain and HTTPS

This guide puts Ride Lab on a Hetzner Cloud server with your own domain and a
free HTTPS certificate. Any Linux VPS that can run Docker works the same way.

**What you need**

1. A Hetzner Cloud server. The small shared-CPU x86 plan with 2 vCPU / 4 GB RAM
   (CX22 at the time of writing, about 4 EUR a month) is plenty.
2. A domain name (about 10 to 15 EUR a year from any registrar).
3. Stripe keys if you want to sell Premium (test keys are fine to start).
4. About 30 minutes.

**What runs on the server**

| Container | Job | Public? |
|-----------|-----|---------|
| `caddy` | Builds and serves the Vue frontend. Gets and renews the HTTPS certificate from Let's Encrypt, redirects HTTP to HTTPS and `www.` to the bare domain, adds security headers, sends `/api/*` and `/go/*` to PHP. | Ports 80 and 443 |
| `php` | Runs the JSON API and the shop-link redirect. Code is built into the image, errors are logged, not shown. | No |
| `mysql` | MariaDB database. | No, internal only |

There is no phpMyAdmin, no open database port and no demo account on the live server.

## 0. Create the Hetzner server

1. Sign up at https://console.hetzner.cloud and create a project, for example "Ride Lab".
2. **Add your SSH key** (Security > SSH keys). On your computer, show it with
   `cat ~/.ssh/id_ed25519.pub`, or create one first with `ssh-keygen -t ed25519`.
3. **Add Server:**
   * Location: the one closest to your visitors (Germany/Finland for Europe).
   * Image: **Ubuntu 24.04**.
   * Type: **Shared vCPU, x86**, the cheapest plan with 4 GB RAM.
   * Networking: keep public IPv4 and IPv6 on.
   * SSH key: select the one you added.
   * Firewall: create one that allows inbound **TCP 22, TCP 80, TCP 443 and UDP 443** only.
   * Backups: optional, adds 20% to the price and gives daily whole-server snapshots.
     Recommended once real users sign up.
4. Click **Create & Buy now**. Copy the server's IPv4 address from the server page.
5. Connect: `ssh root@YOUR_SERVER_IP`

## 1. Point the domain at the server

At your domain registrar, add two DNS records using the server's IP address:

| Type | Name | Value |
|------|------|-------|
| A | `@` | your server's IPv4 address |
| A | `www` | your server's IPv4 address |

(Add matching `AAAA` records too for IPv6.) DNS can take a few minutes to an
hour to update. Check with `ping yourdomain.com`.

## 2. Prepare the server

```bash
# Install Docker
curl -fsSL https://get.docker.com | sh

# Firewall: allow only SSH and web traffic
ufw allow OpenSSH
ufw allow 80/tcp
ufw allow 443
ufw --force enable

# Get the code
git clone https://github.com/YuChangHuang/Web-Development2-Final-assignment.git ridelab
cd ridelab
```

## 3. Fill in the settings

```bash
cp deploy/.env.production.example .env
openssl rand -base64 24   # run twice, use the outputs as the two database passwords
openssl rand -hex 32      # use the output as JWT_SECRET
nano .env
```

Set `DOMAIN`, `ACME_EMAIL`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `JWT_SECRET` and the
Stripe keys. Keep a copy of the passwords in a password manager. The `.env` file
stays on the server and is never committed.

Before launch, also put your real contact email in `frontend/src/siteInfo.js`
(shown on the About, Privacy and Terms pages), commit it, and pull it on the server.

## 4. Start the site

```bash
docker compose -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.prod.yml logs -f caddy
```

The first build takes a few minutes (it installs the frontend and PHP packages).
Within a minute of starting, the Caddy log should say it obtained a certificate.
Open `https://yourdomain.com`. The first start also creates the database and loads
the bike catalogue and shop links. It does **not** create any accounts.

## 5. Create your admin account

Register on the site like a normal user, then make that account an admin:

```bash
docker compose -f docker-compose.prod.yml exec mysql \
  sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" ride_lab \
  -e "UPDATE users SET role = '\''admin'\'' WHERE username = '\''YOUR_USERNAME'\''"'
```

Log out and back in, and the Admin menu appears.

## 6. Stripe (sizing report payments)

1. In the Stripe Dashboard, finish account activation (business details, bank account).
2. Put the keys in `.env`: test keys (`sk_test_`, `pk_test_`) to try it, live keys
   (`sk_live_`, `pk_live_`) to take real money.
3. Add a webhook: Developers → Webhooks → Add endpoint, URL
   `https://YOUR_DOMAIN/api/stripe/webhook`, events `checkout.session.completed`,
   `checkout.session.async_payment_succeeded` and `charge.refunded`. Copy its signing
   secret (`whsec_...`) into `STRIPE_WEBHOOK_SECRET`. Test and live mode each have
   their own webhook and secret.
4. Restart: `docker compose -f docker-compose.prod.yml up -d`
5. Buy a report once with a test card (`4242 4242 4242 4242`) while on test keys, and
   check the webhook shows a 200 response in the Dashboard.

### Receipts, invoices and VAT

* **Receipts:** every checkout sends the buyer's email as `receipt_email`. Also turn on
  Settings → Customer emails → "Successful payments" in the Dashboard, or Stripe sends nothing.
  Put your business name, address and VAT/KvK number under Settings → Business → Public details;
  they appear on receipts.
* **Invoices:** set `STRIPE_INVOICES=1` and Stripe creates a numbered invoice (PDF) for every
  purchase and emails it. Business buyers need this to reclaim VAT. Stripe charges a small fee per
  invoice; check Billing → Invoices pricing first.
* **VAT (Stripe Tax):** selling digital services to consumers in the EU means charging the VAT of the
  buyer's country (OSS scheme). Turn on Stripe Tax in the Dashboard (Tax → Get started: add your
  business address and your OSS registration, set the default tax behaviour to **inclusive** so
  EUR 9.99 / EUR 19 stay the prices people pay), then set `STRIPE_AUTOMATIC_TAX=1`. Checkout then
  asks for the billing country and adds the right VAT. If you use your own Price IDs, set their tax
  behaviour to inclusive too. Ask your accountant whether you need OSS or are under the EUR 10,000
  EU-wide threshold.
* **VAT numbers:** `STRIPE_TAX_ID=1` adds a field for business buyers' VAT numbers (reverse charge).

Restart after changing these (`docker compose -f docker-compose.prod.yml up -d`).

A purchase is unlocked by whichever comes first: the buyer returning to `/premium`, or
the webhook (so closing the tab after paying is fine). Refunds: refund the payment in
the Stripe Dashboard; the webhook then ends the pass or removes the unused report.

## Updating the site

```bash
cd ridelab
git pull
docker compose -f docker-compose.prod.yml up -d --build
```

Database changes are not applied automatically on later starts. Run any new SQL by
hand, for example:

```bash
docker compose -f docker-compose.prod.yml exec -T mysql \
  sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" ride_lab' < app/database/update_bike_catalogue.sql
```

The README lists which update scripts exist and the order to run them in ("Updating an existing database").

## Backups

Back up both the database and the uploaded photos. Run this daily (for example
from `crontab -e`) and copy the files off the server:

```bash
cd /root/ridelab
docker compose -f docker-compose.prod.yml exec -T mysql \
  sh -c 'mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" ride_lab' \
  | gzip > /root/backup-db-$(date +%F).sql.gz
docker compose -f docker-compose.prod.yml exec -T php \
  tar -czf - -C /app/public uploads > /root/backup-uploads-$(date +%F).tar.gz
```

## Looking at the database

There is no phpMyAdmin on the live site on purpose. To inspect data:

```bash
docker compose -f docker-compose.prod.yml exec mysql \
  sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" ride_lab'
```

Which shop links get clicked:

```sql
SELECT o.retailer_name, o.brand, o.model, c.source_page, COUNT(*) AS clicks
FROM affiliate_clicks c JOIN bike_offers o ON o.id = c.offer_id
GROUP BY o.id, c.source_page ORDER BY clicks DESC;
```

## Troubleshooting

* **No certificate / browser warning:** DNS isn't pointing at the server yet, or
  ports 80/443 are blocked. Check `docker compose -f docker-compose.prod.yml logs caddy`.
* **"Something went wrong" from the API:** check `docker compose -f docker-compose.prod.yml logs php`.
  `Missing required environment variable` or `JWT_SECRET must be set` means `.env` is incomplete.
* **Changed DB passwords in `.env` after the first start:** MariaDB keeps the old
  ones. Either change them inside MariaDB or, if the site has no real data yet,
  reset with `docker compose -f docker-compose.prod.yml down -v` (this deletes the
  database and uploaded photos).
