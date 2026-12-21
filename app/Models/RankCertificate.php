<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RankCertificate extends Model
{
    protected $fillable = [
        'certificate_number',
        'student_name',
        'student_number',
        'birth_place',
        'birth_date',
        'class_name',
        'rank',
        'principal_name',
        'principal_nip',
        'signature_text',
        'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'issued_at' => 'date',
        ];
    }
}
