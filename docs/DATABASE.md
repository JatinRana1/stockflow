# StockFlow database design

Approved MySQL 8.4 InnoDB design. Day 1 extended users with role and is_active, including a database check. All other framework tables remain unchanged. Day 2 adds the four master data tables. Day 3 adds shared transaction headers and priced stock movements. Monetary columns store INR with two decimal places. Quantities are whole units.

## Notation

Every business table has an auto-increment BIGINT UNSIGNED primary key named id. All foreign keys use BIGINT UNSIGNED and reference the specified table's id. Restrict deletes and key updates. Index foreign keys unless an index already starts with that column. Columns are required unless marked ?. Use utf8mb4, case-insensitive names and UTC times.

## Accounts and master data

| Table | Fields | Constraints and secondary indexes |
| --- | --- | --- |
| users (existing) | name VARCHAR(255), email VARCHAR(255), email_verified_at TIMESTAMP?, password VARCHAR(255), remember_token VARCHAR(100)?, created_at TIMESTAMP?, updated_at TIMESTAMP? | UNIQUE(email) |
| users (Day 1) | role VARCHAR(16) DEFAULT 'staff', is_active BOOLEAN DEFAULT FALSE | CHECK role IN ('admin','staff'), CHECK is_active IN (0,1). Review and activate existing accounts explicitly. |
| categories | name VARCHAR(120) | UNIQUE(name) |
| products | category_id FK categories, sku VARCHAR(64), name VARCHAR(160), description TEXT?, sale_price DECIMAL(12,2), stock INT UNSIGNED DEFAULT 0, reorder_point INT UNSIGNED DEFAULT 0 | UNIQUE(sku), INDEX(name), INDEX(category_id, archived_at), CHECK sale_price > 0 |
| suppliers | name VARCHAR(160), email VARCHAR(255)?, phone VARCHAR(32)? | INDEX(name) |
| customers | name VARCHAR(160), email VARCHAR(255)?, phone VARCHAR(32)? | INDEX(name) |

Categories, products, suppliers and customers also have created_at TIMESTAMP?, updated_at TIMESTAMP? and archived_at TIMESTAMP?. Normalize SKUs to trimmed uppercase ASCII before validation and storage. Reserve them across archives. Allow shared contact names. Block archival of categories with active products and products with stock. Serialize these checks against creation, reassignment and posting using the affected parent row locks.

## Day 5 personal tokens

Sanctum adds personal_access_tokens with a polymorphic owner index, name, unique hashed token, abilities, last use, indexed expiration and timestamps. The plaintext token is displayed once. Deactivation and password reset revoke all tokens associated with the user. Analytics and reports read existing master data and ledger tables.

## Posted documents

Each inventory_transaction belongs to a user and optionally a supplier or customer. Each has one or more stock_movements. Each movement belongs to one transaction and one product. The movement is also the priced document line, so there is only one record of each quantity change.

| inventory_transactions column | Type | Meaning |
| --- | --- | --- |
| type | VARCHAR(16) | purchase or sale |
| user_id | FK users | Authenticated actor |
| supplier_id | FK suppliers ? | Required on purchases |
| customer_id | FK customers ? | Optional on sales |
| request_key | CHAR(36) | Submission UUID |
| request_hash | CHAR(64) | SHA-256 of normalized request |
| total | DECIMAL(16,2) | Sum of extended line amounts |
| document_date | DATE | Business document date, filtered inclusively |
| notes | TEXT ? | Optional receipt notes, up to 2,000 characters |
| posted_at | DATETIME(6) | Server posting time |

- The unique primary key supplies the reference, formatted as INV- followed by at least eight digits. Every saved purchase is posted. No status column or separate purchase table is needed.
- UNIQUE(user_id, request_key) scopes retries to one actor. INDEX(type, posted_at, id) supports chronological queries. INDEX(type, document_date, id) supports purchase date filters and stable pagination.
- CHECK total >= 0 for purchases and total > 0 for sales. CHECK either type = 'purchase' with a supplier and no customer, or type = 'sale' with no supplier. The latter permits walk-ins.

| stock_movements column | Type | Meaning |
| --- | --- | --- |
| inventory_transaction_id | FK inventory_transactions | Source document |
| product_id | FK products | Stock owner |
| product_name | VARCHAR(160) | Product name at posting |
| sku | VARCHAR(64) | SKU at posting |
| quantity_delta | INT | Positive receipt or negative sale |
| unit_price | DECIMAL(12,2) | Actual purchase cost or sale price at posting |
| balance_before | INT UNSIGNED | Product balance before this line |
| balance_after | INT UNSIGNED | Product balance after this line |

- UNIQUE(inventory_transaction_id, product_id) prevents duplicate lines. INDEX(product_id, id) supports reverse product history. Use the header for date, actor and direction. Both tables are append-only without additional timestamps.
- CHECK quantity_delta <> 0 and CHECK unit_price >= 0 to support free goods. The signed difference between the two balances must equal quantity_delta. Unsigned balances require strict SQL mode. Reject overflows before writing.
- The service enforces cross-row rules including direction, nonempty documents and total = sum of absolute quantities times unit prices. Contact names reflect current master data, including archived suppliers. Product names, SKUs and prices are snapshots. Laravel rejects instance updates and deletes and provides no mutation endpoints for posted records. Direct SQL and bulk query writes bypass model events. Restrict database writer access accordingly.

## Reconciliation

Read products and movements in a consistent snapshot. For each product, sum signed deltas from zero in movement ID order. Each running sum must equal balance_after and the last must equal products.stock. Treat missing history as zero. Report mismatches for investigation and suspend affected postings until reviewed. Never silently overwrite balances.
