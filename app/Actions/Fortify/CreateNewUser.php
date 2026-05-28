<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Services\PhrisVerificationService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(private PhrisVerificationService $phris)
    {
    }

    public function create(array $input): User
    {
        if ($this->phris->enabled()) {
            return $this->createFromPhris($input);
        }

        return $this->createStandard($input);
    }

    protected function createStandard(array $input): User
    {
        Validator::make($input, [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
        ])->validate();

        return User::create([
            'name'     => $input['name'],
            'email'    => $input['email'],
            'password' => Hash::make($input['password']),
        ]);
    }

    protected function createFromPhris(array $input): User
    {
        Validator::make($input, [
            'employee_no' => ['required', 'string', 'max:50'],
            'password'    => $this->passwordRules(),
        ])->validate();

        $attrs = $this->phris->lookup($input['employee_no']);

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

        $attrs['password'] = Hash::make($input['password']);

        return User::updateOrCreate(
            ['employee_no' => $attrs['employee_no']],
            $attrs,
        );
    }
}
