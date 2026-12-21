<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RankCertificate extends Model
{
    protected $fillable = [
        'certificate_number',
        'student_name',
        'student_number',
        'class_name',
        'academic_year',
        'semester',
        'verification_code',
        'rank',
        'principal_name',
        'principal_nip',
        'signature_text',
        'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
        ];
    }
}
