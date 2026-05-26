# Setup Guide

## Requirements

- PHP **8.1+** (tested on 8.4)
- Composer
- MySQL / MariaDB
- Node.js (only if you want to rebuild front-end assets — the app already uses CDN Bootstrap)
- `bcmath` PHP extension (used for all money math)

## Install

```powershell
git clone <repo-url> soquic
cd soquic
copy .env.example .env
composer install
php artisan key:generate
```

Edit `.env` and set the database credentials:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=soquic
DB_USERNAME=root
DB_PASSWORD=
```

Create the database, then:

```powershell
php artisan migrate:fresh --seed
php artisan serve
```

Visit http://127.0.0.1:8000.

## Default login credentials

All passwords are `password`.

| Email | Role |
|---|---|
| `admin@example.com` | Fund Admin |
| `receiver@example.com` | Employee |
| `angel@example.com` | Employee (legacy "angel") |
| factory users (10) | Employees |

## Promote an existing user to admin

```powershell
php artisan tinker
> App\Models\User::where('email','you@example.com')->update(['is_admin' => true]);
```

## Useful commands

```powershell
php artisan migrate:fresh --seed   # full reset + sample data
php artisan view:clear             # clear compiled Blade views
php artisan route:clear
php artisan config:clear
php artisan tinker                 # interactive REPL
```

## File map

| Concern | Location |
|---|---|
| Migrations | [database/migrations](../database/migrations) |
| Seeders | [database/seeders](../database/seeders) |
| Models | [app/Models](../app/Models) |
| Business logic | [app/Services/LoanService.php](../app/Services/LoanService.php) |
| Livewire (employee) | [app/Livewire/Loans](../app/Livewire/Loans) |
| Livewire (admin) | [app/Livewire/Loans/Admin](../app/Livewire/Loans/Admin) |
| Views | [resources/views/livewire/loans](../resources/views/livewire/loans) |
| Routes | [routes/web.php](../routes/web.php) |
| Admin middleware | [app/Http/Middleware/EnsureUserIsAdmin.php](../app/Http/Middleware/EnsureUserIsAdmin.php) |
