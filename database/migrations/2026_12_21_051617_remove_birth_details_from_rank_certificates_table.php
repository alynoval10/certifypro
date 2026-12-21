<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('rank_certificates', function (Blueprint $table): void {
            $table->dropColumn(['birth_place', 'birth_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rank_certificates', function (Blueprint $table): void {
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
        });
    }
};
