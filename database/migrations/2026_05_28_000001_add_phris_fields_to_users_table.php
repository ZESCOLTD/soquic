<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('firstname')->nullable()->after('name');
            $table->string('middlename')->nullable()->after('firstname');
            $table->string('lastname')->nullable()->after('middlename');
            $table->string('nrc')->nullable()->after('lastname');
            $table->date('dob')->nullable()->after('nrc');
            $table->string('sex', 10)->nullable()->after('dob');
            $table->string('mobile_no')->nullable()->after('sex');

            $table->string('bu_code')->nullable();
            $table->string('cc_code')->nullable();
            $table->string('bu_name')->nullable();
            $table->string('cc_name')->nullable();
            $table->string('directorate')->nullable();
            $table->string('division')->nullable();
            $table->string('location')->nullable();
            $table->string('functional_section')->nullable();
            $table->string('station')->nullable();
            $table->string('position')->nullable();
            $table->string('job_code')->nullable();
            $table->string('job_title')->nullable();
            $table->string('grade')->nullable();
            $table->string('contract_type')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'firstname','middlename','lastname','nrc','dob','sex','mobile_no',
                'bu_code','cc_code','bu_name','cc_name','directorate','division',
                'location','functional_section','station','position','job_code',
                'job_title','grade','contract_type',
            ]);
        });
    }
};
