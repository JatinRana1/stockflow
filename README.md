# StockFlow

StockFlow is a single-warehouse inventory application for small businesses. It lets a team receive stock, sell to named or walk-in customers and trace a balance back to the people and documents that changed it. The shared ledger helps prevent duplicate receipts, overselling and disagreements between stock counts and transaction records.

[Read the published case study](https://developer-portfolio-delta-ruby.vercel.app/projects/stockflow) · [Architecture diagrams](docs/DIAGRAMS.md) · [Verification results](docs/portfolio/RUNTIME_VERIFICATION.md)

## Features

- Searchable master data with permanent SKUs and archival safeguards.
- Purchase and sale forms with live INR totals, price checks and read-only receipts.
- Product-level history, reorder alerts and a searchable read-only movement ledger.
- Dashboard with 7, 30 and 90-day trends, category stock distribution and best sellers.
- Five Admin reports with filtered, streamed CSV downloads.
- A [read-only v1 API](docs/API.md) with personal access tokens and an [importable Postman collection](docs/StockFlow.postman_collection.json).

## Technology and architecture

Laravel 13, PHP 8.6, MySQL 8.4, Sail, Blade, Tailwind CSS 4, Alpine.js, Chart.js, Vite, Sanctum and PHPUnit. The project uses Node 24 and pinned Composer and npm lockfiles.

Controllers coordinate form requests, policies, Eloquent and server-rendered views. [InventoryService](app/Services/InventoryService.php) handles all postings. [ReportService](app/Services/ReportService.php) supplies the same filtered queries to HTML reports and downloads.

Each category has many products. A user posts a transaction linked to a supplier for purchases or an optional customer for sales. Each priced movement links a product to one document and stores its SKU, name, price, signed quantity and before/after balance. See [database design](docs/DATABASE.md) and [architecture](docs/ARCHITECTURE.md).

### Posting and concurrency

1. Validate the form and normalize product IDs, quantities and prices.
2. Lock the actor inside a MySQL transaction. An identical retry with the same user and UUID returns the previous receipt. Changed input under that key returns HTTP 409.
3. Lock the selected party, then lock products in ascending ID order. Check availability, current selling prices and numeric limits.
4. Calculate totals in integer paise and persist decimal amounts. Commit the header, balances and movements together. A rejected line rolls back the entire posting.

| Permission | Staff | Admin |
| --- | --- | --- |
| View products, quantities, movement history and sales | Yes | Yes |
| Record sales and maintain customers | Yes | Yes |
| Change catalog, archive customers or manage users | No | Yes |
| Manage suppliers and purchases or see costs | No | Yes |
| Access reports, exports and estimated retail value | No | Yes |
| Issue personal read tokens within role limits | Yes | Yes |

## Local installation

Use Docker with Compose, Git and a shell supported by Sail. From a fresh checkout, create a local environment file once.

```bash
cp .env.example .env
```

Set a unique nonempty local DB_PASSWORD before first startup. Use the example MySQL host and database settings. If Composer dependencies are missing, bootstrap them with Docker.

```bash
docker run --rm -u "$(id -u):$(id -g)" -v "$PWD:/var/www/html" -w /var/www/html composer:2 install --no-scripts --ignore-platform-reqs --no-interaction
vendor/bin/sail up -d
vendor/bin/sail composer install --no-interaction
vendor/bin/sail artisan key:generate --no-interaction
vendor/bin/sail artisan migrate --no-interaction
vendor/bin/sail npm ci
vendor/bin/sail npm run build
```

For live asset changes, use `vendor/bin/sail npm run dev`. Open the application at the origin configured in APP_URL. Use `vendor/bin/sail stop` when finished.

### Local demo

```bash
vendor/bin/sail artisan db:seed --no-interaction
vendor/bin/sail artisan db:seed --class=SaleSeeder --no-interaction
```

The first command creates fictional master data and prints random passwords for newly created local demo accounts. Keep them private. Existing accounts are preserved. Use password recovery if necessary. The local log mailer writes sensitive reset links to storage/logs/laravel.log.

The optional second command posts purchases before sales through InventoryService. New samples span the last six days. Stable keys preserve earlier receipts on replay. For a public preview, follow the [restricted demo procedure](docs/DEPLOYMENT.md#isolated-portfolio-demo). Ordinary Staff access permits writes.

## Verification

The [25 December 2026 Sail run](docs/portfolio/RUNTIME_VERIFICATION.md) at `5f34473` passed **74 tests with 815 assertions and no skips**, including three MySQL concurrency scenarios.

Use the separate MySQL database named testing. Sail provisions it on initial MySQL volume setup. Confirm it is isolated from development before running the suite.

```bash
vendor/bin/sail exec -T -e DB_DATABASE=testing -e APP_ENV=testing laravel.test php artisan migrate --no-interaction
vendor/bin/sail bin phpunit
vendor/bin/sail bin phpunit tests/Feature/InventoryConcurrencyTest.php
vendor/bin/sail bin pint --dirty --format agent
vendor/bin/sail npm run build
```

The contention tests require pcntl and two MySQL connections. They use dedicated race_ tables in testing and retain committed fixtures. The [CI workflow](.github/workflows/ci.yml) provisions an isolated MySQL service, builds assets and checks tests and formatting.

## Technical documentation

| Start here | Explore further |
| --- | --- |
| [Engineering case study](docs/CASE_STUDY.md) | [Design trade-offs](docs/portfolio/TECHNICAL_DECISIONS.md) and [annotated code](docs/portfolio/CODE_EXAMPLES.md) |
| [Architecture](docs/ARCHITECTURE.md) | [Request paths](docs/portfolio/SYSTEM_ARCHITECTURE.md) and [dependency versions](docs/portfolio/TECH_STACK.md) |
| [Database design](docs/DATABASE.md) | [Migration details](docs/portfolio/DATABASE_DESIGN.md) and [schema diagram source](docs/portfolio/diagrams/schema.mmd) |
| [Posting and reporting rules](docs/portfolio/BUSINESS_LOGIC.md) | [Last-unit race](docs/DIAGRAMS.md#5-two-different-actors-selling-the-final-unit) and [report flow source](docs/portfolio/diagrams/reports.mmd) |
| [Security and tests](docs/portfolio/SECURITY_AND_TESTING.md) | [API authentication and requests](docs/API.md) and [release runbook](docs/DEPLOYMENT.md) |

## Limitations and future work

- One warehouse, whole units, INR and one application calendar. UTC is the default. Document dates can differ from actual posting times.
- Inventory value estimates current retail value using stock × current selling price. It does not measure cost, realized revenue or accounting profit.
- Posted records are immutable through the application. Direct SQL and bulk writes bypass model events.
- Returns, corrections, physical count adjustments and historical costing are future work. Agree on correction procedures before live use.
- Before deployment, provision a private Admin, configure HTTPS, secure cookies, production mail, backups and least-privilege database access. Disable debug output and protect secrets. Review [the checklist](docs/TASKS.md).
