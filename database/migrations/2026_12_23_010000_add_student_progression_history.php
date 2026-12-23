<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('internships', function (Blueprint $table): void {
            $table->string('student_class_at_placement', 50)->nullable()->after('student_id');
            $table->string('student_major_at_placement', 120)->nullable()->after('student_class_at_placement');
        });
        DB::table('internships')->orderBy('id')->chunkById(500, function ($internships): void {
            foreach ($internships as $internship) {
                $student = DB::table('students')->where('id', $internship->student_id)->first(['class_name', 'major']);
                if ($student) {
                    DB::table('internships')->where('id', $internship->id)->update([
                        'student_class_at_placement' => $student->class_name,
                        'student_major_at_placement' => $student->major,
                    ]);
                }
            }
        });
        Schema::create('student_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('source_academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('destination_academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->string('from_class_name', 50);
            $table->string('to_class_name', 50)->nullable();
            $table->string('decision', 20);
            $table->timestamp('processed_at');
            $table->timestamps();
            $table->index(['source_academic_year_id', 'decision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_movements');
        Schema::table('internships', function (Blueprint $table): void {
            $table->dropColumn(['student_class_at_placement', 'student_major_at_placement']);
        });
    }
};
