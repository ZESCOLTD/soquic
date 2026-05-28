# Staff Loan Portal — Employee Revolving-Fund Loan Management

A Laravel 10 + Livewire 3 application for managing a **company revolving loan fund**: employees contribute monthly, the pooled contributions become a lending pool, employees borrow from it, and repayments (principal + interest) flow back into the same pool to fund future loans.

## Quick start

```powershell
cp .env.example .env
composer install
php artisan key:generate
# configure DB in .env, then:
php artisan migrate:fresh --seed
php artisan serve
```

Visit http://127.0.0.1:8000.

### Databases

| Purpose | Default name | Configured in |
|---|---|---|
| Development / running app | `staff_loan_portal` | `.env` (`DB_DATABASE`) |
| Automated tests (`php artisan test`) | `staff_loan_portal_testing` | `phpunit.xml` (`DB_DATABASE` override) |

Create both before first use:

```powershell
mysql -u root -e "CREATE DATABASE IF NOT EXISTS staff_loan_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "CREATE DATABASE IF NOT EXISTS staff_loan_portal_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

The test DB is intentionally separate so `RefreshDatabase` won't wipe dev data.

### Default logins (password = `password`)

| Email | Role |
|---|---|
| `super@example.com` | Super User (`is_super` + `is_admin`) — full access incl. managing admins |
| `admin@example.com` | Fund Admin |
| `receiver@example.com` | Employee (has demo contributions + active loan) |
| `angel@example.com` | Employee |

## What's inside

### Web (Livewire)

| Route | Who | Purpose |
|---|---|---|
| `/loans` | Employee | Dashboard — your contributions, max borrowable, active loan summary |
| `/loans/contribute` | Employee | Make a monthly or voluntary contribution |
| `/loans/apply` | Employee | Apply for a loan (with live amortization preview) |
| `/loans/my` | Employee | All your loans + per-installment schedule |
| `/loans/repay` | Employee | Pay any amount toward an active loan |
| `/loans/admin` | Admin | Fund KPIs and recent activity |
| `/loans/admin/applications` | Admin | Approve / reject pending, disburse approved |
| `/loans/admin/all` | Admin | Searchable, filterable, paginated loans list |

Every page shows a contextual hint banner pulled from the `help_tips` table — edit a row to change the on-screen guidance without redeploying.

### REST API (Sanctum token)

All employee + admin actions are also exposed under `/api` for native/mobile clients.

| Method & route | Who | Purpose |
|---|---|---|
| `POST /api/auth/login` | Public | Returns bearer token |
| `POST /api/auth/register` | Public | Register (PHRIS-aware when enabled) |
| `POST /api/auth/logout` | Auth | Revoke current token |
| `GET  /api/auth/me` | Auth | Current user profile |
| `GET  /api/fund` | Auth | Fund snapshot |
| `GET  /api/contributions` | Employee | List own contributions |
| `POST /api/contributions` | Employee | Make a contribution |
| `POST /api/contributions/withdraw` | Employee | Withdraw eligible contributions |
| `GET  /api/loans` | Employee | List own loans |
| `GET  /api/loans/{loan}` | Employee | Loan detail + schedule |
| `POST /api/loans` | Employee | Apply for a loan |
| `POST /api/loans/{loan}/repayments` | Employee | Record a repayment |
| `GET  /api/admin/fund` | Admin | Fund KPIs |
| `GET  /api/admin/loans` | Admin | All loans |
| `GET  /api/admin/applications` | Admin | Pending applications |
| `POST /api/admin/loans/{loan}/approve` | Admin | Approve |
| `POST /api/admin/loans/{loan}/reject` | Admin | Reject |
| `POST /api/admin/loans/{loan}/disburse` | Admin | Disburse |

Send the token as `Authorization: Bearer <token>`.

### PHRIS (HRIS) integration — optional

The app can verify staff against the company HRIS (`ipa_phris_view` Oracle view) at registration time. When enabled, users register with their **employee number** instead of name + email, and the app pulls firstname / lastname / NRC / DOB / mobile / business unit / cost centre / directorate / division / station / grade / job title from PHRIS and stores them locally.

Enable in `.env`:

```env
PHRIS_VERIFICATION=true
PHRIS_ACTIVE_STATUS=ACT
PHRIS_STRIP_EMAIL=@zesco.co.zm

PHRIS_DB_HOST=...
PHRIS_DB_PORT=1521
PHRIS_DB_SERVICE_NAME=ISDPROD
PHRIS_DB_USERNAME=...
PHRIS_DB_PASSWORD=...
```

Connection config lives in `config/oracle.php` (auto-merged by `yajra/laravel-oci8`).

Bulk-sync staff into the local users table by grade:

```powershell
php artisan employees:load --grades=ML0,ML1,ML2
```

When `PHRIS_VERIFICATION=false` (default), the app uses the legacy name + email registration form and the API mirrors that.

## Tests

```powershell
php artisan test --filter=SmokeTest
```

10 smoke tests cover every employee + admin web page, every API endpoint, and authorization guards.

## Documentation

- [docs/setup.md](docs/setup.md) — install, env, useful commands
- [docs/loan-manual.md](docs/loan-manual.md) — full workflow + approval procedure
- [docs/architecture.md](docs/architecture.md) — tables, models, services, invariants

## Stack

- Laravel 10, PHP 8.1+
- Livewire 3 (Bootstrap 5 via CDN)
- Laravel Fortify (web auth) + Laravel Sanctum (API tokens)
- MySQL / MariaDB (app) + Oracle via `yajra/laravel-oci8` (optional PHRIS)
- `bcmath` for money math

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT). This application code is provided as-is.
