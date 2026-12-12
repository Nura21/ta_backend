# Digital Book Catalog Platform — Laravel REST API Backend

A secure, KISS-oriented Laravel 13 REST API backend for managing **Books**, **Authors**, and **Publishers** with JWT authentication, database-backed token revocation, interactive OpenAPI/Swagger documentation, automated Unit & Feature tests, GitHub Actions CI/CD, and k6 load benchmarking.

## Tech Stack
- **Framework:** Laravel 13 (PHP 8.3+)
- **Database:** MySQL (via Eloquent ORM & Laravel Migrations)
- **Authentication:** JWT (`php-open-source-saver/jwt-auth`) + `EnsureTokenNotRevoked` middleware (`ta_acc_revokedtokens`)
- **API Docs:** OpenAPI 3.0 / Swagger UI (`darkaonline/l5-swagger`) at `/api/documentation`
- **Testing & Quality:** PHPUnit (Unit + Feature Tests), Laravel Pint, k6 Performance Benchmark, GitHub Actions CI/CD

## Database Tables (`ta_*` Convention)
| Table | Description |
| --- | --- |
| `ta_acc_users` | Registered platform users (`password_hash`) |
| `ta_acc_revokedtokens` | Revoked JWT `jti` records created on logout |
| `ta_mtr_authors` | Book authors (1 : N with books, `ON DELETE RESTRICT`) |
| `ta_mtr_publishers` | Book publishers (1 : N with books, `ON DELETE RESTRICT`) |
| `ta_cat_books` | Digital book catalog entries belonging to an Author and a Publisher |

> Full **Logical Record Structure (LRS)**, **Use Case Diagram & Specification**, and **Request/JWT Sequence Diagrams** are documented in [docs/lrs-and-use-case.md](docs/lrs-and-use-case.md).

## Prerequisites
- PHP >= 8.3 (with `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`)
- Composer >= 2.x
- MySQL >= 8.0 (or MariaDB >= 10.6)
- Optional: [k6](https://k6.io/) for running performance benchmarks

## Local Setup

1. **Install dependencies:**
   ```bash
   composer install
   ```

2. **Configure environment variables:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   php artisan jwt:secret
   ```
   Update your `.env` values to match your local MySQL server and frontend URL:
   ```env
   APP_URL=http://localhost:8000
   FRONTEND_URL=http://localhost:3000,http://127.0.0.1:3000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=ta_book_catalog
   DB_USERNAME=root
   DB_PASSWORD=

   JWT_SECRET=<generated-by-jwt:secret>
   JWT_TTL=60
   JWT_BLACKLIST_ENABLED=false
   ```
   Ensure the MySQL database (`ta_book_catalog`) exists before migrating.

3. **Run migrations & seed demo data:**
   ```bash
   php artisan ta:setup --fresh
   ```
   This command drops/re-creates all 5 `ta_*` tables, seeds demo Users, Authors, Publishers, and Books, and prints the demo credentials:
   - **Admin:** `admin@catalog.test` / `Password123!`
   - **Editor:** `editor@catalog.test` / `Password123!`

4. **Generate Swagger / OpenAPI specification:**
   ```bash
   php artisan l5-swagger:generate
   ```

5. **Start the local development server:**
   ```bash
   php artisan serve
   ```
   The API will be available at `http://localhost:8000/api`.

## API Documentation (Swagger UI)

Open in your browser after starting the server:
- **URL:** `http://localhost:8000/api/documentation`
- **OpenAPI JSON Spec:** `storage/api-docs/api-docs.json` (can also be imported directly into Postman or Insomnia if needed)

### Quick Usage in Swagger UI
1. Run **`POST /api/auth/login`** with `admin@catalog.test` / `Password123!`.
2. Copy `data.access_token` from the `200 OK` response.
3. Click **Authorize** (top right) or the padlock icon on any protected endpoint, paste only the raw token into **`bearerAuth`**, then click **Authorize** → **Close**.
4. Execute any protected endpoint (`GET /api/auth/me`, `GET /api/books`, etc.).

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

## Running Tests & Code Style

Run the full automated PHPUnit Unit + Feature test suite (uses in-memory SQLite configured in `phpunit.xml`):
```bash
php artisan test
```
Check Laravel Pint code style:
```bash
./vendor/bin/pint --test
```
Tests verify:
- **Unit Tests (`tests/Unit/`):** `ApiCode` HTTP statuses/messages, sort enums, `ta_*` model configurations, `ResourceInUseException`, and `FormRequest` rules/messages
- **Feature Tests (`tests/Feature/`):** Registration, login, profile (`/me`), logout, rejected access after JWT revocation (`TOKEN_REVOKED`), API security & CORS headers, full CRUD + pagination + search + sort + `404`/`422` validation, `409 RESOURCE_IN_USE` referential integrity protection, and zero N+1 query count assertion on `GET /api/books`

## CI/CD Workflows (GitHub Actions)
- **`.github/workflows/ci.yml`** (runs on `push` & `pull_request` to `main`/`development`):
  - **Job 1 (`ci-tests`)**: validates `composer.json`, checks code style with Laravel Pint, generates & validates OpenAPI JSON, runs **Gate 1: Unit Tests** first, **Gate 2: MySQL 8.4 `ta:setup --fresh`**, **Gate 3: Feature Tests**, generates **`ci-test-report.pdf`**, and uploads the PDF + JUnit XML + OpenAPI JSON as artifacts.
  - **Job 2 (`performance-test`, gated by `needs: ci-tests`)**: runs automatically only after all CI & Unit/Feature tests pass — seeds MySQL 8.4, starts `php artisan serve` (`PHP_CLI_SERVER_WORKERS=4`), runs `k6` (`api_benchmark.js`), generates **`performance-test-report.pdf`**, and uploads the PDF + `k6-summary.json` as artifacts.
- **`.github/workflows/performance-test.yml`** (manual `workflow_dispatch`): runs `k6` with custom VUs/duration/SLA p95 threshold, generates **`performance-test-report.pdf`**, and uploads PDF + JSON artifacts.
- **`.github/pull_request_template.md`**: PR verification checklist tailored for this Laravel API.
- **PDF Report Generator (`scripts/generate-report-pdf.php`)**: zero-dependency pure PHP PDF generator that converts PHPUnit JUnit XML and k6 summary JSON into downloadable PDF reports.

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
