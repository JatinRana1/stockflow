# Database design

Migration contract for MySQL, with no live schema inspection. **15 tables** across 11 migrations. The [ER source](diagrams/schema.mmd) draws only enforced foreign keys. A zero minimum on child collections reflects what the schema permits, even where posting requires lines.

## Table responsibilities

|Table|Responsibility|
|---|---|
|users|Account identity, credentials, active state and role|
|password_reset_tokens|Recovery record keyed by email|
|sessions|Session payload, activity and optional account reference|
|cache|Expiring values for the database cache driver|
|cache_locks|Cache lock ownership and expiry|
|jobs|Queued payloads, attempts and availability|
|job_batches|Batch progress and failed job identifiers|
|failed_jobs|Failure metadata, payload and exception|
|personal_access_tokens|Sanctum owner, token digest, abilities, usage and expiry|
|categories|Unique product grouping|
|products|Permanent SKU, category, current balance, selling price and reorder point|
|suppliers|Receiving contact retained after archival|
|customers|Optional buyer retained after archival|
|inventory_transactions|Purchase or sale header, actor, retry identity, business date and posting instant|
|stock_movements|One priced line per document and product with a signed balance transition|

Infrastructure tables indicate storage options. Runtime driver selection was not inspected. Laravel's own migration bookkeeping is outside the 15 explicit create declarations.

## Reading the dictionary

Each block summarizes the schema declarations in migration order with original line numbers. Paths start at database/migrations/. id() means auto-increment unsigned BIGINT primary key. foreignId is unsigned BIGINT. Only constrained() adds a foreign key. All six domain foreign keys restrict physical parent deletion and key updates. No cascading archive. Strings default to VARCHAR(255), UUID uses CHAR(36) on MySQL. Fields are required unless nullable or shorthand permits null. timestamps adds nullable created_at and updated_at, rememberToken a nullable VARCHAR(100), softDeletes a nullable timestamp. morphs adds a type, identifier and combined index without a parent FK. Explicit indexes and unique keys appear below. MySQL may add supporting FK indexes.

### Accounts and roles, recovery tokens and session storage

`0001_01_01_000000_create_users_table.php`

```text
14  Schema::create('users')
15  id();
16  string('name');
17  string('email')->unique();
18  timestamp('email_verified_at')->nullable();
19  string('password');
20  rememberToken();
21  timestamps();
24  Schema::create('password_reset_tokens')
25  string('email')->primary();
26  string('token');
27  timestamp('created_at')->nullable();
30  Schema::create('sessions')
31  string('id')->primary();
32  foreignId('user_id')->nullable()->index();
33  string('ip_address', 45)->nullable();
34  text('user_agent')->nullable();
35  longText('payload');
36  integer('last_activity')->index();
```

### Cached values and lock ownership

`0001_01_01_000001_create_cache_table.php`

```text
14  Schema::create('cache')
15  string('key')->primary();
16  mediumText('value');
17  bigInteger('expiration')->index();
20  Schema::create('cache_locks')
21  string('key')->primary();
22  string('owner');
23  bigInteger('expiration')->index();
```

### Queued work, batch progress and failure diagnostics

`0001_01_01_000002_create_jobs_table.php`

```text
14  Schema::create('jobs')
15  id();
16  string('queue')->index();
17  longText('payload');
18  unsignedSmallInteger('attempts');
19  unsignedInteger('reserved_at')->nullable();
20  unsignedInteger('available_at');
21  unsignedInteger('created_at');
24  Schema::create('job_batches')
25  string('id')->primary();
26  string('name');
27  integer('total_jobs');
28  integer('pending_jobs');
29  integer('failed_jobs');
30  longText('failed_job_ids');
31  mediumText('options')->nullable();
32  integer('cancelled_at')->nullable();
33  integer('created_at');
34  integer('finished_at')->nullable();
37  Schema::create('failed_jobs')
38  id();
39  string('uuid')->unique();
40  string('connection');
41  string('queue');
42  longText('payload');
43  longText('exception');
44  timestamp('failed_at')->useCurrent();
46  index(['connection', 'queue', 'failed_at']);
```

### Account access checks

`2026_12_18_193135_add_access_to_users_table.php`

```text
15  Schema::table('users')
16  string('role', 16)->default('staff');
17  boolean('is_active')->default(false);
19  DB::statement("ALTER TABLE users ADD CONSTRAINT users_access_check CHECK (role IN ('admin','staff') AND is_active IN (0,1))");
```

### Product grouping

`2026_12_19_121038_create_categories_table.php`

```text
14  Schema::create('categories')
15  id();
17  string('name', 120)->unique();
19  softDeletes('archived_at');
20  timestamps();
```

### Current stock, selling price and threshold

`2026_12_19_122100_create_products_table.php`

```text
15  Schema::create('products')
16  id();
18  string('name', 160)->index();
19  foreignId('category_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
20  string('sku', 64)->unique();
21  text('description')->nullable();
22  decimal('sale_price', 12, 2);
23  unsignedInteger('stock')->default(0);
24  unsignedInteger('reorder_point')->default(0);
25  index(['category_id', 'archived_at']);
26  softDeletes('archived_at');
27  timestamps();
29  DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_positive CHECK (sale_price > 0)');
```

### Receiving counterparties

`2026_12_19_125843_create_suppliers_table.php`

```text
14  Schema::create('suppliers')
15  id();
17  string('name', 160)->index();
18  string('email')->nullable();
19  string('phone', 32)->nullable();
20  softDeletes('archived_at');
21  timestamps();
```

### Optional named buyers

`2026_12_19_125905_create_customers_table.php`

```text
14  Schema::create('customers')
15  id();
17  string('name', 160)->index();
18  string('email')->nullable();
19  string('phone', 32)->nullable();
20  softDeletes('archived_at');
21  timestamps();
```

### One header per posting and actor-scoped retry identity

`2026_12_20_093903_create_inventory_transactions_table.php`

```text
15  Schema::create('inventory_transactions')
16  id();
17  string('type', 16);
18  foreignId('user_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
19  foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete()->restrictOnUpdate();
20  foreignId('customer_id')->nullable()->constrained()->restrictOnDelete()->restrictOnUpdate();
21  uuid('request_key');
22  char('request_hash', 64);
23  decimal('total', 16, 2);
24  date('document_date');
25  text('notes')->nullable();
26  dateTime('posted_at', 6);
27  unique(['user_id', 'request_key']);
28  index(['type', 'posted_at', 'id']);
29  index(['type', 'document_date', 'id']);
31  DB::statement("ALTER TABLE inventory_transactions ADD CONSTRAINT inventory_transactions_valid CHECK (
32  (type = 'purchase' AND supplier_id IS NOT NULL AND customer_id IS NULL AND total >= 0)
33  OR (type = 'sale' AND supplier_id IS NULL AND total > 0)
34  )");
```

### Priced document lines and signed balance history

`2026_12_20_093904_create_stock_movements_table.php`

```text
15  Schema::create('stock_movements')
16  id();
17  foreignId('inventory_transaction_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
18  foreignId('product_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
19  string('product_name', 160);
20  string('sku', 64);
21  integer('quantity_delta');
22  decimal('unit_price', 12, 2);
23  unsignedInteger('balance_before');
24  unsignedInteger('balance_after');
25  unique(['inventory_transaction_id', 'product_id'], 'movement_document_product_unique');
26  index(['product_id', 'id']);
28  DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_valid CHECK (
29  unit_price >= 0 AND quantity_delta <> 0 AND
30  CAST(balance_after AS SIGNED) - CAST(balance_before AS SIGNED) = quantity_delta
31  )');
```

### Sanctum bearer token metadata

`2026_12_21_084644_create_personal_access_tokens_table.php`

```text
14  Schema::create('personal_access_tokens')
15  id();
16  morphs('tokenable');
17  text('name');
18  string('token', 64)->unique();
19  text('abilities')->nullable();
20  timestamp('last_used_at')->nullable();
21  timestamp('expires_at')->nullable()->index();
22  timestamps();
```


## Eloquent map and integrity boundaries

All paths below start at app/Models/.

- Category.php:20–23 has many products. Product.php:41–53 belongs to a category including archived ones and has many movements. Its decimal price cast preserves two places.
- InventoryTransaction.php:14–29,57–75 belongs to the posting user and optionally to an archived-inclusive supplier or customer. It has many movements. References derive from the ID. A purchase requires only a supplier and may total zero. A sale permits walk-in, excludes a supplier and requires a positive total.
- StockMovement.php:58–79 belongs to a transaction and an archived-inclusive product. Its quantity is signed. The balance difference must equal the nonzero change. Each document can contain a product once. Historical SKU and name are copied. Category, actor and party names remain live lookups.
- User.php:18–28 uses Sanctum’s token trait. The session user index and polymorphic owner are logical associations. Neither is an enforced FK. User, Supplier and Customer omit inverse document collections. No conflicting domain FK target was found.
- Header and movement models veto ordinary update/delete events. Their migrations omit standard timestamps. Only the header stores posting time. Master data uses archived_at, retaining unique names for categories and unique SKUs for products. No restore route appears in routes/web.php:38–43.
- The database does not equate a header total to its lines, require a first line, enforce direction by parent type, or tie the latest balance to product stock. InventoryService.php:106–155,183–205 in app/Services maintains these together. Bulk SQL can bypass model events. Reconcile by product in movement ID order, checking consecutive balances and final stock. Compare each header with the sum of absolute quantities times unit prices. No reconciliation was run.
