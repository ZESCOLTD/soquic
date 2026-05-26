<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Fund;
use App\Services\LoanService;
use Illuminate\Http\Request;

class FundController extends Controller
{
    public function show(Request $request, LoanService $service)
    {
        $fund = Fund::primary();
        $balance = $service->memberContributionBalance($request->user()->id);
        $maxLoan = bcmul($balance, (string) $fund->max_multiple_of_contribution, 2);

        return response()->json([
            'fund' => $fund,
            'my_contribution_balance' => $balance,
            'my_max_loan' => $maxLoan,
        ]);
    }
}
