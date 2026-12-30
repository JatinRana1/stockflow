# Access controls and test evidence

## Sessions and recovery

- routes/web.php:21–31,45 and app/Http/Controllers/SessionController.php:14–40 implement guest login, active-account checks, session regeneration, intended redirect and logout with invalidation and CSRF token renewal. Login has a 30/minute route throttle and a separate five-failure check keyed by normalized email and IP with a 60-second decay. Public registration has no route.
- app/Http/Middleware/EnsureActive.php:12–22 logs out inactive or unknown roles on the next protected request. auth.session is also attached. Deactivation does not explicitly purge every stored session row.
- app/Http/Controllers/PasswordController.php:15–45 restricts broker requests to active users and returns generic request feedback. Reset validates token, email and a confirmed 12–72 character password. The callback changes the password, rotates the remember token and deletes API tokens in a transaction. User.php:45–50 in app/Models supplies the hashed cast. app/Providers/AppServiceProvider.php:22–28 builds reset links from the configured base URL. Mail delivery remains untested.
- CSRF evidence includes @csrf in resources/views/components/auth.blade.php:6, records/form.blade.php:5, transactions/create.blade.php:22 and components/record-actions.blade.php:12. bootstrap/app.php:10–20 retains the web group. Installed vendor/laravel/framework/src/Illuminate/Foundation/Configuration/Middleware.php:505–515 includes PreventRequestForgery. Its Http/Middleware/PreventRequestForgery.php:94–111 accepts reads, tests, exclusions, valid origins or matching tokens and otherwise throws. Feature tests alone do not establish browser enforcement.

## Authorization matrix

Policy paths start at app/Policies. All actions assume active users in normal mode.

|Area|Staff|Admin|Evidence|
|---|---|---|---|
|Categories and products|Read|Read, create, edit, archive|CategoryPolicy.php and ProductPolicy.php:10–32|
|Suppliers|Denied|Manage|SupplierPolicy.php:10–32|
|Customers|Read, create, edit|Also archive|CustomerPolicy.php:10–32|
|Sales|List, view and post across operators|Same|InventoryTransactionPolicy.php:20–33|
|Purchases|Denied|List, view and post|InventoryTransactionPolicy.php:10–18,35–38|
|Movements|Quantity history|Same plus authorized receipt access|StockMovementPolicy.php:9–12, app/Models/StockMovement.php:14–25|
|Reports and CSV|Denied|Read and export|app/Http/Requests/ReportRequest.php:9–12|
|Users|Denied|Create and change other accounts|UserPolicy.php:9–17, routes/web.php:46–50|
|Personal tokens|Own allowed reads|Also purchase reads|app/Models/User.php:18–28|

app/Http/Controllers/UserController.php:13–28 locks actor and target in ID order, rechecks Admin and deletes tokens on disable. app/Http/Middleware/RestrictPublicDemo.php:16–29 allows a limited set of named login, logout and browse routes and requires the designated Staff identity. Recovery, token management, API calls and inventory writes fall outside that list. Customer and receipt pages can display contacts, so a public demo needs isolated fictional data.

## Token lifecycle and input controls

[Token flow](diagrams/token-access.mmd). app/Http/Controllers/TokenController.php:20–52 requires current password, name and permitted distinct abilities. Under lock it checks active status, password consistency and current abilities, creates a 30-day token and returns the secret on issuance with private, no-store. Revocation queries the owner's tokens. routes/web.php:24–35 caps issuance and recovery requests at five per minute each, reset and CSV at ten each.

config/sanctum.php:40 sets the guard list to empty. routes/api.php:6–13 uses auth:sanctum and a shared 60/minute throttle. app/Http/Requests/Api/InventoryRequest.php:13–46 requires current active status, role eligibility, token ability and policy permission. Expected failures include 401 for failed authentication, 403 for denial, 404 for missing records, 422 for invalid input and 429 for throttling. See tests/Feature/ApiTest.php:23–130.

[Posting rules](BUSINESS_LOGIC.md) cover input allowlists, server pricing, locks and rollback. [Database constraints](DATABASE_DESIGN.md) cover independent enforcement. Model event guards cannot prevent direct SQL changes. CSV escaping is a targeted defense with no cross-spreadsheet guarantee.

## Existing PHPUnit coverage

[Local Sail run](RUNTIME_VERIFICATION.md) completed with 74 passing tests, 815 assertions and no skips. No coverage percentage was measured. Paths below start at tests/Feature/.

|Test source and lines|Behavior under test|
|---|---|
|AccessTest.php:16–119 onward|Session lifecycle, throttling, registration absence, account privileges, reset reuse|
|CategoryTest.php:14–44, ProductTest.php:15–100 onward|Reserved names and SKUs, stock input protection, archival rules, filtering|
|CustomerTest.php and SupplierTest.php:14–53 onward|Contact validation, search, pagination and role differences|
|PurchaseTest.php:38–236 onward|Exact totals, free samples, canonical replay, archived inputs, overflow, immutability and MySQL timeout|
|SaleTest.php:40–154 onward|Walk-in and named sales, replay, price manipulation, depletion, rollback and wrong receipt type|
|StockMovementTest.php:38–83 onward|Price omission, links, filters, pagination and bounded recent history|
|InventoryConcurrencyTest.php:20–140|Separate MySQL connections, PCNTL fork and isolated table copies for last unit, mixed receipt/sale and duplicate key races. Skips without PCNTL|
|DashboardTest.php:19–74 onward|Query count comparison after one then ten additional receipts, range errors, empty data and role redaction|
|ReportTest.php:18–65 onward|Admin boundary, filtered line totals, daily counts, export parity, pagination and formula prefixes|
|ApiTest.php:23–121 onward|Bearer requirements, expiry, ownership, role restrictions, revocation and throttle|
|PublicDemoTest.php:17–40 onward|Demo isolation and fixture replay|
|ExampleTest.php:13 and tests/Unit/ExampleTest.php|Basic smoke and example checks|

phpunit.xml:26–27 identifies a testing database. CI configuration at .github/workflows/ci.yml:41–61 is evidence of intended execution only. Browser focus, JavaScript interactions, actual downloads, mail, deployment and recovery require separate acceptance. Query counts do not measure latency or production capacity.
