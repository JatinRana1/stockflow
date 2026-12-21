# Five-day implementation roadmap

## Planning and approval

- [x] Inspect project guidance, dependencies, authentication and current MySQL schema.
- [x] Draft [requirements and permissions](REQUIREMENTS.md), [schema](DATABASE.md) and [architecture](ARCHITECTURE.md).
- [x] Approve Blade, Tailwind, Alpine.js, Sail, PHPUnit, INR, one warehouse, whole units, roles and shared inventory posting.
- [ ] Confirm the production business timezone. Local reporting uses the configured UTC calendar.

Complete each module with factories, representative seed data, authorization and focused PHPUnit feature tests. Use Sail and an isolated testing database. Keep each day's exit check green before moving on.

## Day 1 — Access complete

- [x] Verify PHP 8.6.0, MySQL 8.4.13, the npm lockfile and production build.
- [x] Apply access fields and constraints. Seed local demo accounts. Prepare isolated MySQL testing schema with forward migrations.
- [x] Implement session login, throttling, logout, active checks, CSRF protection and password reset. Keep registration disabled.
- [x] Restrict account creation and activation to Admin. Prevent self-deactivation and concurrent lockout.
- [x] Complete [design system](DESIGN.md), responsive navigation and dashboard empty states.
- [x] Verify 12 application routes, 13 PHPUnit tests with 81 assertions, explicit-file Pint formatting, Vite build and log review.

For a fresh Sail test database, run `vendor/bin/sail exec -T -e DB_DATABASE=testing -e APP_ENV=testing laravel.test php artisan migrate --no-interaction` before `vendor/bin/sail bin phpunit`. Access tests roll back their own transactions.

## Day 2 — Catalog and contacts complete

- [x] Build categories, then products, then suppliers and customers. Add search, pagination and archive confirmations.
- [x] Test duplicate normalized SKUs, zero opening balances, price validation, protected fields and archive restrictions.
- [x] Demonstrate a Staff user finding a product and registering a customer without gaining price-editing or supplier access.
- [x] Verify local seed data with 8 categories, 50 distinct product SKUs, zero stock, 10 suppliers and 20 customers.
- [x] Verify 40 application routes, 31 passing PHPUnit tests (283 assertions), Pint, Vite production build and application logs.

## Day 3 — Receiving complete

- [x] Add document and movement tables. Build the inventory service, purchase form, confirmation and receipt.
- [x] Test totals in paise, invalid parties, duplicate lines, overflow, rollback and idempotent retries.
- [x] Receive a multi-product purchase and reconcile every balance to its movements.
- [x] Verify Admin-only purchase access, immutable receipt routes, supplier and date filters, reference search, pagination and cost confidentiality.
- [x] Verify MySQL contention timeout and idempotent retry using separate connections. A simultaneous successful-commit race remains a Day 4 test.
- [x] Run the local purchase seeder twice. Reconcile 3 receipts, 6 movements and 108 units with no mismatches.
- [x] Pass 45 PHPUnit tests with 414 assertions, run Pint, build production assets and inspect logs.

## Day 4 — Sales and history complete

- [x] Add customer and walk-in sales, price rechecks, stock checks and searchable history. Verify cost redaction.
- [x] Test stale quotes, exact depletion, overselling, changed payloads under the same key and multi-line rollback.
- [x] Race two buyers for the final unit on MySQL. Verify one sale, one deduction and zero remaining. Race identical submissions and verify one receipt.
- [x] Verify simultaneous purchase and sale, with the sale using the balance after receipt.
- [x] Add product stock status, aggregate quantities, recent movements and a filtered history link.
- [x] Verify local demo totals across 50 products, 109 received units, 16 sold units and 93 remaining. No reconciliation errors.
- [x] Run the full MySQL suite (58 tests, 589 assertions), Pint, production build and log review.

## Day 5 — Analytics, reports, API and QA complete

- [x] Build role-aware metrics, 7/30/90-day charts, accessible data tables and zero-filled dates. Document estimated retail value.
- [x] Verify five Admin reports, filtered totals, daily summaries, paginated results and streamed CSV defenses.
- [x] Install Sanctum, add the six read-only endpoints and token management, and test authentication, permissions, revocation, expiry, validation and rate limits.
- [x] Verify current inventory against the ledger and movement sequence. All 50 product balances and 10 document totals matched at verification.
- [x] Verify the dashboard query count remains bounded as the number of receipts increases.
- [x] Run Pint, the production build and 72 PHPUnit tests with 784 assertions and no skips, including all three MySQL races.
- [x] Review indexes, logs, dependency audits, API documentation, Postman collection, CI workflow and README.

## Release checks outside local verification

- [ ] Confirm the first hosted GitHub Actions run.
- [ ] Check chart rendering, responsive layout, loading and error states, keyboard navigation and actual downloads in a browser. Capture real screenshots.
- [ ] Configure production secrets, HTTPS, mail, database privileges, backups, monitoring and a private Admin before any deployment.

## Day 6 — Release preparation

- [x] Review the combined Day 5 code and CI configuration, remove the unused welcome view and improve form feedback and keyboard focus.
- [x] Restrict the optional public demo and verify replay of dated sample postings on isolated MySQL.
- [x] Prepare the [runbook and browser checks](DEPLOYMENT.md), [diagrams](DIAGRAMS.md) and [case study](CASE_STUDY.md).
- [ ] Integrate Day 5 commit 884cd86 into the release history before publishing. The initial release branch was based on Day 4.
- [ ] Complete the hosted CI, browser and production checks above. Rehearse backup recovery and rollback on private staging.
