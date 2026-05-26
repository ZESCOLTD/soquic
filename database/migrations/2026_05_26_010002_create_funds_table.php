<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('funds', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('total_contributions', 18, 2)->default(0);
            $table->decimal('total_disbursed', 18, 2)->default(0);
            $table->decimal('total_repaid_principal', 18, 2)->default(0);
            $table->decimal('total_interest_earned', 18, 2)->default(0);
            $table->decimal('available_balance', 18, 2)->default(0);
            $table->decimal('default_interest_rate', 5, 2)->default(10.00); // annual %
            $table->integer('max_term_months')->default(24);
            $table->decimal('max_multiple_of_contribution', 5, 2)->default(3.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('funds');
    }
};
