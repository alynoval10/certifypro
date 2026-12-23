<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    protected $fillable = [
        'school_name',
        'npsn',
        'address',
        'phone',
        'email',
        'principal_name',
        'principal_nip',
        'internship_duration_months',
        'certificate_signature_text',
        'rank_certificate_signature_text',
        'rank_certificate_academic_year',
        'rank_certificate_semester',
        'program_head_name',
        'program_head_nip',
        'logo_path',
    ];

    protected function casts(): array
    {
        return ['internship_duration_months' => 'integer'];
    }
}
