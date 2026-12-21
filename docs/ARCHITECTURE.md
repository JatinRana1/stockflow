# StockFlow architecture

## Installation audit

Sail runs PHP 8.6.0 and MySQL 8.4.13. Sail Composer reported these installed direct dependencies.

| Group | Packages and versions |
| --- | --- |
| Runtime | laravel/framework 13.48.0, laravel/sanctum 4.5.0, laravel/tinker 3.2.0 |
| Development | laravel/boost 2.11.1, laravel/pail 1.3.0, laravel/pao 1.1.6, laravel/pint 1.33.0, laravel/sail 1.72.0 |
| Tests | phpunit/phpunit 12.5.50, fakerphp/faker 1.24.1, mockery/mockery 1.6.15, nunomaduro/collision 8.9.6 |

Day 1 uses Blade, Tailwind CSS and @tailwindcss/vite 4.3.5, Vite 8.4.4, laravel-vite-plugin 3.2.1, Alpine.js 3.17.6, Lucide 1.94.0 and @fontsource-variable/inter 5.3.2. The npm lockfile also resolves concurrently 10.1.0 and optional @laravel/multiplex 0.4.5. See [design guidelines](DESIGN.md). Keep PHPUnit and Sail. Livewire and Pest are outside the MVP. Chart.js 4.6.3 loads only on pages with chart canvases.

## Day 1 access

The web guard uses Laravel sessions, CSRF protection, Eloquent credentials and the hashed password cast. Login limits failures per normalized email and IP, regenerates the session and respects intended destinations. Logout invalidates the session and rotates the CSRF token. Password recovery uses the Laravel broker, active accounts only and APP_URL for trusted reset links. Configure a real mailer and HTTPS before deployment.

Only active accounts with recognized roles can access the dashboard. UserPolicy restricts account creation and status changes to Admin. Admins cannot deactivate themselves. Status changes lock both users in ID order and recheck the actor to prevent concurrent lockout. Roles are assigned at creation. Public registration is unavailable.

Local seeding creates admin@example.test and staff@example.test only when absent, with random passwords. Use Forgot password to regain access. The local log mailer writes reset links to storage/logs/laravel.log. Treat these as secrets.

## Approved request flow

Keep a single Laravel application and MySQL database. A synchronous posting gives the user a definitive receipt or failure and keeps all inventory writes in one commit.

1. Named web routes use session authentication and an active-account check. Controllers authorize through policies matching [the access matrix](REQUIREMENTS.md). Form Requests validate nested fields and allowlist input.
2. Resource controllers use Eloquent relationships for catalog and contact management. Blade components render prepared data. Share filtered queries between reports and exports. Eager load related records, including archived references for history.
3. Separate purchase and sale endpoints select the operation server-side. Both call one injected InventoryService. Keep all balance writes here, including demo receipts. Avoid observer-driven stock updates.
4. The [v1 API](API.md) uses Sanctum bearer authentication, active-account checks, token abilities and model policies. Only explicit API Resource fields are returned. The six reads include /api/v1/stock-movements. Personal tokens expire after 30 days and are revoked on password reset and deactivation.

## Posting contract

1. Authorize the operation. Accept a per-form UUID, party and 1–100 distinct product IDs with integer quantities of 1–1,000,000 each. Accept non-negative purchase costs with at most two decimal places from Admin. Use displayed sale prices only to detect stale quotes. Reject client totals, actors and balances.
2. Normalize IDs, whole quantities and two-decimal INR costs, then sort by product ID. Hash the operation, supplier or optional customer, document date, notes and normalized lines. The server derives the reference from the committed header ID.
3. Within one MySQL transaction, lock the actor and recheck permission to post the requested transaction. This serializes submissions per actor, including first use of a key. Look up the actor and UUID before checking mutable supplier or product data. An identical retry returns the existing receipt. A changed payload returns HTTP 409. The unique database constraint provides a second safeguard.
4. Lock the active supplier or selected customer, then each active product in ascending ID order with lockForUpdate. Parse cost strings into integer paise and check multiplication against the remaining DECIMAL(16,2) capacity before adding each amount. Use the locked product selling price for sales. Require a matching quoted price to detect stale forms. Check stock limits and availability under lock.
5. Persist the header and apply each signed quantity change with its priced movement, product snapshot and before/after balances. Roll back all writes on failure. Retry concurrency failures at most twice. After exhaustion retain the key and ask the user to retry.
6. Render the receipt after commit. Keep external side effects outside retries. Generate a fresh key for each new intentional posting.

Purchase and sale dates are calendar dates through the current application day. The separate UTC posting timestamp records when stock actually changed. Cost inputs are decimal strings. The Alpine preview uses integer paise and the server validates and recalculates independently.

## Day 4 history and sales

Sales support a named customer or a walk-in. The shared transaction screens use separate purchase and sale permissions. Each detail route verifies the document type to prevent access through a different URL. Sales reduce stock and append a negative movement. The receipt preserves the selling price at posting.

History orders movements by descending movement ID and filters by document date. It selects only display fields and eager loads the document and creator without prices, totals, notes or supplier data. Staff see purchase references as plain text. Product pages aggregate positive and negative quantities separately and show five recent movements.

## Local fixtures

After the Day 1 and Day 2 demo data exists, run `vendor/bin/sail artisan db:seed --class=PurchaseSeeder --no-interaction` to post three sample receipts through InventoryService. The seeder is local-only and uses stable UUIDs. Use the two input factories with `raw()` to build request arrays. Avoid direct model factory inserts for stock history.

Run `vendor/bin/sail artisan db:seed --class=SaleSeeder --no-interaction` locally for three sample sales. This first replays PurchaseSeeder and uses InventoryService for each sale. Both seeders are optional.

## MySQL lock tests

InventoryConcurrencyTest uses two PHP processes, independent MySQL sessions and a socket barrier. One worker holds the outer transaction until the other session reaches the expected locking read. These tests require Sail with pcntl and an isolated MySQL database named testing. They retain committed fixtures under the race_ prefix and create fresh products per scenario. MySQL CREATE TABLE LIKE copies indexes but omits foreign keys. The regular feature suite covers the migrated schema.

## Analytics and valuation

The MVP estimates retail inventory value as the sum of active products’ current stock multiplied by their current INR selling price. This Admin-only estimate changes when prices change and ignores discounts, acquisition cost and unsold losses. It cannot establish accounting inventory value, cost of goods sold or profit.

Daily totals use the document date in the application calendar (UTC by default), counting each posted header once. Ranges include today. Low stock includes zero and all quantities at or below the reorder point. Distribution shows the eight largest categories by current units, grouping remaining units together. Best sellers rank by units sold over the selected period. Staff see sales and operational counts. Purchase spend, supplier totals and estimated retail value require Admin access.

## Reporting

Only Admin can access reports and exports. Summaries and CSV reuse ReportService filters. Document rows sum the matching priced lines by document. A product filter therefore includes only that product’s value. Date filters use inclusive business document dates. Inventory and low stock show current active products. Movement quantities are signed. Historical category filters use current product category membership. Downloads stream batches of 500 rows and escape formula-like fields. Large exports may span concurrent changes.

## Security and failure controls

| Risk | Control |
| --- | --- |
| Account takeover | Throttle login by email and IP, use generic failures, regenerate session on login, invalidate it and rotate CSRF token on logout. Require HTTPS and secure HTTP-only session cookies in production. |
| Escalation or lockout | Provision the first Admin privately with credentials supplied at setup. Restrict role writes to Admin. Serialize account changes and protect the last active Admin. Check permissions on each request, including direct record URLs. |
| Tampering or disclosure | Use CSRF protection on writes, bound queries, allowed sort columns and escaped Blade output. Omit purchase amounts from Staff views, API fields and related objects. Disable production debug output and keep credentials and contact data out of logs. |
| Export abuse | Authorize and throttle downloads, validate date ranges, stream properly quoted CSV and neutralize spreadsheet formula prefixes including those after whitespace or control characters. |
| Overselling or partial receipts | Test simultaneous requests on separate MySQL connections, forced rollback after the first line and duplicate-key races. Log operation, actor and request key for investigation. |
