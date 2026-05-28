<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PhrisVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Models\User;

class AuthController extends Controller
{
    public function __construct(private PhrisVerificationService $phris)
    {
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device' => 'sometimes|string',
        ]);

        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password']])) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $user = User::where('email', $data['email'])->firstOrFail();
        $token = $user->createToken($data['device'] ?? 'api')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function register(Request $request)
    {
        if ($this->phris->enabled()) {
            return $this->registerWithPhris($request);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $token = $user->createToken('api')->plainTextToken;

        return response()->json(['token' => $token, 'user' => $user], 201);
    }

    protected function registerWithPhris(Request $request)
    {
        $data = $request->validate([
            'employee_no' => 'required|string|max:50',
            'password'    => 'required|string|min:8|confirmed',
            'device'      => 'sometimes|string',
        ]);

        $attrs = $this->phris->lookup($data['employee_no']);

        if (! $attrs) {
            throw ValidationException::withMessages([
                'employee_no' => 'Employee number not found in PHRIS or is inactive.',
            ]);
        }

        if (empty($attrs['email'])) {
            throw ValidationException::withMessages([
                'employee_no' => 'No staff email on file in PHRIS for this employee number.',
            ]);
        }

        if (User::where('email', $attrs['email'])
            ->where('employee_no', '!=', $attrs['employee_no'])
            ->exists()) {
            throw ValidationException::withMessages([
                'employee_no' => 'A different account already uses the email on file for this employee.',
            ]);
        }

        $attrs['password'] = Hash::make($data['password']);

        $user = User::updateOrCreate(
            ['employee_no' => $attrs['employee_no']],
            $attrs,
        );

        $token = $user->createToken($data['device'] ?? 'api')->plainTextToken;

        return response()->json(['token' => $token, 'user' => $user], 201);
    }

    public function me(Request $request)
    {
        return response()->json([
            'user' => $request->user(),
            'contribution_balance' => $request->user()->contribution_balance,
            'is_admin' => $request->user()->isAdmin(),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out']);
    }
}
