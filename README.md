# Invoice Management API

REST API for invoice creation, tax calculation, and payment tracking for rental contracts. Built for a real estate management platform using Laravel 12 with a layered architecture.

## Requirements

- PHP 8.2+
- Composer
- Laravel 12
- Database: SQLite (default), MySQL, or PostgreSQL

## Installation

```bash
git clone <repository-url>
cd invoice-api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
```

For SQLite (default), ensure `database/database.sqlite` exists:

```bash
touch database/database.sqlite
```

To use MySQL or PostgreSQL, set the appropriate `DB_*` variables in `.env`.

## Running the application

```bash
php artisan serve
```

API base URL: `http://localhost:8000/api`

## Architecture

The API follows a layered structure:

| Layer | Responsibility |
|-------|----------------|
| **Form Request** | Validates and authorizes the request. No business logic. |
| **DTO** | Immutable value object carrying validated data between layers. No Eloquent or framework dependencies. |
| **Controller** | Creates DTO from request, authorizes via Policy, delegates to Service, returns API Resource. |
| **Policy** | Authorization (tenant-scoped access). |
| **Service** | Business logic, calculations, transactions. Uses DTOs and Repositories only. |
| **Repository** | Data access via Eloquent. Services depend on interfaces, not concrete classes. |
| **API Resource** | Shapes model/array data into consistent JSON. |

**Request flow:**  
HTTP Request → Form Request (validate) → Controller (DTO, authorize) → Service → Repository → API Resource → Response

### Domain models

- **Contract** – Rental contract (tenant, unit, customer, rent, dates, status).
- **Invoice** – Invoice for a contract; auto-generated number, subtotal, tax, total, status, due date.
- **Payment** – Payment against an invoice (amount, method, reference, paid_at).

Multi-tenancy is enforced via `tenant_id` on users, contracts, and invoices. A global scope restricts Contract and Invoice queries to the authenticated user’s tenant.

### Tax calculation

Tax uses the Strategy pattern. Implementations (e.g. VAT 15%, Municipal Fee 2.5%) implement `TaxCalculatorInterface` and are registered in the container. New tax types can be added by creating a new calculator class and registering it in the service provider.

## Authentication

The API uses **Laravel Sanctum** for token-based authentication.

1. **Login** – `POST /api/login` with `email` and `password`. Returns a `token` and `user` object.
2. **Authenticated requests** – Send the token in the header:  
   `Authorization: Bearer <token>`

All endpoints except `POST /api/login` require authentication.

## API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| `POST` | `/api/login` | Authenticate and receive a token. |
| `POST` | `/api/contracts/{contract}/invoices` | Create an invoice for a contract. |
| `GET`  | `/api/contracts/{contract}/invoices` | List invoices for a contract (optional filters: status, date_from, date_to, paginate). |
| `GET`  | `/api/contracts/{contract}/summary` | Financial summary for a contract. |
| `GET`  | `/api/invoices/{invoice}` | Get a single invoice (with contract and payments when loaded). |
| `POST` | `/api/invoices/{invoice}/payments` | Record a payment against an invoice. |

Contract and invoice IDs in the URL are resolved with tenant scope: only resources belonging to the authenticated user’s tenant are accessible (others return 404).

### Example requests

**Create invoice**

```http
POST /api/contracts/1/invoices
Authorization: Bearer <token>
Content-Type: application/json

{
  "due_date": "2026-03-15"
}
```

**Record payment**

```http
POST /api/invoices/1/payments
Authorization: Bearer <token>
Content-Type: application/json

{
  "amount": 500,
  "payment_method": "bank_transfer",
  "reference_number": "REF-12345678"
}
```

`payment_method` must be one of: `cash`, `bank_transfer`, `credit_card`.

## Business rules

- Invoice numbers are auto-generated: `INV-{TENANT_ID}-{YYYYMM}-{SEQUENCE}` (e.g. `INV-001-202602-0001`).
- Invoices can only be created for contracts with status `active`.
- Payment amount cannot exceed the invoice’s remaining balance.
- When payments cover the full total, invoice status becomes `paid` and `paid_at` is set.
- Partial payments set status to `partially_paid`.
- Cancelled invoices cannot receive payments.

## Error handling

API errors return JSON with a `message` field. Validation errors also include an `errors` object keyed by field.

| Status | Meaning |
|--------|---------|
| `200` | Success. |
| `201` | Created. |
| `401` | Unauthenticated (missing or invalid token). |
| `403` | Forbidden (policy denied). |
| `404` | Resource not found (e.g. wrong tenant or invalid id). |
| `409` | Conflict (e.g. duplicate invoice number). |
| `422` | Validation or business rule error (e.g. contract not active, amount exceeds balance). |
| `500` | Unexpected server error (details hidden when `APP_DEBUG=false`). |

## Testing

A Postman collection and testing guide are provided:

- **Collection:** `postman/Invoice-API.postman_collection.json`

Import the collection, set `base_url` (e.g. `http://localhost:8000`), run **Login** to obtain a token (the collection script stores it in the `token` variable), then call the other endpoints.

### Seeded data

After `php artisan db:seed`:

- User: `test@example.com` / `password`
- Tenant ID: `1`
- One active contract (ID: `1`), Unit 101, rent 1500.00

## Project structure

```
app/
├── Contracts/           # Repository interfaces
├── DTOs/                # CreateInvoiceDTO, RecordPaymentDTO
├── Enums/               # ContractStatus, InvoiceStatus, PaymentMethod
├── Exceptions/          # ContractNotActiveException, InsufficientBalanceException
├── Http/
│   ├── Controllers/    # AuthController, InvoiceController
│   ├── Requests/       # Form requests (StoreInvoice, StorePayment, ListInvoices, Login)
│   └── Resources/      # InvoiceResource, PaymentResource, ContractSummaryResource, ContractResource
├── Models/             # Contract, Invoice, Payment, User (+ Scopes)
├── Policies/           # InvoicePolicy, ContractPolicy
├── Repositories/       # Eloquent implementations
├── Services/           # InvoiceService
└── Tax/                # TaxCalculatorInterface, VAT, MunicipalFee, TaxService
```

## License

MIT.
