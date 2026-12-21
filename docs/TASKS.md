# Five-day implementation roadmap

## Planning and approval

- [x] Inspect project guidance, dependencies, authentication and current MySQL schema.
- [x] Draft [requirements and permissions](REQUIREMENTS.md), [schema](DATABASE.md) and [architecture](ARCHITECTURE.md).
- [x] Approve Blade, Tailwind, Alpine.js, Sail, PHPUnit, INR, one warehouse, whole units, roles and shared inventory posting.
- [ ] Confirm business timezone before daily reporting.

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

## Day 5 — Reporting and demo

- [ ] Build Chart.js dashboard analytics and totals, dated reports and streamed CSV. Test midnight boundaries, multi-line totals, formula protection and Admin access.
- [ ] Install Laravel Sanctum and protect read-only v1 API Resources. Test pagination, filters, guest and Staff responses.
- [ ] Seed a repeatable demo through the posting service. Run the requirements demo, reconcile balances and check mobile layout, keyboard navigation and loading, error and empty states.
- [ ] Run Sail Pint on changed PHP, the full PHPUnit suite and the asset build. Review query counts and remove any exposed secrets or real customer data.

If time runs short, defer charting and visual refinements. Keep authorization, rollback, concurrency and reconciliation checks as release gates.
