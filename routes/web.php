<?php

use App\Livewire\Loans\Admin\AllLoans as LoanAdminAll;
use App\Livewire\Loans\Admin\Applications as LoanAdminApps;
use App\Livewire\Loans\Admin\FundOverview as LoanAdminFund;
use App\Livewire\Loans\Apply as LoanApply;
use App\Livewire\Loans\Buyout as LoanBuyout;
use App\Livewire\Loans\Contribute as LoanContribute;
use App\Livewire\Loans\Dashboard as LoanDashboard;
use App\Livewire\Loans\MyLoans as LoanMy;
use App\Livewire\Loans\Repay as LoanRepay;
use App\Livewire\ProfileSettings;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {

    Route::get('/', LoanDashboard::class)->name('home');
    Route::get('/profile', ProfileSettings::class)->name('profile');

    // --- Loan / Revolving Fund module ---
    Route::prefix('loans')->name('loans.')->group(function () {
        Route::get('/', LoanDashboard::class)->name('dashboard');
        Route::get('/contribute', LoanContribute::class)->name('contribute');
        Route::get('/apply', LoanApply::class)->name('apply');
        Route::get('/buyout', LoanBuyout::class)->name('buyout');
        Route::get('/my', LoanMy::class)->name('my');
        Route::get('/repay', LoanRepay::class)->name('repay');

        Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('/', LoanAdminFund::class)->name('fund');
            Route::get('/applications', LoanAdminApps::class)->name('applications');
            Route::get('/all', LoanAdminAll::class)->name('all');
            Route::get('/loans/{loan}/settlement-letter', function (\App\Models\Loan $loan) {
                abort_unless($loan->settlement_letter_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($loan->settlement_letter_path), 404);
                return \Illuminate\Support\Facades\Storage::disk('local')->download($loan->settlement_letter_path, 'settlement-' . $loan->reference . '.' . pathinfo($loan->settlement_letter_path, PATHINFO_EXTENSION));
            })->name('settlement-letter');
        });
    });
});
