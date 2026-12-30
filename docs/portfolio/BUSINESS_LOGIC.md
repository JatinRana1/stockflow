# Business rules and failure paths

Controller references below resolve under app/Http/Controllers, requests under app/Http/Requests and models under app/Models.

## 1. Prepare a catalog and protect historical records

An Admin posts a category and product or edits a bound record. SaveCategoryRequest.php:11–22 reserves the name. SaveProductRequest.php:11–37 normalizes the SKU, allows only the existing SKU on update, requires an active category and rejects client stock, purchase cost and archive fields. Product.php:15–21 excludes stock from mass assignment. Stock starts at zero in the products migration.

ProductController.php:94–104 locks the category, then the existing product when updating, drops the SKU from updates and saves. A category archived since validation yields a field error. DELETE is archival. CategoryController.php:71–82 locks and checks for active children. ProductController.php:80–91 locks and rejects remaining stock. Valid changes return to the list. Contact writes use validated name, optional email and phone, then ordinary Eloquent create/update/delete (CustomerController.php and SupplierController.php:34–74). Historical documents resolve archived parties through InventoryTransaction.php:57–65.

## 2. Receive or sell stock

[Posting diagram](diagrams/posting.mmd) · All service lines below refer to app/Services/InventoryService.php.

|Stage|Purchase|Sale|
|---|---|---|
|Trigger|Admin POST /purchases|Admin or Staff POST /sales|
|Counterparty|Active supplier required|Active customer or walk-in|
|Unit amount|Submitted unit_cost, zero permitted|Locked sale_price, quoted_price must match|
|Movement|Positive quantity|Negative quantity|
|Failure specific to direction|Unsigned stock ceiling exceeded|Stale quote or insufficient units|
|Result|Purchase receipt|Sale receipt|

PurchaseController.php and SaleController.php:28–51 prepare choices and UUIDs, post validated data and redirect to typed receipt pages. StorePurchaseRequest.php and StoreSaleRequest.php:11–18 delegate authorization and rules. resources/views/transactions/create.blade.php:8–23 retains a valid previous key and line values. resources/js/app.js:14–63 previews whole paise, warns of shortages and prompts for confirmation.

1. **Validate again at the service boundary** (33–56,73–82). Require a UUID, YYYY-MM-DD from 1000-01-01 through today, optional notes up to 2000 characters, 1–100 list entries with distinct positive product IDs and quantities 1–1,000,000. Price strings allow up to ten whole digits and one or two optional decimal places. Line keys are allowlisted. Type, actor, stock and specified total fields must be absent.
2. **Identify a retry** (83–115). Cast IDs and quantities, normalize prices, sort by product ID and hash type, party, date, notes and lines. Start a transaction, lock the user and recheck permission. A matching actor and UUID returns the original header if the hash agrees. Changed content gives HTTP 409. This check precedes mutable price and party checks. A fresh key can intentionally repeat an order.
3. **Price locked records** (116–135,168–180,208–218). Lock the selected party and each active product in ascending ID order. Missing or archived records yield validation errors. Compare sale quotes under lock. Convert decimal strings to integer paise. Compare price to remaining capacity divided by quantity before multiplying. This bounds the total to DECIMAL(16,2).
4. **Post atomically** (136–155,183–205). Save the header with UTC posting time. For each line check the result against 0 and 4,294,967,295. Save stock and a movement containing original name, SKU, price and before/after balances. Failed saves throw. An exception on any line rolls back even an earlier successful deduction.
5. **Recover** (155–161). The transaction allows three attempts for eligible concurrency failures. A remaining recognized concurrency query error becomes a retry message. Other query exceptions propagate. The receipt shows an INV-prefixed padded ID and line totals (InventoryTransaction.php:27–34, StockMovement.php:74–79, resources/views/transactions/show.blade.php:32–55).

[Two sellers, one unit](diagrams/last-unit.mmd) illustrates one possible ordering. For different actors, the second locking read sees the committed balance after waiting. For a repeated submission by the same actor, the user lock serializes the key lookup. See tests/Feature/InventoryConcurrencyTest.php:20–48,75–140. This is a source-derived scenario.

## 3. Trace a balance

GET /stock-movements validates product, direction, text and ordered dates (StockMovementController.php:13–28). StockMovement.php:17–55 selects quantity fields, loads header and actor, searches snapshot text or reference and filters by header date. Latest movement ID comes first. ProductController.php:50–63 separately sums positive and negative quantities and loads five recent rows. An unauthorized receipt link is omitted (resources/views/components/movement-table.blade.php:18–27). Backdating changes the reporting day without inserting a stock change into an earlier balance sequence.

## 4. Analyze and export

GET /dashboard accepts 7, 30 or 90 days. DashboardController.php:15–78 aggregates by document date, fills missing days with zeros, limits best sellers to eight and recent lists to five. Low means stock ≤ threshold and includes zero. Admin retail estimate uses current stock × selling price. It cannot establish cost or profit.

[Reports diagram](diagrams/reports.mmd). ReportRequest.php:9–34 restricts tabs to Admin and validates their filters. app/Services/ReportService.php:23–114 joins current products and categories. Inventory excludes archived products. Historical queries join priced movements and headers. Product filtering happens before grouping, so only matching lines contribute to each document amount. Daily summaries group these documents seven dates per page. Movement totals use signed net units. Empty sums use zero.

ReportController.php:16–62 paginates 25 rows or streams the same query in batches of 500. String cells with formula-like prefixes after whitespace or control characters receive a leading apostrophe. The download sets private, no-store. A separate export request can observe intervening writes. Invalid slugs fail routing and export is throttled (routes/web.php:35–36). See tests/Feature/ReportTest.php:28–65.

## 5. Manage access

The [access review](SECURITY_AND_TESTING.md) traces session creation, reset, deactivation, token issuance and revocation. The [API contract](SYSTEM_ARCHITECTURE.md) maps each authorized read to its filters and resource output.
