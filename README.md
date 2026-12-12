# Digital Book Catalog Platform — Laravel REST API Backend

A secure, KISS-oriented **Laravel 13** REST API backend for managing **Books**, **Authors**, and **Publishers** with JWT authentication, database-backed token revocation, interactive OpenAPI 3.0 / Swagger documentation, automated Unit & Feature tests, GitHub Actions CI/CD (with downloadable PDF reports), and k6 load benchmarking.

- **API Base URL (Local):** `http://localhost:8000/api`
- **Swagger UI:** `http://localhost:8000/api/documentation`
- **Health Check:** `http://localhost:8000/up`
- **LRS & Use Case Documentation:** [docs/lrs-and-use-case.md](docs/lrs-and-use-case.md)

---

## Tech Stack
- **Framework:** Laravel 13 (PHP 8.3+)
- **Database & ORM:** MySQL + Eloquent ORM (Laravel Migrations & Seeders)
- **Authentication:** JWT (`php-open-source-saver/jwt-auth`) + `EnsureTokenNotRevoked` middleware (`ta_acc_revokedtokens`)
- **API Documentation:** OpenAPI 3.0 / Swagger UI (`darkaonline/l5-swagger`)
- **Testing & Quality:** PHPUnit (Unit + Feature Tests), Laravel Pint, k6 Performance Benchmark, GitHub Actions CI/CD

---

## Project Structure

```text
ta_backend/
├── .github/
│   ├── pull_request_template.md        # Laravel PR checklist
│   └── workflows/
│       ├── ci.yml                      # Gated CI (Pint, Swagger, Unit, MySQL, Feature, k6) + PDF reports
│       └── performance-test.yml        # Manual k6 load benchmark + PDF report
├── app/
│   ├── Console/Commands/
│   │   └── SetupDemoDataCommand.php    # php artisan ta:setup [--fresh]
│   ├── Enums/                          # ApiCode, TableName, SortDirection, *SortField
│   ├── Exceptions/                     # ResourceInUseException (409 Conflict)
│   ├── Http/
│   │   ├── Controllers/Api/            # Auth, Author, Publisher, Book controllers (#[OA\...])
│   │   ├── Middleware/                 # ApiHeaders, EnsureTokenNotRevoked
│   │   ├── Requests/                   # 11 FormRequests (rules + custom messages)
│   │   └── Resources/                  # User, Author, Publisher, Book JSON resources
│   ├── Models/                         # User, RevokedToken, Author, Publisher, Book (ta_* tables)
│   ├── Services/                       # BaseCrudService, AuthService, Author/Publisher/BookService
│   └── Traits/                         # ApiResponse (unified JSON envelope)
├── config/                             # auth.php, cors.php, jwt.php, l5-swagger.php, etc.
├── database/
│   ├── factories/                      # Author, Book, Publisher, User factories
│   ├── migrations/                     # 5 ta_* table migrations
│   └── seeders/                        # User, Author, Publisher, Book, Database seeders
├── docs/
│   └── lrs-and-use-case.md             # LRS (ERD), Use Case diagram/spec, sequence flow
├── routes/
│   ├── api.php                         # Public auth + JWT-protected CRUD routes
│   └── web.php                         # Root API info JSON endpoint (GET /)
├── scripts/
│   └── generate-report-pdf.php         # Pure PHP PDF generator for CI & k6 reports
├── tests/
│   ├── Unit/                           # ApiCodeTest, ModelConfigurationTest, ExceptionAndRequestUnitTest
│   ├── Feature/                        # Auth, Author, Publisher, Book API tests (+ anti-N+1 & CORS)
│   └── performance/api_benchmark.js    # k6 load benchmark script
├── .env.example                        # Sample environment configuration
└── composer.json
```

---

## Prerequisites
- **PHP >= 8.3** (extensions: `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`)
- **Composer >= 2.x**
- **MySQL >= 8.0** (or MariaDB >= 10.6)
- **Git**
- *Optional:* [k6](https://k6.io/) for running local performance benchmarks

---

## Installation & Local Setup

### 1. Clone Repository & Install Dependencies
```bash
git clone https://github.com/Nura21/ta_backend.git
cd ta_backend
composer install
```

### 2. Configure Environment (`.env`)
Copy `.env.example` to `.env`, then generate the application key and JWT secret:
```bash
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Open `.env` and adjust the MySQL credentials and URLs to match your local setup:
```env
APP_NAME="Digital Book Catalog API"
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:3000,http://127.0.0.1:3000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ta_book_catalog
DB_USERNAME=root
DB_PASSWORD=

JWT_SECRET=<generated-by-php-artisan-jwt:secret>
JWT_ALGO=HS256
JWT_TTL=60
JWT_BLACKLIST_ENABLED=false

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

#### Key `.env.example` Variables
| Variable | Sample / Default | Description |
| --- | --- | --- |
| `APP_URL` | `http://localhost:8000` | Backend server base URL (API base URL is `${APP_URL}/api`) |
| `FRONTEND_URL` | `http://localhost:3000,http://127.0.0.1:3000` | Allowed CORS origins (comma-separated) for Next.js frontend |
| `DB_CONNECTION` | `mysql` | Database driver |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` | Local MySQL host & port |
| `DB_DATABASE` | `ta_book_catalog` | Target MySQL database name |
| `DB_USERNAME` / `DB_PASSWORD` | `root` / *(empty)* | MySQL credentials |
| `JWT_SECRET` | *(generated)* | Signing secret for JWT tokens (`php artisan jwt:secret`) |
| `JWT_ALGO` | `HS256` | JWT signing algorithm |
| `JWT_TTL` | `60` | Token expiration in minutes |
| `JWT_BLACKLIST_ENABLED` | `false` | Disabled so database table `ta_acc_revokedtokens` is the single revocation source |

### 3. Create MySQL Database
Ensure your MySQL server is running and create the database:
```sql
CREATE DATABASE IF NOT EXISTS ta_book_catalog;
```

### 4. Run Migrations & Seed Demo Data
Run the single setup command (recommended):
```bash
php artisan ta:setup --fresh
```
*(Or run standard Laravel commands manually: `php artisan migrate --fresh` followed by `php artisan db:seed`.)*

### 5. Generate Swagger / OpenAPI Documentation
```bash
php artisan l5-swagger:generate
```

### 6. Start the Local Server
```bash
php artisan serve
```
- **API Base URL:** `http://localhost:8000/api`
- **API Info JSON:** `http://localhost:8000/`
- **Swagger UI:** `http://localhost:8000/api/documentation`

---

## Demo Accounts (Seeded Data)

After running `php artisan ta:setup --fresh` (or `php artisan db:seed`), the following accounts are available immediately for testing:

| Account | Name | Email | Password |
| --- | --- | --- | --- |
| **Admin** | Catalog Admin | `admin@catalog.test` | `Password123!` |
| **Editor** | Editorial Staff | `editor@catalog.test` | `Password123!` |

> Both seeded accounts have full authenticated access to all CRUD endpoints (there is no separate `role` column in `ta_acc_users` per LRS; having two accounts helps test multi-user sessions and independent JWT logout/revocation).

---

## Database Schema, Migrations & Seeders

### Migrations (`database/migrations/`)
| Migration Script | Table | Description |
| --- | --- | --- |
| `2026_01_01_000001_create_ta_acc_users_table.php` | `ta_acc_users` | Registered users (`password_hash`) |
| `2026_01_01_000002_create_ta_acc_revokedtokens_table.php` | `ta_acc_revokedtokens` | Revoked JWT `jti` records (`ON DELETE CASCADE`) |
| `2026_01_01_000003_create_ta_mtr_authors_table.php` | `ta_mtr_authors` | Authors (`1 : N` with books, `ON DELETE RESTRICT`) |
| `2026_01_01_000004_create_ta_mtr_publishers_table.php` | `ta_mtr_publishers` | Publishers (`1 : N` with books, `ON DELETE RESTRICT`) |
| `2026_01_01_000005_create_ta_cat_books_table.php` | `ta_cat_books` | Books belonging to an Author and a Publisher |

### Seeders (`database/seeders/`)
- `DatabaseSeeder.php` — orchestrates all seeders below in dependency order
- `UserSeeder.php` — seeds 2 demo user accounts (`admin@catalog.test`, `editor@catalog.test`)
- `AuthorSeeder.php` — seeds 6 authors
- `PublisherSeeder.php` — seeds 5 publishers
- `BookSeeder.php` — seeds 15 books with unique ISBNs linked to seeded authors & publishers

> Full **Logical Record Structure (LRS)**, **Use Case Diagram & Specification**, and **Request/JWT Sequence Diagrams** are available in [docs/lrs-and-use-case.md](docs/lrs-and-use-case.md).

---

## API Documentation (Swagger UI / OpenAPI 3.0)

Open in your browser after starting `php artisan serve`:
- **Swagger UI:** `http://localhost:8000/api/documentation`
- **OpenAPI 3.0 JSON Spec:** `storage/api-docs/api-docs.json` *(can also be imported directly into Postman or Insomnia)*

### Quick Usage in Swagger UI
1. Run **`POST /api/auth/login`** with `admin@catalog.test` / `Password123!`.
2. Copy `data.access_token` from the `200 OK` response.
3. Click **Authorize** (top right) or the padlock icon on any protected endpoint, paste only the raw token into **`bearerAuth`** (without `Bearer ` prefix or quotes), then click **Authorize** → **Close**.
4. Execute any protected endpoint (`GET /api/auth/me`, `GET /api/books`, `GET /api/authors`, `GET /api/publishers`, etc.).

---

## REST API Endpoints Summary

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| `POST` | `/api/auth/register` | Public | Register user & return JWT |
| `POST` | `/api/auth/login` | Public | Login & return JWT |
| `GET` | `/api/auth/me` | Bearer JWT | Get authenticated user profile |
| `POST` | `/api/auth/logout` | Bearer JWT | Revoke current JWT `jti` |
| `GET` | `/api/authors` | Bearer JWT | List authors (`page`, `per_page`, `search`, `sort_by`, `sort_order`) |
| `POST` | `/api/authors` | Bearer JWT | Create author |
| `GET` | `/api/authors/{id}` | Bearer JWT | Show author detail with `books_count` & `books` |
| `PUT` | `/api/authors/{id}` | Bearer JWT | Update author |
| `DELETE` | `/api/authors/{id}` | Bearer JWT | Delete author (`409 RESOURCE_IN_USE` if books exist) |
| `GET` | `/api/publishers` | Bearer JWT | List publishers (`page`, `per_page`, `search`, `sort_by`, `sort_order`) |
| `POST` | `/api/publishers` | Bearer JWT | Create publisher |
| `GET` | `/api/publishers/{id}` | Bearer JWT | Show publisher detail with `books_count` & `books` |
| `PUT` | `/api/publishers/{id}` | Bearer JWT | Update publisher |
| `DELETE` | `/api/publishers/{id}` | Bearer JWT | Delete publisher (`409 RESOURCE_IN_USE` if books exist) |
| `GET` | `/api/books` | Bearer JWT | List books (`page`, `per_page`, `search`, `author_id`, `publisher_id`, `sort_by`, `sort_order`) |
| `POST` | `/api/books` | Bearer JWT | Create book |
| `GET` | `/api/books/{id}` | Bearer JWT | Show book detail with `author` & `publisher` |
| `PUT` | `/api/books/{id}` | Bearer JWT | Update book |
| `DELETE` | `/api/books/{id}` | Bearer JWT | Delete book |

---

## Running Tests & Code Style

Run the full automated PHPUnit Unit + Feature test suite (uses in-memory SQLite configured in `phpunit.xml`):
```bash
php artisan test
```
Run Unit or Feature suites individually:
```bash
./vendor/bin/phpunit --testsuite=Unit
./vendor/bin/phpunit --testsuite=Feature
```
Check Laravel Pint code style:
```bash
./vendor/bin/pint --test
```
Tests verify:
- **Unit Tests (`tests/Unit/`):** `ApiCode` HTTP statuses/messages, sort enums, `ta_*` model configurations, `ResourceInUseException`, and `FormRequest` rules/messages
- **Feature Tests (`tests/Feature/`):** Registration, login, profile (`/me`), logout, rejected access after JWT revocation (`TOKEN_REVOKED`), API security & CORS headers, Next.js client simulation, full CRUD + pagination + search + sort + `404`/`422` validation, `409 RESOURCE_IN_USE` referential integrity protection, and zero N+1 query count assertion on `GET /api/books`

---

## CI/CD Workflows (GitHub Actions)
- **`.github/workflows/ci.yml`** (runs on `push` & `pull_request` to `main`/`development`):
  - **Job 1 (`ci-tests`)**: validates `composer.json`, checks code style with Laravel Pint, generates & validates OpenAPI JSON, runs **Gate 1: Unit Tests** (uploads **`unit-test-report.pdf`**), **Gate 2: MySQL 8.4 `ta:setup --fresh`**, and **Gate 3: Feature Tests** (uploads **`ci-test-report.pdf`**).
  - **Job 2 (`performance-test`, gated by `needs: ci-tests`)**: runs automatically only after all CI & Unit/Feature tests pass — seeds MySQL 8.4, starts `php artisan serve` (`PHP_CLI_SERVER_WORKERS=4`), runs `k6` (`api_benchmark.js`), and uploads **`performance-test-report.pdf`**.
- **`.github/workflows/performance-test.yml`** (manual `workflow_dispatch`): runs `k6` with custom VUs/duration/SLA p95 threshold, generates **`performance-test-report.pdf`**, and uploads only the PDF report artifact.
- **`.github/pull_request_template.md`**: PR verification checklist tailored for this Laravel API.
- **PDF Report Generator (`scripts/generate-report-pdf.php`)**: zero-dependency pure PHP PDF generator that converts PHPUnit JUnit XML and k6 summary JSON into downloadable PDF reports.

---

## Performance Benchmark (k6)

Make sure the database is seeded (`php artisan ta:setup --fresh`) and the server is running (`php artisan serve`), then run:
```bash
k6 run tests/performance/api_benchmark.js
```
You can override target settings via environment variables:
```bash
k6 run -e BASE_URL=http://127.0.0.1:8000 -e DEMO_EMAIL=admin@catalog.test -e DEMO_PASSWORD=Password123! tests/performance/api_benchmark.js
```
Thresholds checked:
- **p95 response latency:** `< 300ms`
- **HTTP error rate:** `< 1%`
