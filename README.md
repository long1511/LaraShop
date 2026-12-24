# LaraShop: E-commerce REST API & Storefront (Laravel 13)

![CI](https://github.com/long1511/LaraShop/actions/workflows/ci.yml/badge.svg)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20)
![Tests](https://img.shields.io/badge/tests-108_passing-brightgreen)

An online electronics store built with **Laravel 13** and **MySQL**: a versioned **REST API** (token auth with
Sanctum, role-based authorization), a server-rendered **Blade storefront** and a **back office**.
The focus is on correct business logic under concurrency: checkout runs in a single database transaction with
row locks, so stock can never go negative and a limited coupon can never be over-redeemed.

---

## Features

**Customers**
- Register / log in (API token or web session), product catalog with search, category, price filters and sorting
- Cart with stock checks, coupon preview, free-shipping threshold
- Checkout (COD, bank transfer or **online payment**), order history, cancel while the order is still pending
- Confirmation email sent by a queued listener

**Payments** (online orders)
- `POST /api/v1/orders/{code}/payments` opens a hosted checkout. An `Idempotency-Key` header is required:
  a retried request returns the same payment instead of charging twice
- Gateway webhooks (`POST /api/v1/payments/webhooks/{provider}`) are verified with HMAC-SHA256 over
  `timestamp.body`, rejected when older than 5 minutes, and stored in a `payment_events` inbox with a unique
  `(provider, event_id)` key, so a redelivered event is applied exactly once
- The captured amount and currency must match the payment; out-of-order events cannot undo a success;
  money arriving for a cancelled order is flagged for refund
- Admin refunds (partial or full, idempotent, never more than was captured) under a row lock
- `php artisan payments:reconcile settlement.csv --date=YYYY-MM-DD` compares the provider's settlement file with
  captured payments: missing on either side and amount mismatches; a cache lock stops overlapping runs
- One adapter per provider behind a `PaymentGateway` interface (Strategy pattern); a sandbox adapter ships
  with the project

**Back office** (admin + staff)
- Dashboard: revenue, average order value, orders by status, revenue per day, best sellers, low stock
- Product, category and coupon management
- Order processing through a status workflow with a full audit trail
- Admin-only: user list and role management

## Tech stack

| Area | Choice |
| --- | --- |
| Framework | Laravel 13, PHP 8.4 |
| Database | MySQL 8 (SQLite for local dev and fast tests) |
| Auth | Laravel Sanctum (API tokens) + session auth for the web UI |
| Authorization | Roles (enum), `role:` middleware, Policies |
| API | Versioned `/api/v1`, FormRequest validation, API Resources, consistent JSON errors |
| Views | Blade + hand-written CSS (no build step) |
| Testing | PHPUnit: 108 tests (feature + unit), run on SQLite **and** MySQL in CI |
| Quality | Laravel Pint, GitHub Actions, Docker image smoke-tested in CI |

---

## Architecture

```
app/
├── Enums/            UserRole, OrderStatus (state machine), PaymentMethod, CouponType
├── Exceptions/       BusinessRuleException → 422 JSON / flash message
├── Http/
│   ├── Controllers/Api/V1/        REST API (customer + Admin/)
│   ├── Controllers/Web/           Blade storefront + Admin/
│   ├── Middleware/EnsureUserHasRole.php
│   ├── Requests/                  validation (FormRequest)
│   └── Resources/                 JSON shape (API Resources)
├── Models/           Eloquent models + query scopes
├── Policies/         OrderPolicy, ProductPolicy
├── Payments/         PaymentGateway interface, gateway manager, Sandbox adapter, webhook DTO
└── Services/         CartService, CheckoutService, OrderService, CouponService, PricingService, DashboardService,
                      PaymentService (start, webhook, refund), ReconciliationService
```

**Thin controllers, business logic in services.** The API and the web UI call the same services, so a rule
(e.g. "cannot sell more than the stock") is written once and enforced everywhere.

### Database

```mermaid
erDiagram
    users ||--o{ orders : places
    users ||--o{ cart_items : has
    categories ||--o{ products : contains
    products ||--o{ cart_items : "in"
    products ||--o{ order_items : "sold as"
    orders ||--|{ order_items : contains
    orders ||--o{ order_status_logs : "audit trail"
    coupons ||--o{ orders : "applied to"
```

- Money is stored as **integer VND** (no floating point rounding).
- `order_items` keeps a **snapshot** of name, SKU and price: changing a product later never alters past orders.
- Indexes follow the real queries: `(is_active, category_id)`, `(is_active, price)`, `(user_id, created_at)`, `(status, created_at)`.
- `cart_items (user_id, product_id)` is unique: adding the same product again increases the quantity.

### Checkout: consistency under concurrency

`CheckoutService::placeOrder()` runs in one transaction:

1. Lock the products in the cart with `SELECT ... FOR UPDATE`, **always in id order** (prevents deadlocks).
2. Re-check status, stock and current price against the locked rows (the cart may be stale).
3. Lock and validate the coupon (active, dates, usage limit, minimum order).
4. Create the order and line items, decrement stock, increment `sold_count` and coupon usage, clear the cart.
5. Dispatch `OrderPlaced` **after commit** → queued email.

Any failure rolls everything back. Cancelling an order (`OrderService`) restores stock and coupon usage in the same way.

### Order status workflow

```
pending ──► confirmed ──► shipping ──► completed
   │            │
   └────────────┴──► cancelled
```

Transitions are defined in the `OrderStatus` enum; invalid ones return `422`. Every change is logged with who made it.

### Security

- Passwords hashed (bcrypt); generic login error (no account enumeration); login rate limited to 5/min per email + IP.
- `role` is **not mass assignable**: registering with `"role": "admin"` still creates a customer (tested).
- Customers can only see and cancel their own orders (Policies); staff cannot delete products or manage users.
- All input validated with FormRequests; Eloquent bindings everywhere (no raw SQL with user input).
- Orders are addressed by a random public code (`LS261221-7K2QXM`), not by sequential ids.
- In non-production, **lazy loading throws**: any N+1 query fails the test suite.

---

## REST API

Base URL: `/api/v1` · Auth: `Authorization: Bearer <token>` · All responses are JSON.

| Method | Endpoint | Access | Description |
| --- | --- | --- | --- |
| POST | `/auth/register` | public | Create a customer account, returns a token |
| POST | `/auth/login` | public (5/min) | Returns a token |
| POST | `/auth/logout` | user | Revoke the current token |
| GET | `/auth/me` | user | Current user |
| GET | `/categories` | public | Categories with product counts (cached) |
| GET | `/products` | public | `q, category, min_price, max_price, in_stock, sort, per_page` |
| GET | `/products/{slug}` | public | Product detail |
| GET | `/cart` | user | Cart with totals; `?coupon_code=` to preview a discount |
| POST | `/cart/items` | user | `{product_id, quantity}` |
| PATCH | `/cart/items/{product}` | user | `{quantity}` (0 removes) |
| DELETE | `/cart/items/{product}` · `/cart` | user | Remove one line / clear |
| POST | `/orders` | user (10/min) | Checkout |
| GET | `/orders` · `/orders/{code}` | user | Own orders |
| POST | `/orders/{code}/cancel` | owner | Cancel a pending order |
| GET | `/admin/dashboard?days=7\|30\|90` | staff | Statistics |
| CRUD | `/admin/products`, `/admin/categories`, `/admin/coupons` | staff (delete product: admin) | Catalog management |
| GET | `/admin/orders?status=&q=&from=&to=` | staff | Search orders |
| PATCH | `/admin/orders/{code}/status` | staff | `{status, note}` |
| GET / PATCH | `/admin/users`, `/admin/users/{id}/role` | admin | User and role management |

**Errors:** `401` unauthenticated · `403` forbidden · `404` not found · `422` validation or business rule
(`{"message": "...", "errors": {...}}`) · `429` rate limited.

```bash
# Example
TOKEN=$(curl -s -X POST localhost:8000/api/v1/auth/login -H 'Accept: application/json' \
  -d email=customer@larashop.test -d password=password123 | jq -r .token)
curl -s -X POST localhost:8000/api/v1/cart/items -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' \
  -d product_id=1 -d quantity=2
```

---

## Getting started

### Local (PHP 8.3+ and Composer)

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve          # http://localhost:8000
```

### Docker (MySQL)

```bash
export APP_KEY="base64:$(openssl rand -base64 32)"
docker compose up --build  # http://localhost:8000
```

### Demo accounts (password `password123`)

| Email | Role |
| --- | --- |
| `admin@larashop.test` | Admin |
| `staff@larashop.test` | Staff |
| `customer@larashop.test` | Customer |

Coupons: `WELCOME10` (10%, max 200,000₫), `GIAM50K` (50,000₫ off orders from 500,000₫).

---

## Tests

```bash
php artisan test
```

| Suite | Covers |
| --- | --- |
| `Api/AuthTest` | Register, privilege escalation attempt, login, generic errors, rate limit, logout |
| `Api/CatalogTest` | Filters, sorting, pagination, inactive products hidden, cache invalidation |
| `Api/CartTest` | Quantities, stock limit, privacy between users, shipping threshold, coupon preview |
| `Api/CheckoutTest` | Stock and cart updates, price snapshot, stale stock rollback, coupons (percent, fixed, expired, exhausted) |
| `Api/OrderTest` | Ownership, staff access, cancel + restock |
| `Api/Admin/*` | Roles and policies, product/category/coupon management, status workflow, dashboard figures |
| `Web/*` | Full purchase flow in the browser, admin forms, access control |
| `Unit/*` | Status transitions, coupon maths, pricing rules, money formatting |

CI runs the suite on **SQLite and MySQL 8.4**, seeds the demo data on MySQL, checks code style with Pint,
then builds the Docker image and smoke-tests it.

## License

MIT
