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
        Schema::create('rank_certificates', function (Blueprint $table) {
            $table->id();
            $table->string('certificate_number')->nullable()->unique();
            $table->string('student_name');
            $table->string('student_number', 30);
            $table->string('birth_place', 100);
            $table->date('birth_date');
            $table->string('class_name', 50);
            $table->unsignedSmallInteger('rank');
            $table->string('principal_name')->nullable();
            $table->string('principal_nip', 30)->nullable();
            $table->string('signature_text')->nullable();
            $table->date('issued_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rank_certificates');
    }
};
