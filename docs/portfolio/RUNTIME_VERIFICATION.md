# StockFlow verification results

On 25 December 2026, revision `5f34473` passed **74 tests with 815 assertions** in Laravel Sail. PHPUnit 12.5.50 reported zero failures, errors or skips and exited successfully. The run used PHP 8.6.0 with PCNTL and MySQL 8.4.13. These results describe one local run. Hosted CI, production performance and coverage were not measured.

## What the tests establish

The runner used an isolated testing database with in-memory sessions and cache. See the [reproduction instructions](../../README.md#verification) and [test inventory](SECURITY_AND_TESTING.md).

| Question | Evidence |
| --- | --- |
| Can an invalid later line leave a partial receipt? | [Purchase tests](../../tests/Feature/PurchaseTest.php) and [sale tests](../../tests/Feature/SaleTest.php) check rollback of headers, movements and balances. |
| What happens when two people sell the last unit? | [MySQL contention tests](../../tests/Feature/InventoryConcurrencyTest.php) use separate processes and connections. The three cases cover the last unit, simultaneous receipt and sale, and a repeated actor and UUID. Other interleavings remain possible. |
| How are duplicate stock changes prevented? | [Posting logic](BUSINESS_LOGIC.md) compares normalized requests under an actor lock. Tests cover matching retries, changed payloads, altered prices and monetary bounds. |
| Who can see purchase information? | [API tests](../../tests/Feature/ApiTest.php) and [dashboard tests](../../tests/Feature/DashboardTest.php) exercise role and ability restrictions. [Demo tests](../../tests/Feature/PublicDemoTest.php) cover read-only access. |

## Report checks

In-process Admin requests returned HTTP 200 and CSV content for all five reports. The fictional dataset yielded 6 sales, 4 purchases, 50 inventory rows, 45 low-stock rows and 16 movements. A product-filtered purchase export showed 24 units worth ₹522.00 from a two-line receipt totaling ₹1,053.00. The [report query](../../app/Services/ReportService.php) filters lines before grouping documents.

## Visual evidence and limits

Headless Chrome captured 34 base screen states, six additional desktop views and eight narrow views. The 48 captures used masked fixture data and preselected roles. The six [Mermaid sources](diagrams/) also rendered successfully with Mermaid 12.4.1.

The captures demonstrate rendered pages at selected viewport sizes. Live sign-in, physical devices, keyboard navigation, browser downloads, spreadsheet import, email delivery and production recovery require separate checks. See the [acceptance checklist](../DEPLOYMENT.md#manual-browser-acceptance).
