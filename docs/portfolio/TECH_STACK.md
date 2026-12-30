# Technology and version evidence

Snapshot at 5f34473. Local package metadata compared with the repository locks. These are package versions, not running server observations. Sources are composer.json:10–27, composer.lock (package name), vendor/composer/installed.json, package.json:5–25, package-lock.json and each node_modules package manifest.

|Direct package|Requested|Locked|Local metadata|
|---|---|---|---|
|laravel/framework|^13.17|v13.48.0|v13.48.0|
|laravel/sanctum|^4.0|v4.5.0|v4.5.0|
|laravel/tinker|^3.0|v3.2.0|v3.2.0|
|fakerphp/faker|^1.23|v1.24.1|v1.24.1|
|laravel/boost|^2.11|v2.11.1|v2.11.1|
|laravel/pail|^1.2.5|v1.3.0|v1.3.0|
|laravel/pao|^1.0.6|v1.1.6|v1.1.6|
|laravel/pint|^1.27|v1.33.0|v1.33.0|
|laravel/sail|^1.72|v1.72.0|v1.72.0|
|mockery/mockery|^1.6|1.6.15|1.6.15|
|nunomaduro/collision|^8.6|v8.9.6|v8.9.6|
|phpunit/phpunit|^12.5.12|12.5.50|12.5.50|
|@fontsource-variable/inter|^5.3.2|5.3.2|5.3.2|
|alpinejs|^3.17.6|3.17.6|3.17.6|
|chart.js|^4.6.3|4.6.3|4.6.3|
|lucide|^1.94.0|1.94.0|1.94.0|
|@tailwindcss/vite|^4.0.0|4.3.5|4.3.5|
|concurrently|^10.0.3|10.1.0|10.1.0|
|laravel-vite-plugin|^3.1|3.2.1|3.2.1|
|tailwindcss|^4.0.0|4.3.5|4.3.5|
|vite|^8.0.0|8.4.4|8.4.4|
|@laravel/multiplex|^0.4.1|0.4.5|0.4.5|

## Execution targets

Composer permits PHP ^8.3 at the root. Sail builds the 8.6 runtime with MySQL 8.4 and a persistent volume (compose.yaml:1–55). CI specifies PHP 8.6, PCNTL, Node 24 and MySQL 8.4 (.github/workflows/ci.yml:15–61). [Local verification](RUNTIME_VERIFICATION.md) subsequently confirmed PHP 8.6.0 and MySQL 8.4.13. Hosted services remain unverified.

Laravel provides routing, Eloquent, Blade and policies. Sanctum handles API tokens. PHPUnit drives the suite. Blade and Alpine implement the reviewed screens. Vite compiles Tailwind, Inter, Lucide and Alpine with a dynamic Chart.js import (vite.config.js:1–16, resources/css/app.css:1–15, resources/js/app.js:1–14,63–80). Multiplex is optional. Package presence alone does not demonstrate operational use.
