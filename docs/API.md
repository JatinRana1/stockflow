# StockFlow read-only API

The base path is `/api/v1`. Send `Accept: application/json` and `Authorization: Bearer <personal-access-token>` over HTTPS. Web session cookies alone do not grant API access.

## Personal access tokens

Sign in and open **API tokens**. Name the integration, check only the required abilities and confirm the current password. Copy the token from the one-time response to a secret manager. Tokens expire after 30 days. To revoke one immediately, open the same page and confirm **Revoke**. Tokens belong to the issuing account and cannot grant privileges beyond its active role.

Import [the Postman collection](StockFlow.postman_collection.json) and set `baseUrl` to the application origin, without a trailing slash. Store `token` in a private environment variable. Keep it out of shared collections, logs, URLs and Git.

## Endpoints

All paths below are GET requests under the base path. Collections accept `page` (1–1,000,000), `per_page` (1–100, default 25) and `search` (up to 160 characters). Dates use inclusive document dates in YYYY-MM-DD format. IDs are positive integers.

| Path | Required ability | Search and additional filters |
| --- | --- | --- |
| /products | catalog:read | Active products by name or SKU. category_id and stock_status (available, low, out) |
| /products/{product} | catalog:read | Active product ID. Includes category and current selling price |
| /categories | catalog:read | Active categories by name |
| /stock-movements | movements:read | Product snapshot name, SKU or reference. product_id, type (purchase or sale), from, to |
| /sales | sales:read | Exact reference or numeric document ID. customer_id, from, to |
| /purchases | purchases:read | Admin only. Exact reference or numeric document ID. supplier_id, from, to |

Low stock includes zero. Available means positive stock. Movement quantities are signed. The movement resource excludes prices, supplier data and notes. Money is returned as INR decimal strings. A walk-in sale has a null customer_id.

## Fictional examples

```sh
curl -H "Accept: application/json" -H "Authorization: Bearer $STOCKFLOW_TOKEN" \
  "$STOCKFLOW_URL/api/v1/products/42"
curl -H "Accept: application/json" -H "Authorization: Bearer $STOCKFLOW_TOKEN" \
  "$STOCKFLOW_URL/api/v1/stock-movements?type=sale&product_id=42&per_page=10"
```

A product detail response has this shape.

```json
{"data":{"id":42,"sku":"PEN-42","name":"Blue pen","description":null,"category":{"id":3,"name":"Writing"},"sale_price":"7.50","stock":7,"reorder_point":2}}
```

Collection responses include data, links and meta. Follow links.next until it is null. This example omits extra pagination fields.

```json
{"data":[{"id":15,"reference":"INV-00000008","type":"sale","date":"2026-12-19","product_id":42,"sku":"PEN-42","product_name":"Blue pen","quantity_delta":-3,"before":10,"after":7}],"links":{"next":null,"prev":null},"meta":{"current_page":1,"last_page":1,"per_page":10,"total":1}}
```

## Failures and limits

- 401 indicates a missing, expired, invalid or revoked token.
- 403 indicates an inactive account, missing ability or forbidden role. Example body is `{"message":"Forbidden"}`.
- 404 indicates an unknown resource or archived product. 405 indicates an unsupported method.
- 422 includes field errors, for example `{"message":"The per page field must be between 1 and 100.","errors":{"per_page":["The per page field must be between 1 and 100."]}}`.
- 429 indicates the 60 requests per minute authenticated user limit, shared across tokens. Respect Retry-After and the X-RateLimit headers.

There are no stock-changing API routes. Use the authorized web forms for posting.
