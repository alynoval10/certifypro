<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentMovement extends Model
{
    protected $fillable = [
        'student_id', 'source_academic_year_id', 'destination_academic_year_id',
        'from_class_name', 'to_class_name', 'decision', 'processed_at',
    ];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function sourceAcademicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'source_academic_year_id');
    }

    public function destinationAcademicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'destination_academic_year_id');
    }
}
