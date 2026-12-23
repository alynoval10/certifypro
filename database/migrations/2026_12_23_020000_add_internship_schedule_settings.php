<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('internship_duration_months')->default(5)->after('principal_nip');
        });
        Schema::table('internships', function (Blueprint $table): void {
            $table->date('monitoring_date')->nullable()->after('start_date');
            $table->unsignedTinyInteger('duration_months')->nullable()->after('monitoring_date');
        });
    }

    public function down(): void
    {
        Schema::table('internships', function (Blueprint $table): void {
            $table->dropColumn(['monitoring_date', 'duration_months']);
        });
        Schema::table('school_settings', function (Blueprint $table): void {
            $table->dropColumn('internship_duration_months');
        });
    }
};
