# Request lifecycle and deployment

[System graph](diagrams/system.mmd) · [Schema](diagrams/schema.mmd)

StockFlow is one Laravel application. Browser and API requests share models, policies and MySQL. Posting is synchronous. The presence of queue tables does not establish background processing for sales.

1. public/index.php loads the autoloader and bootstrap/app.php:10–21 registers web, API, console and /up. RestrictPublicDemo is appended to web and prepended to API. Its allowlist can stop a request before the controller.
2. routes/web.php:21–50 sends guest GETs directly to Blade. Session and password controllers handle submissions. Protected routes require authentication, an active account and session authentication. Resource binding resolves models. Four master records permit archived detail only.
3. Controllers authorize through gates, policies, Form Requests and route middleware. For example SaleController.php:18–51 loads an active catalog, generates a UUID, sends validated input to InventoryService and redirects to a policy-checked receipt. ProductController.php:80–104 handles its own locking. DashboardController.php:15–78 builds read models directly. These files live in app/Http/Controllers.
4. app/Services/InventoryService.php:73–205 uses Eloquent and DB transactions. ReportService.php:23–124 builds SQL queries for ReportController.php:16–61. The latter returns a Blade page or a streamed download.
5. resources/views/components/app.blade.php:3–82 supplies responsive navigation and role-aware links. Components share fields, flash messages and movement tables. resources/js/app.js:14–63 manages receipt rows, BigInt previews and confirmation. Lines 65 onward load charts dynamically. resources/views/dashboard.blade.php:1–81 also renders tabular data. No client-side router is needed.

## API path

routes/api.php:6–13 and app/Http/Controllers/Api/V1/InventoryController.php:20–60 define GET endpoints under /api/v1. Each uses app/Http/Requests/Api/InventoryRequest.php:13–46. Lists default to 25 rows, per_page 1–100, page 1–1000000. Search accepts up to 160 characters. Product detail uses a numeric binding value and a view check.

|Suffix|Method|Ability|Additional list filters|
|---|---|---|---|
|products|products|catalog:read|category, stock status|
|products/{product}|product|catalog:read|Single product|
|categories|categories|catalog:read|Name search|
|stock-movements|movements|movements:read|Product, direction, date range|
|sales|sales|sales:read|Customer, date range|
|purchases|purchases|purchases:read|Supplier, date range, Admin only|

app/Http/Resources/Api/V1/*Resource.php defines response fields. MovementResource.php:15–28 excludes unit price. TransactionResource.php:15–26 returns header data and conditions supplier ID on Admin access. bootstrap/app.php:22–35 forces API JSON and replaces exception error bodies from status 400 upward except validation status 422. See [token flow](diagrams/token-access.mmd).

## Operating model

compose.yaml:1–55 defines Sail and MySQL with a volume. Vite builds the two entries in vite.config.js:5–13. CI installs dependencies, prepares MySQL, builds assets, runs PHPUnit with skipped tests treated as failures and checks Pint (.github/workflows/ci.yml:41–61). docs/DEPLOYMENT.md:3–18,35–83 proposes a private build, Linux, HTTPS/Nginx, PHP-FPM, MySQL and separate demo and recovery procedures. No hosting state is inferred.

Workflow diagrams cover [posting](diagrams/posting.mmd), [competing sales](diagrams/last-unit.mmd) and [report generation](diagrams/reports.mmd). They show selected paths. See the business rules for retry and error details.
