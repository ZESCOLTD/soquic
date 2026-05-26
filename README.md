# SoQuic — Employee Revolving-Fund Loan Management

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

### Default logins (password = `password`)

| Email | Role |
|---|---|
| `admin@example.com` | Fund Admin |
| `receiver@example.com` | Employee (has demo contributions + active loan) |
| `angel@example.com` | Employee |

## What's inside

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

## Documentation

- [docs/setup.md](docs/setup.md) — install, env, useful commands
- [docs/loan-manual.md](docs/loan-manual.md) — full workflow + approval procedure
- [docs/architecture.md](docs/architecture.md) — tables, models, services, invariants

## Stack

- Laravel 10, PHP 8.1+
- Livewire 3 (Bootstrap 5 via CDN)
- Laravel Fortify (auth)
- MySQL / MariaDB
- `bcmath` for money math

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT). This application code is provided as-is.
