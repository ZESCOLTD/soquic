# Architecture

## Tables

| Table | Purpose |
|---|---|
| `users` | Auth + employee profile (`is_admin`, `employee_no`, `monthly_salary`) |
| `funds` | Singleton revolving fund (policy + running totals) |
| `contributions` | Per-employee contribution ledger with running `member_balance_after` |
| `loans` | Loan applications + lifecycle |
| `loan_repayments` | Amortization schedule + paid amounts per installment |
| `help_tips` | DB-driven in-app hints, keyed by page slug |

## Models

- [`Fund`](../app/Models/Fund.php) — `Fund::primary()` returns the singleton row
- [`Contribution`](../app/Models/Contribution.php) — auto-stamps a `CN-XXXX` reference
- [`Loan`](../app/Models/Loan.php) — auto-stamps `LN-XXXX`, `outstandingTotal()` helper
- [`LoanRepayment`](../app/Models/LoanRepayment.php)
- [`HelpTip`](../app/Models/HelpTip.php) — `HelpTip::for($page)`

## Services

[`LoanService`](../app/Services/LoanService.php) is the only thing that should move money:

| Method | Notes |
|---|---|
| `contribute(User, amount, type, note)` | Adds to fund + member balance |
| `withdrawContribution(User, amount, note)` | Blocked if member has an active loan |
| `applyForLoan(User, principal, termMonths, purpose)` | Enforces caps; creates `pending` loan |
| `approveLoan(Loan, admin, note)` | `pending → approved` |
| `rejectLoan(Loan, admin, note)` | `pending → rejected` |
| `disburseLoan(Loan)` | `approved → active`, builds schedule, debits fund |
| `recordRepayment(Loan, amount, note)` | Interest-first waterfall, replenishes fund, auto-closes loan |
| `buildAmortizationSchedule(principal, rate, months, firstDue)` | Pure function, used by preview and disbursement |

## Invariants

- All money paths are inside `DB::transaction()` with `lockForUpdate()`.
- Money arithmetic uses `bcadd/bcsub/bcmul/bccomp` at 2 decimals.
- The fund's `available_balance` plus all `loans.principal_outstanding` should equal `total_contributions − (total_repaid_principal − total_interest_earned)` — invariant checked implicitly by the service.

## Loan status machine

```
pending ──approve──► approved ──disburse──► active ──fully paid──► closed
   │
   └──reject──► rejected
```

`defaulted` is reserved for future automation.

## In-app hints

Each loan page renders a `<x-help-tip page="loans.dashboard" />` Blade component which pulls the `title` + `body` from the `help_tips` row matching that page slug. Edit the row to change the hint without redeploying.
