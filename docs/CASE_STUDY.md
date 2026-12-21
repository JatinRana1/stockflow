# StockFlow case study

## The problem

A small shop needs to answer two questions at the counter. Can it sell the requested quantity now? If the shelf count differs from the system, which receipts changed it? A single editable stock field loses the context behind each change. StockFlow pairs a fast current balance with a history of the documents that changed it.

## A shared posting path

Blade, Alpine.js and Laravel serve the workspace. A read-only Sanctum API exposes selected data to integrations. Purchase and sale controllers share InventoryService so retries, pricing checks and stock updates follow one path. ReportService applies the same filters to report pages and streamed CSV files.

The MySQL design separates document details from product changes. One inventory_transactions row stores the actor, party, date, request identity and total. Each stock_movements row captures a product snapshot, actual unit price, signed quantity and the balances on both sides of the change. A unique document and product pair prevents duplicate lines. Archiving keeps references intact. Contact names still reflect the current contact record.

## What happens at the counter

Consider a hypothetical receipt of ten units at ₹4.25 followed by a sale of three at ₹7.50. The receipt totals ₹42.50, the sale totals ₹22.50 and seven units remain. The movements must connect zero to ten and ten to seven. The dashboard estimate uses today's selling price for remaining units. It cannot establish realized profit.

The server validates distinct lines, calculates in integer paise and stores decimals. It compares each sale quote with the locked product price. A stale quote or insufficient balance on a later line rolls back the header and all earlier writes. Each posting records a UTC instant separately from the business document date.

## Retries and contention

A retry and a competing buyer require different controls. InventoryService locks the actor before looking up the user and request UUID. Matching normalized input returns the same receipt. Different input under that key produces a conflict. This also serializes independent posts from the same account.

Different actors can still target the same product. After locking the applicable party, the service locks products in ascending ID order. The next buyer reads the committed balance after waiting. Consistent ordering reduces deadlock risk. Laravel can retry the transaction up to three attempts. Exhausted contention becomes a validation message directing the operator to reuse the submission.

## Security boundaries

Active accounts use session authentication and CSRF-protected forms. Policies restrict supplier information, costs, reports and user administration. Token requests require the current password. The API checks both token abilities and current permissions, then serializes selected fields. CSV output neutralizes formula prefixes. The optional public demo restricts even the normal Staff role to browsing fictional data and blocks API use.

## Verification and lessons

PHPUnit exercises authentication, authorization, catalog archival, monetary limits, rollback, duplicate submissions, reporting and API responses. The MySQL contention suite coordinates separate PHP processes and connections for the final unit, a receipt racing a sale, and duplicate submissions. Dedicated race tables retain committed fixtures outside normal rollback tests.

The Day 6 development snapshot reconciled 50 product balances to 81 units across 16 movements. Four purchases and six sales matched their extended line totals. The fresh demo fixture has a different history and ends at 92 units. Neither result predicts production throughput.

An ending balance alone can hide an incorrect intermediate movement. Check continuity and document totals as well. Another lesson came from the portfolio dataset. Fixed calendar dates eventually leave the dashboard empty. Fresh fixtures now use relative dates, while replay preserves posted records.

## Boundaries

One warehouse, whole units, INR and a UTC calendar keep the scope small. Returns, corrections, physical counts and historical cost allocation remain outside the MVP. Direct database writes can bypass application controls. Operational readiness still requires a tested recovery procedure, private Admin provisioning and browser verification. See the [diagrams](DIAGRAMS.md) and [release runbook](DEPLOYMENT.md).
