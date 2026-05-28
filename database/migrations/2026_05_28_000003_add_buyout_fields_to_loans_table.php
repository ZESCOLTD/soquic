<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->string('type', 20)->default('standard')->after('user_id')->index();
            $table->string('external_lender', 120)->nullable()->after('purpose');
            $table->string('external_account_number', 60)->nullable()->after('external_lender');
            $table->decimal('external_balance', 18, 2)->nullable()->after('external_account_number');
            $table->decimal('external_rate', 5, 2)->nullable()->after('external_balance');
            $table->string('settlement_letter_path', 255)->nullable()->after('external_rate');
            $table->string('external_settlement_ref', 80)->nullable()->after('settlement_letter_path');
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn([
                'type',
                'external_lender',
                'external_account_number',
                'external_balance',
                'external_rate',
                'settlement_letter_path',
                'external_settlement_ref',
            ]);
        });
    }
};
