<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class LoanController extends Controller
{
    public function index(Request $request)
    {
        return response()->json([
            'data' => $request->user()->loans()->with('repayments')->latest()->get(),
        ]);
    }

    public function show(Request $request, Loan $loan)
    {
        abort_unless($loan->user_id === $request->user()->id || $request->user()->isAdmin(), 403);

        return response()->json([
            'data' => $loan->load('repayments', 'user'),
            'outstanding' => $loan->outstandingTotal(),
        ]);
    }

    public function store(Request $request, LoanService $service)
    {
        $data = $request->validate([
            'principal' => 'required|numeric|min:1',
            'term_months' => 'required|integer|min:1',
            'purpose' => 'sometimes|nullable|string|max:500',
        ]);

        try {
            $loan = $service->applyForLoan(
                $request->user(),
                (float) $data['principal'],
                (int) $data['term_months'],
                $data['purpose'] ?? null
            );
            return response()->json(['data' => $loan], 201);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function buyout(Request $request, LoanService $service)
    {
        $data = $request->validate([
            'external_lender'         => 'required|string|max:120',
            'external_account_number' => 'required|string|max:60',
            'external_balance'        => 'required|numeric|min:1',
            'external_rate'           => 'sometimes|nullable|numeric|min:0|max:100',
            'term_months'             => 'required|integer|min:1',
            'settlement_letter_path'  => 'sometimes|nullable|string|max:255',
        ]);

        try {
            $loan = $service->applyForBuyout($request->user(), $data);
            return response()->json(['data' => $loan], 201);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function repay(Request $request, Loan $loan, LoanService $service)
    {
        abort_unless($loan->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'note' => 'sometimes|nullable|string|max:255',
        ]);

        try {
            $result = $service->recordRepayment($loan, (float) $data['amount'], $data['note'] ?? null);
            return response()->json([
                'data' => $loan->refresh()->load('repayments'),
                'result' => $result,
            ], 201);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
