<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->foreignId('fund_id')->constrained('funds')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('principal', 18, 2);
            $table->decimal('interest_rate', 5, 2);  // annual %
            $table->integer('term_months');
            $table->decimal('monthly_payment', 18, 2)->default(0);
            $table->decimal('total_repayable', 18, 2)->default(0);
            $table->decimal('principal_outstanding', 18, 2)->default(0);
            $table->decimal('interest_outstanding', 18, 2)->default(0);
            $table->text('purpose')->nullable();
            $table->enum('status', [
                'pending', 'approved', 'rejected', 'disbursed', 'active', 'closed', 'defaulted',
            ])->default('pending')->index();
            $table->timestamp('applied_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('decision_note')->nullable();
            $table->timestamp('disbursed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
