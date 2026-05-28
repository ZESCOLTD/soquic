<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Fund;
use App\Models\Loan;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class AdminLoanController extends Controller
{
    public function fundStats()
    {
        $fund = Fund::primary();
        return response()->json([
            'fund' => $fund,
            'stats' => [
                'members' => User::count(),
                'contributors' => Contribution::distinct('user_id')->count('user_id'),
                'pending_loans' => Loan::where('status', 'pending')->count(),
                'approved_loans' => Loan::where('status', 'approved')->count(),
                'queued_loans' => Loan::where('status', 'queued')->count(),
                'active_loans' => Loan::whereIn('status', ['active', 'disbursed'])->count(),
                'closed_loans' => Loan::where('status', 'closed')->count(),
            ],
        ]);
    }

    public function index(Request $request)
    {
        $q = Loan::with('user')->latest();

        if ($status = $request->query('status')) {
            $q->where('status', $status);
        }
        if ($search = $request->query('q')) {
            $q->where(function ($w) use ($search) {
                $w->where('reference', 'like', "%{$search}%")
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('employee_no', 'like', "%{$search}%"));
            });
        }

        return response()->json(['data' => $q->paginate(25)]);
    }

    public function pending()
    {
        return response()->json([
            'pending'  => Loan::with('user')->where('status', 'pending')->latest()->get(),
            'approved' => Loan::with('user')->where('status', 'approved')->latest()->get(),
            'queued'   => Loan::with('user')->where('status', 'queued')->orderBy('queued_at')->get(),
        ]);
    }

    public function processQueue(LoanService $service)
    {
        $released = $service->processQueue();
        return response()->json([
            'released' => $released,
            'remaining_queued' => Loan::where('status', 'queued')->count(),
        ]);
    }

    public function approve(Request $request, Loan $loan, LoanService $service)
    {
        $data = $request->validate(['note' => 'sometimes|nullable|string|max:500']);
        try {
            $service->approveLoan($loan, $request->user(), $data['note'] ?? null);
            return response()->json(['data' => $loan->fresh()]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function reject(Request $request, Loan $loan, LoanService $service)
    {
        $data = $request->validate(['note' => 'sometimes|nullable|string|max:500']);
        try {
            $service->rejectLoan($loan, $request->user(), $data['note'] ?? null);
            return response()->json(['data' => $loan->fresh()]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function disburse(Loan $loan, LoanService $service)
    {
        try {
            $loan = $service->disburseLoan($loan);
            return response()->json(['data' => $loan->load('repayments')]);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
