# GEMINI.md — Digital Book Catalog Platform (Laravel REST API Backend)

## 1. Project Overview
Build a secure, production-ready REST API backend in Laravel for a publishing company's Digital Book Catalog Platform managing Books, Authors, and Publishers. This API serves as the foundation for a separate Frontend web application (e.g., Next.js) and future web clients.

Business rules:
- Entities: Users (`ta_acc_users`), Revoked Tokens (`ta_acc_revokedtokens`), Authors (`ta_mtr_authors`), Publishers (`ta_mtr_publishers`), Books (`ta_cat_books`).
- One Author can have many Books (1 : N).
- One Publisher can publish many Books, and every Book MUST belong to exactly one Publisher (N : 1, `publisher_id` NOT NULL).
- Every Book MUST belong to an Author (`author_id` NOT NULL).
- All CRUD endpoints are protected and accessible only to authenticated users with a valid, non-revoked JWT.

## 2. Tech Stack & Hard Constraints
- Framework: Laravel 13 (PHP 8.3+)
- Database: MySQL (via Eloquent ORM and Laravel Migrations — NEVER use raw SQL dump files for schema creation)
- Authentication: JWT via `php-open-source-saver/jwt-auth` (Login, Register, Profile/Me, Logout with database-backed token revocation via `ta_acc_revokedtokens` and `JWT_BLACKLIST_ENABLED=false`)
- CORS: Configure `config/cors.php` to allow requests from `FRONTEND_URL` (with `api/*` paths)
- API Documentation: `darkaonline/l5-swagger` (OpenAPI 3.0 / Swagger UI at `/api/documentation`)
- Environment Config: All credentials, `DB_*`, `JWT_SECRET`, `JWT_TTL`, `JWT_BLACKLIST_ENABLED`, `FRONTEND_URL`, and `APP_URL` MUST live in `.env` and be documented in `.env.example`.
- Stateless API Defaults: Replace default skeleton migrations with the 5 `ta_*` tables and use `SESSION_DRIVER=file`, `CACHE_STORE=file`, and `QUEUE_CONNECTION=sync` so no extra framework tables are required.
- NO Docker: Do NOT generate `Dockerfile` or `docker-compose.yml`. Local setup uses standard PHP, Composer, and MySQL.
- Design Philosophy: **KISS (Keep It Simple, Stupid)** — clean, readable, idiomatic Laravel. Do NOT over-engineer with unnecessary Repository interfaces or DTO layers; Eloquent + `BaseCrudService` is sufficient.

## 3. Database Schema (LRS) & Naming Conventions
All tables use the `ta_{module}_{plural_entity}` prefix convention. Every Eloquent Model MUST explicitly declare `protected $table = '...';`.

1. `ta_acc_users`
   - `id` (BIGINT UNSIGNED, PK, AUTO_INCREMENT)
   - `name` (VARCHAR 100, NOT NULL)
   - `email` (VARCHAR 150, UNIQUE, NOT NULL)
   - `password_hash` (VARCHAR 255, NOT NULL) — override `getAuthPassword()` / `getAuthPasswordName()` on the `User` model so Laravel Auth & JWT read `password_hash` cleanly.
   - `created_at`, `updated_at` (TIMESTAMP)

2. `ta_acc_revokedtokens`
   - `id` (BIGINT UNSIGNED, PK, AUTO_INCREMENT)
   - `user_id` (BIGINT UNSIGNED, FK -> `ta_acc_users.id`, NOT NULL, `ON DELETE CASCADE`)
   - `token_jti` (VARCHAR 255, UNIQUE, NOT NULL)
   - `expires_at` (TIMESTAMP, NOT NULL)
   - `created_at` (TIMESTAMP) — set `public const UPDATED_AT = null;` on `RevokedToken` model.

3. `ta_mtr_authors`
   - `id` (BIGINT UNSIGNED, PK, AUTO_INCREMENT)
   - `name` (VARCHAR 150, NOT NULL, INDEX)
   - `bio` (TEXT, NULL)
   - `birth_date` (DATE, NULL)
   - `created_at`, `updated_at` (TIMESTAMP)

4. `ta_mtr_publishers`
   - `id` (BIGINT UNSIGNED, PK, AUTO_INCREMENT)
   - `name` (VARCHAR 150, NOT NULL, INDEX)
   - `address` (TEXT, NULL)
   - `website` (VARCHAR 255, NULL)
   - `created_at`, `updated_at` (TIMESTAMP)

5. `ta_cat_books`
   - `id` (BIGINT UNSIGNED, PK, AUTO_INCREMENT)
   - `title` (VARCHAR 200, NOT NULL, INDEX)
   - `isbn` (VARCHAR 20, UNIQUE, NULL)
   - `published_year` (SMALLINT UNSIGNED, NOT NULL)
   - `description` (TEXT, NULL)
   - `author_id` (BIGINT UNSIGNED, FK -> `ta_mtr_authors.id`, NOT NULL, `ON DELETE RESTRICT`, INDEX)
   - `publisher_id` (BIGINT UNSIGNED, FK -> `ta_mtr_publishers.id`, NOT NULL, `ON DELETE RESTRICT`, INDEX)
   - `created_at`, `updated_at` (TIMESTAMP)

Referential Integrity Rule:
- Deleting an Author or Publisher that still has Books in `ta_cat_books` MUST be rejected with HTTP `409 Conflict` (`ApiCode::RESOURCE_IN_USE`), never cascade-deleted.

## 4. Target Directory Structure & Files to Create

```text
app/
├── Console/Commands/
│   └── SetupDemoDataCommand.php        # Custom command: php artisan ta:setup [--fresh]
├── Enums/
│   ├── ApiCode.php                     # Master success/error codes + httpStatus() + message()
│   ├── AuthorSortField.php             # name, birth_date, created_at
│   ├── BookSortField.php               # title, published_year, created_at
│   ├── PublisherSortField.php          # name, created_at
│   ├── SortDirection.php               # asc, desc
│   └── TableName.php                   # Central constants for all 5 ta_* table names
├── Exceptions/
│   └── ResourceInUseException.php      # Thrown when deleting Author/Publisher with Books (409)
├── Http/
│   ├── Controllers/Api/
│   │   ├── AuthController.php          # register, login, me, logout
│   │   ├── AuthorController.php        # index, store, show, update, destroy
│   │   ├── BookController.php          # index, store, show, update, destroy
│   │   └── PublisherController.php     # index, store, show, update, destroy
│   ├── Middleware/
│   │   ├── ApiHeaders.php              # Forces JSON Accept & sets API security/cache headers
│   │   └── EnsureTokenNotRevoked.php   # Rejects JWT if jti exists in ta_acc_revokedtokens
│   ├── Requests/
│   │   ├── Auth/
│   │   │   ├── LoginRequest.php
│   │   │   └── RegisterRequest.php
│   │   ├── Author/
│   │   │   ├── ListAuthorRequest.php
│   │   │   ├── StoreAuthorRequest.php
│   │   │   └── UpdateAuthorRequest.php
│   │   ├── Book/
│   │   │   ├── ListBookRequest.php
│   │   │   ├── StoreBookRequest.php
│   │   │   └── UpdateBookRequest.php
│   │   └── Publisher/
│   │       ├── ListPublisherRequest.php
│   │       ├── StorePublisherRequest.php
│   │       └── UpdatePublisherRequest.php
│   └── Resources/
│       ├── AuthorResource.php
│       ├── BookResource.php
│       ├── PublisherResource.php
│       └── UserResource.php
├── Models/
│   ├── Author.php                      # $table = TableName::AUTHORS->value; hasMany(Book)
│   ├── Book.php                        # $table = TableName::BOOKS->value; belongsTo(Author, Publisher)
│   ├── Publisher.php                   # $table = TableName::PUBLISHERS->value; hasMany(Book)
│   ├── RevokedToken.php                # $table = TableName::REVOKED_TOKENS->value; belongsTo(User)
│   └── User.php                        # $table = TableName::USERS->value; implements JWTSubject
├── Services/
│   ├── AuthService.php                 # register, login, logout (inserts jti into ta_acc_revokedtokens)
│   ├── AuthorService.php               # extends BaseCrudService; delete() checks books count -> 409
│   ├── BaseCrudService.php             # Reusable CRUD: list(), findById(), create(), update(), delete()
│   ├── BookService.php                 # extends BaseCrudService; eager loads author+publisher; filters
│   └── PublisherService.php            # extends BaseCrudService; delete() checks books count -> 409
└── Traits/
    └── ApiResponse.php                 # Unified JSON success, paginated, and error response helpers

database/
├── factories/
│   ├── AuthorFactory.php
│   ├── BookFactory.php
│   ├── PublisherFactory.php
│   └── UserFactory.php
├── migrations/
│   ├── xxxx_create_ta_acc_users_table.php
│   ├── xxxx_create_ta_acc_revokedtokens_table.php
│   ├── xxxx_create_ta_mtr_authors_table.php
│   ├── xxxx_create_ta_mtr_publishers_table.php
│   └── xxxx_create_ta_cat_books_table.php
└── seeders/
    ├── AuthorSeeder.php
    ├── BookSeeder.php
    ├── DatabaseSeeder.php
    ├── PublisherSeeder.php
    └── UserSeeder.php                  # Demo user e.g. admin@catalog.test / Password123!

.github/
├── pull_request_template.md            # Laravel PR verification checklist
└── workflows/
    ├── ci.yml                          # Pint, Swagger validation, MySQL ta:setup, PHPUnit
    └── performance-test.yml            # Manual k6 benchmark workflow

docs/
└── lrs-and-use-case.md                 # LRS (ERD), Use Case diagram/spec, and JWT/CRUD sequence flow

routes/
└── api.php                             # All /api routes with JWT middleware

tests/
├── Feature/
│   ├── AuthApiTest.php                 # register, login, me, logout, revoked token, headers/CORS
│   ├── AuthorApiTest.php               # full CRUD, validation 422, delete conflict 409, search/sort
│   ├── BookApiTest.php                 # full CRUD, filter author_id/publisher_id, pagination, no N+1
│   └── PublisherApiTest.php            # full CRUD, validation 422, delete conflict 409, search/sort
├── Unit/
│   ├── ApiCodeTest.php                 # ApiCode HTTP statuses/messages & sort enums
│   ├── ExceptionAndRequestUnitTest.php # ResourceInUseException & FormRequest rules/messages
│   └── ModelConfigurationTest.php      # ta_* table mapping, User password_hash/JWT, RevokedToken
└── performance/
    └── api_benchmark.js                # Lightweight k6 benchmark for login & GET /api/books
```

## 5. Architecture & Implementation Rules

### A. Reusable CRUD via `BaseCrudService`
- Create `abstract class BaseCrudService` accepting an Eloquent `Model` instance in its constructor.
- Define protected properties/hooks in `BaseCrudService`:
  - `array $relations = []` (eager loading to prevent N+1 queries)
  - `array $searchable = []` (columns searched by `search` query param)
  - `string $defaultSortField = 'created_at'`
  - `string $defaultSortDirection = 'desc'`
  - `applyFilters(Builder $query, array $filters): void` (overridable hook for entity-specific filters)
- Standard methods:
  - `list(array $params): LengthAwarePaginator`
  - `findById(int $id): Model` (loads `$this->relations`, throws `ModelNotFoundException` if missing)
  - `create(array $data): Model`
  - `update(int $id, array $data): Model`
  - `delete(int $id): void`
- `AuthorService` and `PublisherService` override `delete(int $id)` to check `$model->books()->exists()` and throw `ResourceInUseException` (HTTP `409`).
- `BookService` sets `$relations = ['author', 'publisher']`, `$searchable = ['title', 'isbn']`, and implements `applyFilters()` for `author_id` and `publisher_id`.

### B. Robust Validation (`FormRequest`)
- NEVER validate inline inside controllers. Every write endpoint and list endpoint uses a dedicated `FormRequest`.
- Every `FormRequest` MUST define both `rules()` and custom `messages()` with clear, human-readable English error messages.
- Always use `$request->validated()` in controllers (never `$request->all()`).
- Enforce strict rules:
  - `RegisterRequest`: `name` (`required|string|max:100`), `email` (`required|email:rfc|max:150|unique:ta_acc_users,email`), `password` (`required|string|min:8|confirmed`).
  - `StoreBookRequest` / `UpdateBookRequest`:
    - `title`: `required|string|max:200`
    - `isbn`: `nullable|string|max:20` + `Rule::unique('ta_cat_books', 'isbn')` (with `->ignore($bookId)` on update)
    - `published_year`: `required|integer|digits:4|min:1450|max:` . date('Y')
    - `description`: `nullable|string|max:5000`
    - `author_id`: `required|integer|exists:ta_mtr_authors,id`
    - `publisher_id`: `required|integer|exists:ta_mtr_publishers,id`
  - `StorePublisherRequest` / `UpdatePublisherRequest`: `name` (`required|string|max:150`), `address` (`nullable|string|max:1000`), `website` (`nullable|url|max:255`).
  - `StoreAuthorRequest` / `UpdateAuthorRequest`: `name` (`required|string|max:150`), `bio` (`nullable|string|max:2000`), `birth_date` (`nullable|date|before:today`).
  - `List*Request`: validate `page` (`nullable|integer|min:1`), `per_page` (`nullable|integer|min:1|max:100`), `search` (`nullable|string|max:100`), `sort_by` (`nullable`, `Rule::enum(*SortField::class)`), `sort_order` (`nullable`, `Rule::enum(SortDirection::class)`), plus `author_id` / `publisher_id` (`nullable|integer|exists:...`) on `ListBookRequest`.

### C. Master Enums (`app/Enums/ApiCode.php`)
Use PHP 8.1+ Backed Enums as the single source of truth for constants, HTTP status codes, and default messages:
- `OK` (200), `CREATED` (201), `LOGIN_SUCCESS` (200), `REGISTER_SUCCESS` (201), `LOGOUT_SUCCESS` (200)
- `VALIDATION_ERROR` (422), `INVALID_CREDENTIALS` (401), `UNAUTHENTICATED` (401), `TOKEN_REVOKED` (401), `FORBIDDEN` (403), `NOT_FOUND` (404), `RESOURCE_IN_USE` (409), `INTERNAL_ERROR` (500)

### D. Consistent JSON Response Format & Exception Handling
All endpoints and exceptions MUST return this exact envelope via `ApiResponse` trait and `bootstrap/app.php` exception rendering:

Success (single item):
```json
{
  "success": true,
  "code": "OK",
  "message": "Book retrieved successfully.",
  "data": { ... }
}
```

Success (paginated list):
```json
{
  "success": true,
  "code": "OK",
  "message": "Books retrieved successfully.",
  "data": [ ... ],
  "meta": {
    "current_page": 1,
    "per_page": 10,
    "total": 25,
    "last_page": 3
  }
}
```

Error:
```json
{
  "success": false,
  "code": "VALIDATION_ERROR",
  "message": "The given data was invalid.",
  "errors": {
    "publisher_id": ["The selected publisher does not exist."]
  }
}
```
Never expose raw stack traces or SQL exceptions in API error responses.

### E. Custom Artisan Command for Migration & Seeding
Create `app/Console/Commands/SetupDemoDataCommand.php` with signature:
- `php artisan ta:setup {--fresh : Drop all tables and re-run migrations before seeding}`
- Runs `migrate` (or `migrate:fresh` when `--fresh` is passed), then runs `DatabaseSeeder` (Users, Authors, Publishers, Books), and prints the demo login credentials clearly in the terminal.

## 6. REST API Endpoints Contract

Public endpoints (Guest):
- `POST /api/auth/register` — Register new user, return user + JWT
- `POST /api/auth/login` — Authenticate user, return JWT (`access_token`, `token_type`, `expires_in`, `user`)

Protected endpoints (`Authorization: Bearer <token>` + `EnsureTokenNotRevoked` middleware):
- `GET /api/auth/me` — Get authenticated user profile
- `POST /api/auth/logout` — Revoke current JWT `jti` in `ta_acc_revokedtokens`
- `GET /api/authors` — List authors (`page`, `per_page`, `search`, `sort_by`, `sort_order`, includes `books_count`)
- `POST /api/authors` — Create author
- `GET /api/authors/{id}` — Show author detail (includes `books_count` and `books`)
- `PUT /api/authors/{id}` — Update author
- `DELETE /api/authors/{id}` — Delete author (`409` if author still has books)
- `GET /api/publishers` — List publishers (`page`, `per_page`, `search`, `sort_by`, `sort_order`, includes `books_count`)
- `POST /api/publishers` — Create publisher
- `GET /api/publishers/{id}` — Show publisher detail (includes `books_count` and `books`)
- `PUT /api/publishers/{id}` — Update publisher
- `DELETE /api/publishers/{id}` — Delete publisher (`409` if publisher still has books)
- `GET /api/books` — List books (`page`, `per_page`, `search`, `author_id`, `publisher_id`, `sort_by`, `sort_order`) with eager-loaded `author` & `publisher`
- `POST /api/books` — Create book (requires valid `author_id` and `publisher_id`)
- `GET /api/books/{id}` — Show book detail (with `author` & `publisher`)
- `PUT /api/books/{id}` — Update book
- `DELETE /api/books/{id}` — Delete book

## 7. Documentation, Testing & Performance Requirements
1. Swagger/OpenAPI: Annotate controllers/schemas using `darkaonline/l5-swagger` attributes (`#[OA\...]`) and configure Bearer JWT security scheme so `/api/documentation` is the single interactive source of truth.
2. Feature & Unit Tests (`php artisan test`):
   - Unit tests (`tests/Unit/`): verify `ApiCode` & Sort enums, `ta_*` model configurations, `ResourceInUseException`, and `FormRequest` rules/messages.
   - Feature tests (`tests/Feature/`): cover 100% of API endpoints (Register, Login, Me, Logout, revoked token rejection, API security/CORS headers, Authors CRUD + 409, Publishers CRUD + 409, Books CRUD + filter + search + sort + pagination + 422 validation).
   - Include a query-count assertion on `GET /api/books` verifying eager loading works with zero N+1 queries.
3. Performance Test: Add `tests/performance/api_benchmark.js` (k6 script) benchmarking `POST /api/auth/login` and `GET /api/books` with p95 latency threshold (`< 300ms`) and error rate (`< 1%`), plus instructions in `README.md`.
4. CI/CD: GitHub Actions workflows in `.github/workflows/ci.yml` (Pint, Swagger validation, MySQL `ta:setup --fresh`, PHPUnit) and `.github/workflows/performance-test.yml` (manual k6 benchmark), plus `.github/pull_request_template.md`.

## 8. Execution & Verification Checklist
After generating the project, verify all items in order:
1. `.env.example` includes `APP_URL`, `DB_*`, `JWT_SECRET`, `JWT_TTL`, `JWT_BLACKLIST_ENABLED`, and `FRONTEND_URL`.
2. `php artisan ta:setup --fresh` migrates all 5 `ta_*` tables cleanly and seeds demo data without errors.
3. `./vendor/bin/pint --test` passes with zero code-style violations.
4. `php artisan l5-swagger:generate` succeeds without annotation errors.
5. `php artisan test` passes 100% of Unit and Feature test cases.
6. `README.md` documents prerequisites, `.env` setup, `php artisan ta:setup --fresh`, server start (`php artisan serve`), Swagger URL, test commands, CI/CD workflows, and performance benchmark instructions.

## 9. Next.js Frontend Integration Contract (Concurrent Localhost Setup)
This backend is ready to be consumed directly by a separate Next.js web application running concurrently on localhost on a different port:
- **Local Ports**:
  - Backend (Laravel): `http://localhost:8000` (`php artisan serve`) — API base URL: `http://localhost:8000/api`
  - Frontend (Next.js): `http://localhost:3000` (or `http://127.0.0.1:3000`)
- **CORS (`config/cors.php`)**:
  - Pre-configured via `FRONTEND_URL=http://localhost:3000,http://127.0.0.1:3000` (comma-separated origins supported).
  - Allows `GET, POST, PUT, PATCH, DELETE, OPTIONS`, `supports_credentials: true`, `exposed_headers: ['Authorization', 'Content-Type']`, and `max_age: 3600`.
  - CORS headers are attached on both success (`2xx`) and error (`4xx`/`5xx`) JSON responses so browser `fetch()` can always read error payloads.
- **Required Request Headers from Next.js**:
  - Always send `Accept: application/json` (also enforced server-side by `ApiHeaders`).
  - Send `Content-Type: application/json` on `POST` / `PUT` requests.
  - Send `Authorization: Bearer <access_token>` on all protected routes (`/api/auth/me`, `/api/auth/logout`, `/api/authors*`, `/api/publishers*`, `/api/books*`).
- **Frontend Error Handling Map (based on `response.code`)**:
  - `401` (`UNAUTHENTICATED` / `TOKEN_REVOKED`): Clear stored JWT session and redirect user to `/login`.
  - `401` (`INVALID_CREDENTIALS`): Show inline login error banner (`response.message`).
  - `422` (`VALIDATION_ERROR`): Bind field-level validation messages from `response.errors[field][0]`.
  - `409` (`RESOURCE_IN_USE`): Display warning toast/dialog using `response.message` when attempting to delete an Author or Publisher that still has Books.
  - `404` (`NOT_FOUND`): Display not-found state or redirect to list view.
- **Query & Form Compatibility Notes**:
  - Dropdown options for Book create/edit forms can call `GET /api/authors?per_page=100&sort_by=name&sort_order=asc` and `GET /api/publishers?per_page=100&sort_by=name&sort_order=asc`.
  - Empty query parameters (e.g. `?search=&author_id=&publisher_id=`) and empty optional form strings (e.g. `isbn: ""`, `website: ""`, `birth_date: ""`) are safely normalized to `null` by Laravel middleware without triggering validation or unique-constraint errors.
- **Demo Credentials for Local Simulation** (after `php artisan ta:setup --fresh`):
  - Admin: `admin@catalog.test` / `Password123!`
  - Editor: `editor@catalog.test` / `Password123!`
- **OpenAPI Source of Truth**: `storage/api-docs/api-docs.json` & Swagger UI at `http://localhost:8000/api/documentation`.

## 10. Removed Default Boilerplate & How to Restore
Because this repository is a **pure headless REST API** decoupled from the separate Next.js frontend, unused Laravel frontend/skeleton boilerplate files were intentionally removed to keep the project clean (KISS):

### Removed Files
- `package.json`, `vite.config.js`, `.npmrc` (unused Node/Vite/Tailwind bundler config)
- `resources/css/app.css`, `resources/js/app.js` (unused frontend assets)
- `resources/views/welcome.blade.php` (replaced by JSON API info response on `GET /` in `routes/web.php`)
- Default skeleton migrations (`0001_01_01_000000_create_users_table.php`, `0001_01_01_000001_create_cache_table.php`, `0001_01_01_000002_create_jobs_table.php`) replaced by the 5 `ta_*` migrations
- Default `tests/Unit/ExampleTest.php` and `tests/Feature/ExampleTest.php` replaced by real Unit & Feature test suites
- Unused `npm install` / `npm run build` lines in `composer.json` (`scripts.setup`) and `VITE_APP_NAME` in `.env` / `.env.example`

> **Kept Intentionally**: `resources/views/vendor/l5-swagger/` MUST remain intact because `darkaonline/l5-swagger` uses it to render Swagger UI at `/api/documentation`.

### How to Restore Vite / Blade Frontend Assets (If Ever Needed)
All removed frontend files were 100% unmodified Laravel skeleton boilerplate. To restore them:
1. Re-initialize Vite + Tailwind:
   ```bash
   npm init -y
   npm install -D vite laravel-vite-plugin tailwindcss @tailwindcss/vite
   ```
2. Recreate `vite.config.js` (standard Laravel Vite plugin entry pointing to `resources/css/app.css` and `resources/js/app.js`), plus `resources/css/app.css` (`@import 'tailwindcss';`) and `resources/js/app.js`.
3. For Blade views (e.g. HTML email templates or web pages), simply create `.blade.php` files under `resources/views/` (e.g. `resources/views/emails/` or `resources/views/welcome.blade.php`) and register their route in `routes/web.php`.
4. Alternatively, copy the exact original skeleton files from the official `laravel/laravel` GitHub repository matching Laravel 13.
