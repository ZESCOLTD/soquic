# Loan Operations Manual

Full reference for the Employee Revolving-Fund Loan module.

## 1. Actors

| Role | How it's set | Capabilities |
|---|---|---|
| **Employee (Member)** | Any registered user | Contribute, withdraw own contributions, apply for loan, view own loans, make repayments |
| **Fund Admin / Loan Officer** | `users.is_admin = true` | Everything an employee can do **plus** approve / reject / disburse loans, view all loans and the fund overview |

Promote an admin manually:

```powershell
php artisan tinker
> App\Models\User::where('email','you@example.com')->update(['is_admin' => true]);
```

A default admin (`admin@example.com` / `password`) is also created by the seeder.

## 2. Fund policy

Single revolving fund row in `funds` (see [FundSeeder](../database/seeders/FundSeeder.php)):

| Field | Default | Meaning |
|---|---|---|
| `default_interest_rate` | 10.00 % | Annual rate applied to new loans |
| `max_term_months` | 24 | Hard cap on loan term |
| `max_multiple_of_contribution` | 3.00 | Employee may borrow up to `contributions × 3` |

Edit the `funds` row to change policy.

## 3. How the fund moves

The fund row tracks five totals that always reconcile:

```
total_contributions      ← all deposits − withdrawals
total_disbursed          ← all loan principals disbursed
total_repaid_principal   ← principal collected back
total_interest_earned    ← interest collected
available_balance        ← cash currently lendable
```

| Event | `available_balance` | Other totals |
|---|---|---|
| Employee contributes X | **+X** | `total_contributions +X` |
| Employee withdraws contribution X | **−X** | `total_contributions −X` |
| Loan of principal P disbursed | **−P** | `total_disbursed +P` |
| Repayment: principal p, interest i | **+(p+i)** | `total_repaid_principal +p`, `total_interest_earned +i` |

All movements run inside `DB::transaction()` with `lockForUpdate()` and use `bcmath` (no float drift).

## 4. Employee workflow

### 4.1 Contribute (`/loans/contribute`)
1. Pick **Monthly** or **Voluntary**.
2. Enter amount → submit.
3. Adds a `Contribution`, updates member running balance, increases fund.

### 4.2 Withdraw a contribution
- Blocked if the member has any active loan.
- Bounded by the member's contribution balance AND the fund's available liquidity.

### 4.3 Apply for a loan (`/loans/apply`)
Live amortization preview as you type. Validation:
1. Term `1 … max_term_months`.
2. Member **cannot have any pending, approved, disbursed, or active loan**.
3. `principal ≤ contribution_balance × max_multiple_of_contribution`.

On success a `Loan` row is created with `status = pending`. **No money moves.**

### 4.4 Track loans (`/loans/my`)
Expandable per-loan amortization schedule with paid / due / outstanding columns.

### 4.5 Repay (`/loans/repay`)
Payment waterfall, oldest installment first:

> interest portion → principal portion → next installment → … until payment is exhausted.

When total outstanding hits zero the loan auto-flips to `closed`.

## 5. Approval workflow (admin)

```
              ┌─── reject ────► rejected (terminal)
              │
pending ──── approve ─────► approved ──── disburse ────► active
                                                          │
                                                  full repayment
                                                          ▼
                                                       closed (terminal)
```

Pages:
- **Fund Admin** `/loans/admin` — KPIs and recent activity
- **Applications** `/loans/admin/applications` — Approve / Reject (pending) and Disburse (approved)
- **All Loans** `/loans/admin/all` — search + status filter, paginated

### Approve / Reject
Only allowed on `pending`. Sets `approved_at`, `approved_by`, `decision_note`. No funds move.

### Disburse
Only allowed on `approved`. Inside one transaction:
1. Locks the fund row.
2. Asserts `available_balance ≥ principal`.
3. Builds the amortization schedule (first due = today + 1 month).
4. Writes installments into `loan_repayments`.
5. Sets loan `monthly_payment`, `total_repayable`, `principal_outstanding`, `interest_outstanding`, `status = active`, `disbursed_at`.
6. Decrements `fund.available_balance`, increments `fund.total_disbursed`.

**Out-of-band cash transfer:** the actual cash to the employee happens via payroll or bank transfer. The disbursement here is the system-of-record event. Reference the loan's `LN-XXXX` code on the bank instruction.

## 6. Interest & schedule math

Standard equal-installment annuity:

```
M = P · r(1+r)^n / ((1+r)^n − 1)
```

Where `r = annual_rate / 12 / 100` and `n = term_months`. Per installment:

1. `interest_due = remaining_principal × r`
2. `principal_due = M − interest_due` (final installment absorbs rounding)
3. `total_due = principal_due + interest_due`

All bcmath, 2 decimals. The last installment is forced to clear the remaining principal exactly.

## 7. Safeguards

- Atomic transactions for every fund-touching method
- Pessimistic locks (`lockForUpdate`) on `Fund` and `Loan`
- One open loan at a time per employee
- No over-payment, no over-withdrawal
- `bcmath` only inside the ledger paths
- Audit trail per loan: `reference`, `applied_at`, `approved_at`, `approved_by`, `decision_note`, `disbursed_at`, `closed_at`

## 8. Admin review checklist

1. Open **Loans → Fund Admin → Applications**.
2. For each pending card review: member, principal vs. contribution balance, term, purpose.
3. Add optional decision note → **Approve** or **Reject**.
4. After approving, scroll to **Approved — ready to disburse** and click **Disburse**.
5. Hand over cash out-of-band, referencing the loan's `LN-XXXX` code.
