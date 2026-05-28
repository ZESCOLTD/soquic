<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\User;
use Database\Seeders\DemoLoanDataSeeder;
use Database\Seeders\FundSeeder;
use Database\Seeders\HelpTipSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([UserSeeder::class, FundSeeder::class, HelpTipSeeder::class, DemoLoanDataSeeder::class]);
        $this->admin = User::where('email', 'admin@example.com')->first();
        $this->employee = User::find(1);
    }

    /** @test */
    public function every_employee_web_page_loads()
    {
        $this->withoutExceptionHandling();

        $routes = [
            'loans.dashboard',
            'loans.contribute',
            'loans.apply',
            'loans.buyout',
            'loans.my',
            'loans.repay',
            'profile',
        ];

        foreach ($routes as $name) {
            $this->actingAs($this->employee)
                 ->get(route($name))
                 ->assertSuccessful();
        }
    }

    /** @test */
    public function every_admin_web_page_loads()
    {
        $this->withoutExceptionHandling();

        $routes = ['loans.admin.fund', 'loans.admin.applications', 'loans.admin.all'];
        foreach ($routes as $name) {
            $this->actingAs($this->admin)
                 ->get(route($name))
                 ->assertSuccessful();
        }
    }

    /** @test */
    public function employee_admin_routes_are_forbidden_for_non_admins()
    {
        $this->actingAs($this->employee)
             ->get(route('loans.admin.fund'))
             ->assertForbidden();
    }

    /** @test */
    public function api_auth_login_and_me_work()
    {
        $login = $this->postJson('/api/auth/login', [
            'email' => 'receiver@example.com',
            'password' => 'password',
        ])->assertOk()->json();

        $this->assertArrayHasKey('token', $login);

        $this->withHeader('Authorization', 'Bearer ' . $login['token'])
             ->getJson('/api/auth/me')
             ->assertOk()
             ->assertJsonPath('user.email', 'receiver@example.com');
    }

    /** @test */
    public function api_login_rejects_bad_credentials()
    {
        $this->postJson('/api/auth/login', [
            'email' => 'receiver@example.com',
            'password' => 'wrong',
        ])->assertStatus(401);
    }

    /** @test */
    public function api_register_creates_user_and_returns_token()
    {
        $resp = $this->postJson('/api/auth/register', [
            'name' => 'New Person',
            'email' => 'new@example.com',
            'password' => 'password1',
            'password_confirmation' => 'password1',
        ])->assertCreated()->json();

        $this->assertArrayHasKey('token', $resp);
        $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
    }

    /** @test */
    public function employee_api_endpoints_work()
    {
        $this->actingAs($this->employee, 'sanctum');

        $this->getJson('/api/fund')->assertOk()->assertJsonStructure(['fund', 'my_contribution_balance', 'my_max_loan']);
        $this->getJson('/api/contributions')->assertOk();
        $this->getJson('/api/loans')->assertOk()->assertJsonStructure(['data']);

        // Contribute
        $this->postJson('/api/contributions', ['amount' => 50, 'type' => 'voluntary', 'note' => 'API test'])
             ->assertCreated();

        // Repay against the demo active loan
        $loan = $this->employee->loans()->whereIn('status', ['active', 'disbursed'])->first();
        $this->assertNotNull($loan, 'Demo seeder should leave an active loan for user 1.');
        $this->postJson("/api/loans/{$loan->id}/repayments", ['amount' => 10])
             ->assertCreated();

        $this->getJson("/api/loans/{$loan->id}")
             ->assertOk()
             ->assertJsonPath('data.id', $loan->id);
    }

    /** @test */
    public function admin_api_endpoints_work_and_block_non_admins()
    {
        // Employee blocked
        $this->actingAs($this->employee, 'sanctum')
             ->getJson('/api/admin/fund')
             ->assertForbidden();

        // Admin allowed
        $this->actingAs($this->admin, 'sanctum');
        $this->getJson('/api/admin/fund')->assertOk()->assertJsonStructure(['fund', 'stats']);
        $this->getJson('/api/admin/loans')->assertOk();
        $this->getJson('/api/admin/applications')->assertOk()->assertJsonStructure(['pending', 'approved']);

        // Approve + disburse the seeded pending loan
        $pending = Loan::where('status', 'pending')->first();
        $this->assertNotNull($pending, 'Demo seeder should leave a pending loan.');
        $this->postJson("/api/admin/loans/{$pending->id}/approve", ['note' => 'OK'])->assertOk();
        $this->postJson("/api/admin/loans/{$pending->id}/disburse")->assertOk();
    }

    /** @test */
    public function api_validates_apply_for_loan_input()
    {
        $this->actingAs($this->employee, 'sanctum')
             ->postJson('/api/loans', ['principal' => -5, 'term_months' => 0])
             ->assertStatus(422);
    }

    /** @test */
    public function unauthenticated_api_requests_are_rejected()
    {
        $this->getJson('/api/fund')->assertUnauthorized();
        $this->getJson('/api/loans')->assertUnauthorized();
    }
}
