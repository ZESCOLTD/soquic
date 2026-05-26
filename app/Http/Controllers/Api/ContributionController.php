<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LoanService;
use Illuminate\Http\Request;
use RuntimeException;
use InvalidArgumentException;

class ContributionController extends Controller
{
    public function index(Request $request)
    {
        return response()->json([
            'data' => $request->user()->contributions()->latest()->paginate(20),
        ]);
    }

    public function store(Request $request, LoanService $service)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'type' => 'sometimes|in:monthly,voluntary',
            'note' => 'sometimes|nullable|string|max:255',
        ]);

        try {
            $c = $service->contribute(
                $request->user(),
                (float) $data['amount'],
                $data['type'] ?? 'voluntary',
                $data['note'] ?? null
            );
            return response()->json(['data' => $c], 201);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function withdraw(Request $request, LoanService $service)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'note' => 'sometimes|nullable|string|max:255',
        ]);

        try {
            $c = $service->withdrawContribution($request->user(), (float) $data['amount'], $data['note'] ?? null);
            return response()->json(['data' => $c], 201);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
