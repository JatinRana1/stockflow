# StockFlow release runbook

This is a plan for an approved release. Keep production, public demo, local development and CI on separate databases, keys, sessions and hosts. Never run tests or demo seeders against live data.

## Build a release

Use Linux, Nginx, 64-bit PHP-FPM and CLI, Composer 2 and MySQL 8.4 InnoDB. Target PHP 8.6 as used by Sail and CI. The manifest allows PHP ^8.3 but the installed dependency set requires at least 8.4.1. Other runtimes need their own verification. Enable ctype, curl, DOM, fileinfo, filter, hash, mbstring, OpenSSL, PCRE, PDO, pdo_mysql, session, tokenizer, XML and JSON. Include OPcache for FPM. CI also uses pcntl, XMLWriter, intl, zip and BCMath.

Install Composer 2 from a trusted package source. On a private build host with Node 24 and the locked manifests, run the following in a fresh release directory.

```sh
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
composer check-platform-reqs --no-dev
npm ci
npm run build
```

Ship the application including vendor and public/build. Exclude node_modules, public/hot, local environment files, test logs, cached configuration and development tools. Supply production configuration before running Artisan in the target release. Keep source read-only to FPM, grant it write access only to storage and bootstrap/cache, and restrict secrets to the service and deployment identities. Keep persistent files and logs outside versioned releases.

## Configuration and data

- Use APP_ENV=production, APP_DEBUG=false, STOCKFLOW_PUBLIC_DEMO=false and APP_URL set to the canonical HTTPS origin. Never expose secrets via VITE_ variables. Generate APP_KEY once with `php artisan key:generate --show` in a private terminal without logging. Store it in a secret manager, back it up separately and reuse it for every release and replica.
- Create a private utf8mb4 schema with strict SQL mode and UTC server/session time. Set DB_CONNECTION=mysql, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD. Remove conflicting DB_URL. Require verified TLS for remote connections. Give schema privileges only to the migration identity. Limit runtime access to required tables and operations. Use insert and select only for inventory_transactions and stock_movements. Never edit balances with SQL.
- Use SESSION_DRIVER=database, SESSION_ENCRYPT=true, SESSION_SECURE_COOKIE=true, SESSION_HTTP_ONLY=true, SESSION_SAME_SITE=lax and a short SESSION_LIFETIME in minutes. Leave SESSION_DOMAIN unset for a host-only cookie. Give each environment its own SESSION_COOKIE. Use CACHE_STORE=database for shared throttles.
- Use MAIL_MAILER=smtp with authenticated TLS, verified sender, host, port and protected credentials. Verify password recovery privately. Avoid the log mailer outside local development. Use LOG_CHANNEL=daily, LOG_LEVEL=warning and restricted retention. Redact request bodies, authorization headers, tokens and reset URLs from proxy and application telemetry.
- QUEUE_CONNECTION=sync suffices for current workflows. No scheduled jobs or persistent workers are required. If queued work is introduced, supervise `php artisan queue:work`, restart workers after releases and monitor failures. Add a once-per-minute schedule:run job only when scheduled tasks exist.
- Provision the first Admin privately through a reviewed one-time operator process using the User model's hashed password cast and explicit role and activation fields. There is no public registration or production bootstrap command. Confirm recovery before admitting users.

### Indian business dates

Keep app.timezone and stored instants in UTC. The receipt currently labels UTC explicitly. For India, render an instant with `$document->posted_at->copy()->setTimezone('Asia/Kolkata')->format('d M Y H:i T')`. An instant at 18:30 UTC starts the next Indian day. Never shift document_date, which is a literal calendar date. Filter it with inclusive dates. For timestamp queries build local midnight and the next local midnight, convert each to UTC and use start inclusive, end exclusive.

Daily dashboard ranges, form defaults and future-date validation currently use UTC. Before adopting Indian day boundaries, change all three together to use `now('Asia/Kolkata')->toDateString()` as the business day and test both sides of 18:30 UTC. Changing display alone leaves the reporting cutoff unchanged.

## HTTPS and routing

Install a valid certificate with monitored renewal. Adapt the example hostname, socket, certificate paths and release symlink. Reject unknown hosts in a separate default server. Validate with nginx -t before reload. Use an access log format that omits sensitive paths or disable access logging on reset routes.

```nginx
server {
    listen 80;
    server_name inventory.example.test;
    return 301 https://inventory.example.test$request_uri;
}
server {
    listen 443 ssl;
    server_name inventory.example.test;
    ssl_certificate /etc/nginx/tls/fullchain.pem;
    ssl_certificate_key /etc/nginx/tls/privkey.pem;
    root /srv/stockflow/current/public;
    index index.php;
    add_header X-Content-Type-Options nosniff always;
    add_header Referrer-Policy no-referrer always;
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root/index.php;
        fastcgi_param HTTPS on;
        fastcgi_param HTTP_AUTHORIZATION $http_authorization;
        fastcgi_pass unix:/run/php/php8.6-fpm.sock;
    }
    location ~ \.php { return 404; }
    location ~ /\. { deny all; }
}
```

For direct TLS leave proxy trust unset. Behind a load balancer block direct origin traffic, strip client forwarding headers and configure trustProxies in bootstrap/app.php for the actual proxy addresses and forwarded headers only. Verify HTTPS links, client IP throttling and host validation. Bypass shared caching for authenticated pages and API responses.

## Isolated portfolio demo

1. Prepare a fresh, private Sail environment with synthetic data only. Follow README local installation and both demo seed commands. Keep generated passwords out of logs and screenshots. InventoryService posts three receipts then three sales over six calendar days. Expect 108 received, 16 sold and 92 remaining in a fresh dataset. Replays skip posted keys. Rebuild a separate fresh fixture privately when the chart window ages out. Never reset an exposed database automatically.
2. Disable the seeded Admin after posting using a private operator session or provisioning process. Keep the actor row for history. Transfer only the fictional business rows and necessary account records. Exclude sessions, tokens, reset records, mail, cache and logs. Use a separate production build and key. Block outgoing mail.
3. Set STOCKFLOW_PUBLIC_DEMO=true with production settings **before exposure** and rebuild configuration caches. Only the active seeded Staff identity can sign in. Share only that demo credential through the demo channel. Rotate privately and rate-limit at the edge. The web allowlist permits sign-in, sign-out, dashboard and read-only catalog, customer, sale and history pages. It denies password recovery, mutations, users, reports, purchases and token management. API access is blocked even with an existing token. Admin-only dashboard charts remain private.
4. Require the read-only banner, reject Admin login, check direct requests to forbidden routes and verify charts. Keep the demo offline if any check fails. Use private fictional staging for screenshots of Admin features.

## Release, recovery and rollback

1. Define acceptable data loss and recovery time with the owner. Take encrypted consistent InnoDB backups daily and before migrations. Preserve binary logs for point-in-time recovery, persistent files and the matching key. Keep copies off-host with restricted access and tested retention. Regularly restore to a separate database and record recovery time.
2. Verify the target schema and backup, review pending changes with `php artisan migrate:status` and `php artisan migrate --pretend`. Pause writers for incompatible changes. Apply approved forward migrations once with `php artisan migrate --force`. Switch back to runtime credentials before `php artisan optimize`. Check `php artisan route:list`, switch the current symlink atomically and reload FPM.
3. Check /up, login, assets, secure cookies, reset delivery, Admin and Staff permissions, read-only API access, CSV and logs. Use staging for trial postings. Follow [reconciliation](DATABASE.md#reconciliation) on one consistent snapshot and investigate any discrepancy before opening writes. Monitor errors, lock waits, disk and backup freshness.
4. On failure stop writes. If schema-compatible, switch to the previous release and its assets, restore matching cached configuration and reload FPM. Otherwise preserve the failed database, restore the last verified snapshot to an isolated instance and replay binary logs to the agreed point. Reconcile intervening business transactions with the owner before cutover. Repeat smoke checks, then resume traffic. Never blindly reverse migrations or discard posted history.

## Manual browser acceptance

- At 375px, tablet and desktop widths check sidebar open, Escape, focus return, active links, breadcrumbs, profile and logout. Tab through every form with visible focus. Check contrast, zoom to 200% and verify validation announcements.
- Compare Admin, Staff and public demo menus and direct links. Check empty and populated dashboards, all three ranges, chart resizing and accessible descriptions.
- In private staging exercise catalog search, pagination, archive cancellation, stale prices, insufficient stock, double submit, loading and failure recovery. Follow a receipt through product history. Check horizontal table scrolling without page overflow.
- Compare filtered report totals with an actual downloaded CSV. Verify token creation, one-time display and revocation privately. Check password recovery, disabled users and back navigation after logout.
