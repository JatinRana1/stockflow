# Engineering decisions and trade-offs

See the [posting contract](../ARCHITECTURE.md#posting-contract) and [transaction workflow](../../README.md#posting-and-concurrency). The trade-offs below describe design alternatives and their expected effects.

## Current count plus priced history

A counter needs the available quantity while reviewers need an explanation for each change. app/Services/InventoryService.php:183–205 writes products.stock and a priced movement in one transaction. The movement also serves as the receipt line, so a second line table does not need synchronization. Current reads avoid replaying the entire history. An out-of-band edit could still break reconciliation. An alternative is deriving balances from an append-only ledger with periodic projections.

## Duplicate submissions and competing writers

A browser retry and a second intentional order can contain identical products. app/Services/InventoryService.php:79–122,168–180 uses an actor-scoped UUID, normalized payload hash, locked actor and ordered product locks. A matching retry can return the prior receipt even after catalog changes. Different keys for one actor also serialize. Every product requires a locking query and busy products can cause waits. A separate request reservation table could narrow actor contention at the expense of another lifecycle and failure policy.

## Exact amounts at three boundaries

Browser previews, server calculations and persisted totals must agree. resources/js/app.js:35–55 uses BigInt, app/Services/InventoryService.php:124–139,208–218 uses integer paise and the product, movement and header migrations use fixed decimals. The server can reject stale quotes and oversized totals before writing. This assumes two decimal places and sufficient integer width. Arbitrary-precision decimal arithmetic is an alternative for other currencies or precision requirements.

## Report totals at the correct level

Joining a document to multiple lines can multiply its total. app/Services/ReportService.php:50–114 sums selected line amounts per document and aggregates those grouped results for days and summaries. This supports partial product filters and one document count. Multiple query executions and live joins can show different snapshots during writes. An alternative is a versioned reporting snapshot with an explicit refresh schedule.

## Additional reviewer observations

- **Historical labels.** app/Models/InventoryTransaction.php:57–70 and resources/views/transactions/show.blade.php:18–29,38–46 preserve product labels but resolve current party and user information. This avoids duplicating contacts. Renaming a party can change an old receipt. Versioned contact references could preserve the prior presentation at a retention cost.
- **Picker size.** app/Http/Controllers/SaleController.php:28–36 and ReportController.php:39–48 load full option lists. This keeps the Alpine form local and simple. Large catalogs could increase page weight even though result lists paginate. Server-side autocomplete is a possible alternative pending measurements.
- **Operational dates.** config/app.php:69 and app/Services/InventoryService.php:45,139 separate a UTC posting instant from a user-selected business date. This permits backdating while preserving posting order. UTC day boundaries may differ from local trading days. docs/DEPLOYMENT.md:29–33 proposes reviewing local calendar handling before release.
