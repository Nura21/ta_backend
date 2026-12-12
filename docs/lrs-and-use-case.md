# Logical Record Structure (LRS) & Use Case Specification

Dokumentasi rancangan database (**Logical Record Structure / LRS**), **Use Case**, dan **Request Flow** untuk **Digital Book Catalog Platform REST API** (Laravel 13).

---

## 1. Logical Record Structure (LRS)

Seluruh tabel menggunakan konvensi penamaan `ta_{module}_{plural_entity}`:
- `acc`: Account & Authentication (`ta_acc_users`, `ta_acc_revokedtokens`)
- `mtr`: Master Data (`ta_mtr_authors`, `ta_mtr_publishers`)
- `cat`: Catalog (`ta_cat_books`)

### Diagram LRS (Entity-Relationship)

```mermaid
erDiagram
    ta_acc_users {
        bigint_unsigned id PK
        varchar_100 name
        varchar_150 email UK
        varchar_255 password_hash
        timestamp created_at
        timestamp updated_at
    }

    ta_acc_revokedtokens {
        bigint_unsigned id PK
        bigint_unsigned user_id FK
        varchar_255 token_jti UK
        timestamp expires_at
        timestamp created_at
    }

    ta_mtr_authors {
        bigint_unsigned id PK
        varchar_150 name "INDEX"
        text bio "NULL"
        date birth_date "NULL"
        timestamp created_at
        timestamp updated_at
    }

    ta_mtr_publishers {
        bigint_unsigned id PK
        varchar_150 name "INDEX"
        text address "NULL"
        varchar_255 website "NULL"
        timestamp created_at
        timestamp updated_at
    }

    ta_cat_books {
        bigint_unsigned id PK
        varchar_200 title "INDEX"
        varchar_20 isbn "UK, NULL"
        smallint_unsigned published_year
        text description "NULL"
        bigint_unsigned author_id FK "INDEX"
        bigint_unsigned publisher_id FK "INDEX"
        timestamp created_at
        timestamp updated_at
    }

    ta_acc_users ||--o{ ta_acc_revokedtokens : "revokes (ON DELETE CASCADE)"
    ta_mtr_authors ||--o{ ta_cat_books : "writes (ON DELETE RESTRICT)"
    ta_mtr_publishers ||--o{ ta_cat_books : "publishes (ON DELETE RESTRICT)"
```

### Aturan Relasi & Integritas Referensial

| Relasi | Kardinalitas | Foreign Key | Aturan Delete | Perilaku API |
| --- | --- | --- | --- | --- |
| `ta_acc_users` → `ta_acc_revokedtokens` | `1 : N` | `user_id` (`NOT NULL`) | `ON DELETE CASCADE` | Menghapus user ikut membersihkan riwayat token yang dicabut. |
| `ta_mtr_authors` → `ta_cat_books` | `1 : N` | `author_id` (`NOT NULL`) | `ON DELETE RESTRICT` | Menghapus Author yang masih memiliki buku ditolak dengan **HTTP `409 Conflict`** (`ApiCode::RESOURCE_IN_USE`). |
| `ta_mtr_publishers` → `ta_cat_books` | `1 : N` | `publisher_id` (`NOT NULL`) | `ON DELETE RESTRICT` | Menghapus Publisher yang masih memiliki buku ditolak dengan **HTTP `409 Conflict`** (`ApiCode::RESOURCE_IN_USE`). |

---

## 2. Use Case Diagram

```mermaid
flowchart LR
    Guest["Guest (Unauthenticated Client)"]
    User["Authenticated User (Valid Non-Revoked JWT)"]

    subgraph Platform["Digital Book Catalog Platform API"]
        UC1["UC-01: Register Account"]
        UC2["UC-02: Login & Issue JWT"]
        UC3["UC-03: View Profile (/me)"]
        UC4["UC-04: Logout & Revoke JWT"]
        UC5["UC-05: Manage Authors (CRUD + Search/Sort)"]
        UC6["UC-06: Manage Publishers (CRUD + Search/Sort)"]
        UC7["UC-07: Manage Books (CRUD + Filter/Search/Sort)"]
    end

    Guest --> UC1
    Guest --> UC2

    User --> UC3
    User --> UC4
    User --> UC5
    User --> UC6
    User --> UC7
```

### Spesifikasi Use Case

| ID | Use Case | Aktor | Endpoint | Precondition | Alur Utama (Success) | Alur Alternatif / Error |
| --- | --- | --- | --- | --- | --- | --- |
| **UC-01** | Register Account | Guest | `POST /api/auth/register` | Email belum terdaftar | Validasi input → normalisasi email lowercase → simpan user dengan `password_hash` (bcrypt) → terbitkan JWT (`201 REGISTER_SUCCESS`). | Input tidak valid / email duplikat → `422 VALIDATION_ERROR`. |
| **UC-02** | Login & Issue JWT | Guest | `POST /api/auth/login` | Akun sudah terdaftar | Validasi input → verifikasi `email` & `password_hash` → terbitkan JWT (`200 LOGIN_SUCCESS`). | Kredensial salah → `401 INVALID_CREDENTIALS`. |
| **UC-03** | View Profile | Authenticated User | `GET /api/auth/me` | JWT valid & tidak ada di `ta_acc_revokedtokens` | Middleware `auth:api` & `token.not_revoked` lolos → kembalikan profil user (`200 OK`). | Tanpa/invalid token → `401 UNAUTHENTICATED`; token dicabut → `401 TOKEN_REVOKED`. |
| **UC-04** | Logout & Revoke JWT | Authenticated User | `POST /api/auth/logout` | JWT valid & belum dicabut | Ekstrak `jti` & `exp` JWT → simpan ke `ta_acc_revokedtokens` → kembalikan `200 LOGOUT_SUCCESS`. | Request selanjutnya dengan token sama → `401 TOKEN_REVOKED`. |
| **UC-05** | Manage Authors | Authenticated User | `GET/POST/PUT/DELETE /api/authors` | JWT valid & aktif | List (`books_count`, search, sort, pagination), detail (`books_count` + `books`), create, update, delete author. | Validasi gagal → `422`; ID tidak ada → `404`; hapus author yang masih punya buku → `409 RESOURCE_IN_USE`. |
| **UC-06** | Manage Publishers | Authenticated User | `GET/POST/PUT/DELETE /api/publishers` | JWT valid & aktif | List (`books_count`, search, sort, pagination), detail (`books_count` + `books`), create, update, delete publisher. | Validasi gagal → `422`; ID tidak ada → `404`; hapus publisher yang masih punya buku → `409 RESOURCE_IN_USE`. |
| **UC-07** | Manage Books | Authenticated User | `GET/POST/PUT/DELETE /api/books` | JWT valid & aktif; `author_id` & `publisher_id` tersedia | List dengan eager-load `author` & `publisher` (tanpa N+1), filter `author_id`/`publisher_id`, search `title`/`isbn`, sort, pagination, create, show, update, delete. | FK tidak ditemukan / ISBN duplikat / tahun tidak valid → `422`; ID tidak ada → `404`. |

---

## 3. Alur Request & Arsitektur (KISS)

### Sequence Flow: Autentikasi, Token Revocation, dan Proteksi `409 Conflict`

```mermaid
sequenceDiagram
    actor Client as Frontend / Swagger UI
    participant MW as ApiHeaders + auth:api + EnsureTokenNotRevoked
    participant Ctrl as API Controller + FormRequest
    participant Svc as Service (AuthService / BaseCrudService)
    participant DB as MySQL (ta_* tables)

    Client->>MW: POST /api/auth/login (email, password)
    MW->>Ctrl: Validate LoginRequest
    Ctrl->>Svc: AuthService::login()
    Svc->>DB: SELECT ta_acc_users WHERE email = ?
    DB-->>Svc: User (verify password_hash)
    Svc-->>Client: 200 LOGIN_SUCCESS + JWT (jti, exp)

    Client->>MW: GET /api/books (Authorization: Bearer JWT)
    MW->>DB: Check ta_acc_revokedtokens WHERE token_jti = jti
    DB-->>MW: Not revoked
    MW->>Ctrl: Validate ListBookRequest
    Ctrl->>Svc: BookService::list() (eager load author & publisher)
    Svc->>DB: 4 constant queries (COUNT, books, authors, publishers)
    DB-->>Client: 200 OK (paginated data + meta)

    Client->>MW: DELETE /api/authors/{id}
    MW->>Ctrl: AuthorController::destroy()
    Ctrl->>Svc: AuthorService::delete()
    Svc->>DB: Check ta_cat_books WHERE author_id = ?
    alt Masih memiliki buku
        Svc-->>Client: 409 Conflict (RESOURCE_IN_USE)
    else Tidak memiliki buku
        Svc->>DB: DELETE FROM ta_mtr_authors WHERE id = ?
        Svc-->>Client: 200 OK
    end

    Client->>MW: POST /api/auth/logout
    MW->>Svc: AuthService::logout()
    Svc->>DB: INSERT INTO ta_acc_revokedtokens (user_id, token_jti, expires_at)
    Svc-->>Client: 200 LOGOUT_SUCCESS

    Client->>MW: GET /api/auth/me (menggunakan JWT yang sama)
    MW->>DB: Check ta_acc_revokedtokens WHERE token_jti = jti
    DB-->>MW: Found (revoked)
    MW-->>Client: 401 Unauthorized (TOKEN_REVOKED)
```

### Struktur Layer KISS

```text
HTTP Request
  └── ApiHeaders (force Accept: application/json + security & cache headers)
        └── auth:api + EnsureTokenNotRevoked (khusus route terproteksi)
              └── FormRequest (rules + custom messages, tidak ada validasi di Controller)
                    └── Controller (thin controller + ApiResponse trait + #[OA\...] Swagger)
                          └── Service (BaseCrudService / AuthService)
                                └── Eloquent Model (ta_* tables)
                                      └── JsonResource -> Unified JSON Envelope
```
