# FreightPro — Intelligent Freight Chartering & Cargo Procurement

A college-level ASDD prototype: a web dashboard that helps a procurement/chartering team
choose a vessel type, estimate freight cost and see risk for a bulk-cargo shipment.
It is **rule-based decision support using sample data** — no machine learning and no live market data.

**Stack:** PHP 8 (PDO, no framework) · MySQL 8 · Bootstrap 5 · Chart.js · Docker · GitHub Actions

## Features
- Login (hashed passwords, CSRF protection, prepared statements)
- Dashboard with KPIs, charts, market overview, alerts
- New Analysis → vessel compatibility, recommendation, estimated cost, market guidance, risk, notes
- Request history with search/filters, printable result page
- Ports & Vessels reference tables, Analytics page (7 charts), Alerts page

## Run locally (XAMPP Apache + MySQL80 service)
1. Create the database: run `database/schema.sql`, then `database/seed.sql` in MySQL 8.
2. Copy `.env.example` to `.env` and set `DB_USER` / `DB_PASSWORD` (never commit `.env`).
3. Put the project in `C:\xampp\htdocs\FreightPro` (or run `php -S localhost:8000` inside it) and open it.
4. Demo login: `admin@freightpro.com` / `admin123`

## Run with Docker
```
copy .env.example .env      # set DOCKER_DB_PASSWORD and DOCKER_DB_ROOT_PASSWORD
docker compose up --build
```
Open http://localhost:8080. Docker uses its own MySQL container (host port 3307), so it does not clash with MySQL80.

## Tests / CI
`php tests/run_tests.php` tests the rules engine. GitHub Actions (`.github/workflows/ci.yml`) lints PHP, runs the tests and builds the Docker image.

## Business rules (see `includes/engine.php`)
- **Compatibility:** vessel draft/LOA/beam must fit both ports; capacity vs cargo. *Not Suitable* = limit exceeded; *Conditional* = >1 voyage, draft margin < 0.5 m, or utilisation < 40%.
- **Recommendation:** respect preferred vessel → Suitable options (else Conditional) → lowest reference rate.
- **Market guidance:** current rate vs previous 6-month average (±5%).
- **Risk:** points from congestion, conditional vessel, few options, high rate, rate volatility.

## Project layout
`index.php` dashboard · `analysis.php` form · `result.php` result · `history.php` · `reference.php` · `analytics.php` · `alerts.php` · `login.php`/`logout.php`
`includes/` (auth, functions, engine, data, layout) · `config/database.php` · `api/analytics.php` · `database/` · `assets/` · `tests/`
