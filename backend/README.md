# Meiyile Backend Foundation

This directory is the backend foundation for the next Meiyile management
platform. It keeps the legacy server-side stack intentionally small:

- PHP 5.4+ compatibility (run on PHP 7.4; ThinkPHP 5.0 is not PHP 8 compatible)
- ThinkPHP 5.0
- Composer-managed framework installation
- MySQL-compatible persistence configuration
- Session cookies and CSRF token plumbing
- An environment-backed local login seam (`demo` / `demo` by default)
- A single `{code, msg, data}` JSON response envelope

No product, inventory, sales, or accounting business modules are included yet.
Those modules can inherit `application/index/controller/ApiController.php`
without changing the public entry points.

## Install

From this directory:

```bash
composer install
copy .env.example .env
```

On macOS/Linux, use `cp .env.example .env` instead of `copy`.
The project uses the ThinkPHP installer, so the framework is placed in
`thinkphp/` and is intentionally ignored by Git.

## Run Locally

The public document root is `public/`:

```bash
php -S 127.0.0.1:8888 -t public public/router.php
```

Useful probes:

```bash
curl http://127.0.0.1:8888/api/health
curl http://127.0.0.1:8888/api/health/ready
```

The liveness response is an HTTP 200 JSON envelope. Readiness does not access
MySQL unless `HEALTH_CHECK_DB=1` is set in `.env` or the process environment.
This makes it possible to boot the API before the first schema migration.

## Configuration

Copy `.env.example` to `.env` and set the database values for the environment.
ThinkPHP 5 loads `.env` values as `PHP_*` variables; `application/common.php`
accepts both the prefixed form and the normal Docker/process environment form.
For Docker, use `DB_HOST=db`. For a host-installed PHP server, the default
`DB_HOST=127.0.0.1` is usually more convenient.

The Apache document root should be `backend/public`, with rewrite support
enabled. The same `public/` directory works with the PHP built-in server.

## API Contract

Every application response uses:

```json
{
  "code": 10001,
  "msg": "ok",
  "data": {}
}
```

`10001` is success, `4000` is a generic application error, and `5001` is the
legacy unauthenticated/authorization error. Application-level errors retain
HTTP 200 for compatibility with the first version. Infrastructure probes may
use a transport-level status such as HTTP 503 while keeping the same envelope.

Initial routes:

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/api/health` | Liveness probe |
| GET | `/api/health/ready` | Readiness probe |
| POST | `/api/login` | Local foundation login (when `ALLOW_DEMO_LOGIN=1`) |
| GET | `/api/csrf-token` | Issue a session CSRF token |
| GET | `/api/me` | Read the current session user |
| POST | `/api/logout` | Clear the session (CSRF required) |
| GET | `/api/products` | Product list (paged, keyword/status/category filters) |
| POST | `/api/products` | Create a product |
| PUT | `/api/products/:id` | Update a product |
| DELETE | `/api/products/:id` | Delete a product |
| GET | `/api/product-categories` | Product category tree (flat rows) |
| POST | `/api/product-categories` | Create a category |
| PUT | `/api/product-categories/:id` | Rename/move a category |
| DELETE | `/api/product-categories/:id` | Delete an empty category |

Every `/api/...` route also exists without the `/api` prefix because the Vue
dev proxy strips it before forwarding.

## Database

Schema and seed files live in `docs/sql/` and are applied in order:

```bash
mysql --default-character-set=utf8mb4 ... < docs/sql/001_create_product.sql
mysql --default-character-set=utf8mb4 ... < docs/sql/002_create_product_category.sql
```

Always pass `--default-character-set=utf8mb4`; importing through a latin1
client double-encodes Chinese text. `docs/sql/gen_product_seed.py` documents
how the 93-product seed file was generated from the legacy ERP export.

## Directory Map

```text
application/
  common.php                         Environment and global API helpers
  common/ApiResponse.php              JSON envelope implementation
  config.php                         ThinkPHP application configuration
  database.php                        Environment-driven MySQL configuration
  route.php                           Foundation routes
  index/controller/
    ApiController.php                 Shared request/session primitives
    Health.php                         Liveness and readiness
    Session.php                        CSRF, current user, and logout
    Product.php                        Product CRUD
    ProductCategory.php                Category tree CRUD
  index/model/
    Product.php                        Product model
public/
  index.php                           Web entry point
  router.php                          PHP built-in server router
  .htaccess                           Apache rewrite rules
```
