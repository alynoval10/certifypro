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
        Schema::table('school_settings', function (Blueprint $table): void {
            $table->string('rank_certificate_academic_year', 9)->nullable();
            $table->string('rank_certificate_semester', 20)->nullable();
        });

        Schema::table('rank_certificates', function (Blueprint $table): void {
            $table->string('semester', 20)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rank_certificates', function (Blueprint $table): void {
            $table->dropColumn('semester');
        });

        Schema::table('school_settings', function (Blueprint $table): void {
            $table->dropColumn(['rank_certificate_academic_year', 'rank_certificate_semester']);
        });
    }
};
