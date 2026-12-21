# StockFlow MVP requirements

A small business should be able to receive goods, sell available units and trace any balance to the people and documents that changed it.

## Functional scope

| Workflow | Acceptance criteria |
| --- | --- |
| Access | Provision accounts privately. Active users can sign in, sign out and reset passwords. Disabled users lose access on their next request. No public registration. |
| Catalog | Create, search, edit and archive categories and products. Each product has one category, a unique permanent SKU, selling price and reorder point. Start at zero stock. |
| Contacts | Maintain searchable supplier and customer records. Preserve archived records for historical documents and exclude them from new postings. |
| Receiving | Select one supplier, enter products, positive whole quantities and non-negative unit costs, then confirm the computed total. Show a numbered receipt and new balances. |
| Sales | Select a customer or walk-in, enter quantities and review current prices. Reject the entire sale if any line is unavailable or its price changed since review. |
| History | Search documents by ID and filter movements by product, date and direction. Show actor, time, source, signed change and resulting balance. |
| Dashboard | Show active product count, products at or below reorder point and today's sales. Admin also sees purchase spend. Link counts to filtered lists. |
| Reports | Show current stock and separate purchase and sales summaries by day. Export the same filtered data as CSV. Sum each document once. |
| REST | Use Laravel Sanctum for authenticated, paginated product, category, movement, sale and Admin purchase reads under /api/v1. Support product detail and movement filtering by product. |

## Permissions

| Capability | Admin | Staff |
| --- | --- | --- |
| Sign in, dashboard, view catalog and quantities | Yes | Yes |
| Maintain categories, products, prices and suppliers | Yes | No |
| View, create and update customers | Yes | Yes |
| Archive customers or manage accounts and roles | Yes | No |
| Post and view purchases, see costs or supplier details | Yes | No |
| Post and view sales | Yes | Yes |
| View movement history and read API | Yes | Yes, omit costs and supplier data |
| Reports and CSV downloads | Yes | No |
| Edit posted documents or set balances directly | No | No |

## Quality and operating limits

- One warehouse, INR by default with amounts in rupees and paise and one business timezone. Store UTC timestamps. Convert local date filters to half-open UTC intervals ending at the next local midnight.
- Every posting is atomic, auditable and safe to retry. Verify concurrency on MySQL. Preserve history through catalog changes.
- Use responsive sidebar navigation, reusable Blade components, labeled fields, keyboard focus, accessible errors, loading and empty states. Confirm posting and archival.
- Default to 25 rows per page, cap at 100 and use deterministic ordering. Query counts must stay bounded as page size grows. Stream CSV in batches.
- Enforce permissions server-side, protect secrets and limit personal data to necessary contact fields. Use synthetic demo data.
- Provide repeatable Sail setup, factories, seeders and PHPUnit coverage for permissions, totals, rollback, retries and concurrent sales.

## Scope limits

Receive initial quantities through purchases. Only posted documents affect stock. Defer drafts, returns, corrections, physical counts, discounts, tax, payments, barcode scanning, and multi-tenancy. Without opening balances or reversals, use this MVP for demonstrations. Agree on correction procedures before live use.

**Future enhancement.** Stock adjustments should require Admin authorization, a reason and an auditable movement through InventoryService with the same locking, idempotency and nonnegative stock rules.

**Demo acceptance test.** Receive 10 units at 4.25 and sell 3 at 7.50. Purchase spend is 42.50, sales are 22.50 and stock is 7. Retry the sale with the same key, then attempt to sell 8. Both leave exactly two movements and 7 units.
