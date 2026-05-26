<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('help_tips', function (Blueprint $table) {
            $table->id();
            $table->string('page')->unique();   // e.g. "loans.dashboard"
            $table->string('title');
            $table->text('body');
            $table->string('variant', 20)->default('info'); // bootstrap color
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('help_tips');
    }
};
