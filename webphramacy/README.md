# PharmaCare Pharmacy Management

This workspace contains the existing MediCare dashboard and the requested separated application layout:

- `pharma-backend/` — Java 25 (LTS), Spring Boot 3.5, PostgreSQL, Flyway, Redis configuration, Spring Security and JWT.
- `pharma-frontend/` — PHP frontend configuration, session-backed API client, public entry points, shared templates and Tailwind build setup.
- `assets/` and `index.php` — existing dashboard kept in place for backwards compatibility.

## Backend

Requirements: JDK 25 (LTS), Maven 3.9+, PostgreSQL, and Redis.

### Create the PostgreSQL database

Open PowerShell in `webphramacy/pharma-backend` and create the database role and database using a PostgreSQL superuser:

```powershell
psql -U postgres -f .\database\create_database.sql
```

The script securely prompts for the `pharmacare` user's password, creates the role/database if missing, and updates the role password if it already exists. If you use the default local password configured in `application.yml`, enter `pharmacare`; for anything beyond local development, choose a strong password and provide it using `DATABASE_PASSWORD`.

On first API startup, Flyway automatically creates the tables and inserts the demo catalog/accounts:

- `users` stores customer, staff, and admin account details.
- `roles` and `user_roles` store role assignments (`CUSTOMER`, `SALES_STAFF`, `ADMIN`, plus existing pharmacy/warehouse roles).
- `medicines` stores product details and `batches` stores stock/expiry by lot.

The schema and seed data are defined in `src/main/resources/db/migration/V1__init_schema.sql` through `V4__email_login_and_demo_catalog.sql`. Do not run those Flyway migration files manually.

Set environment variables before starting the API if you use credentials other than the local defaults:

```powershell
$env:DATABASE_URL = "jdbc:postgresql://localhost:5432/pharmacare"
$env:DATABASE_USERNAME = "pharmacare"
$env:DATABASE_PASSWORD = "<the-password-entered-for-the-database-role>"
$env:JWT_SECRET = "<base64-encoded-random-secret-of-at-least-32-bytes>"
$env:APP_ENCRYPTION_MASTER_KEY = "<base64-encoded-random-32-byte-key>"
```

Generate a local JWT signing secret with:

```powershell
 $bytes = [byte[]]::new(32)
 [Security.Cryptography.RandomNumberGenerator]::Fill($bytes)
 [Convert]::ToBase64String($bytes)
```

Then start the API from `pharma-backend/`; Flyway will create the application tables on startup:

```powershell
mvn spring-boot:run
```

Generate both secrets using a cryptographically secure random generator, and retain the same `APP_ENCRYPTION_MASTER_KEY` between restarts; changing or losing it makes previously encrypted prescription data unreadable. Keep secrets out of source control.

Flyway creates the initial schema on startup. Swagger UI is available at `/swagger-ui.html`.

Implemented API examples:

- `GET /api/medicines/barcode/{barcode}` and `POST /api/medicines/barcode/scan`
- `GET /api/inventory/batches` (FEFO ordered)
- `GET /api/inventory/medicines/{medicineId}/batches`
- `POST /api/inventory/receipts`
- `POST /api/pos/orders` (creates the order, allocates batches FEFO, and decrements inventory in one transaction)

The JWT bearer filter validates signed access tokens. Demo catalog rows are inserted by Flyway and are for local development only. SMS delivery, refresh-token persistence, payment-provider settlement, prescription object storage, and reminder notifications need provider-specific configuration and are not represented as working integrations yet. POS checkout requires an authenticated SALES_STAFF, PHARMACIST, or ADMIN JWT. Do not deploy this starter until those flows and operational secrets are configured.

## Registration and warehouse management

- Public registration at `POST /api/auth/register` creates CUSTOMER accounts only; the server rejects requests that try to select another role. Phone numbers are validated as Vietnamese mobile numbers, unique in the database, and passwords are stored using BCrypt.
- An Admin creates active sales accounts at `POST /api/admin/staff`. The request has no role field; the endpoint assigns `SALES_STAFF` server-side and requires an ADMIN JWT.
- Admins list, edit, lock/unlock, and delete accounts through `/api/admin/users`; editing is `PUT /api/admin/users/{id}`, status changes use `PATCH /api/admin/users/{id}/status`, and deletion uses `DELETE /api/admin/users/{id}`. Accounts with related records cannot be deleted until those references are resolved.
- `POST /api/auth/login` returns a JWT with role codes. The API restricts `/api/admin/**` to ADMIN, `/api/pos/**` to SALES_STAFF/PHARMACIST/ADMIN, and reminder access to the authenticated customer's own account.
- An Admin can list/create warehouses at `GET/POST /api/admin/warehouses`, search active approved pharmacists at `GET /api/admin/pharmacists?phone=...`, and assign/replace a manager at `PUT /api/admin/warehouses/{id}/manager` with `{"phone":"0912345678"}`.
- A manager can view only their assigned warehouse at `GET /api/warehouses/mine` and `GET /api/warehouses/{id}/inventory`. They can configure minimum stock thresholds, review pending receipt/issue/disposal requests, and see near-expiry or low-stock alerts.
- Create an operation request with `POST /api/warehouses/{id}/inventory-requests`; use type `RECEIPT` with medicine/batch/expiry details, or `ISSUE`/`DISPOSAL` with a `batchId`. The assigned pharmacist approves/rejects it with `PUT /api/warehouses/{id}/inventory-requests/{requestId}`. Stock is changed only after approval; expired batches cannot be issued and only expired batches can be disposed.

For local OTP testing only, set `APP_AUTH_EXPOSE_OTP=true`; the API then returns a development OTP. The default is disabled. Connect a real SMS provider before using OTP sign-in outside local development. To bootstrap the first Admin, promote a trusted, verified account directly in the database; never expose an Admin role in public registration.

Example bootstrap SQL (replace the phone with a trusted, already registered account):

```sql
UPDATE users SET status = 'ACTIVE' WHERE phone = '0912345678';
INSERT INTO user_roles (user_id, role_id)
SELECT u.id, r.id FROM users u CROSS JOIN roles r
WHERE u.phone = '0912345678' AND r.code = 'ADMIN'
ON CONFLICT DO NOTHING;
```

## PHP frontend

The existing frontend is plain PHP (not a Laravel application). Use `pharma-frontend/public` as the PHP document root. Configure `BACKEND_API_URL` to the Spring API URL. PHP cURL is required by `config/api_client.php`; PHP keeps the JWT and roles in an HttpOnly, SameSite session and forwards authorized requests to Spring.

- `public/login.php` and the dashboard login form call the PHP BFF, which stores the API token and routes ADMIN to `public/admin/dashboard.php`, SALES_STAFF to `public/pos/dashboard.php`, and CUSTOMER to the store homepage.
- `public/register.php` and the public signup form always send CUSTOMER registration. Staff accounts are created in the Admin dashboard with `public/admin/staff.php`; the matching API endpoint remains the authorization boundary.
- Role guards protect the PHP Admin, POS, inventory, reports, prescription, and reminder entry points. The Java API must remain the source of authorization truth; hiding or showing frontend controls is not a security boundary.

Tailwind assets can be built from `pharma-frontend/`:

```powershell
Set-Location .\pharma-frontend
npm install
npm run build:css
```

For the separated PHP frontend, start the server from the project root:

```powershell
php -S localhost:8000 -t .\pharma-frontend\public
```

The existing styled MediCare dashboard remains available from the workspace root with:

```powershell
php -S localhost:8000 -t .
```

The new public entry points keep navigation URLs available. The operational dashboard still uses sample data until its screens are switched to authenticated API-backed rendering.
