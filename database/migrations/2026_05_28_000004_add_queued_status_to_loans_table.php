<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL: extend the enum to include 'queued'. Raw SQL because Laravel's
        // Schema doesn't support modifying enums without doctrine/dbal.
        DB::statement("ALTER TABLE loans MODIFY status ENUM(
            'pending', 'approved', 'queued', 'rejected', 'disbursed', 'active', 'closed', 'defaulted'
        ) NOT NULL DEFAULT 'pending'");

        Schema::table('loans', function (Blueprint $table) {
            $table->timestamp('queued_at')->nullable()->after('disbursed_at');
            $table->string('queue_reason', 255)->nullable()->after('queued_at');
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn(['queued_at', 'queue_reason']);
        });

        DB::statement("ALTER TABLE loans MODIFY status ENUM(
            'pending', 'approved', 'rejected', 'disbursed', 'active', 'closed', 'defaulted'
        ) NOT NULL DEFAULT 'pending'");
    }
};
