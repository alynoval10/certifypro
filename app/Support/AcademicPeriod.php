<?php

namespace App\Support;

use App\Models\AcademicYear;

class AcademicPeriod
{
    public static function yearId(): ?int
    {
        $yearId = session('academic_period.year_id');

        return $yearId ? (int) $yearId : AcademicYear::active()?->id;
    }

    public static function yearName(): ?string
    {
        return session('academic_period.year_name')
            ?? AcademicYear::query()->find(self::yearId())?->name;
    }

    public static function semester(): string
    {
        return session('academic_period.semester', 'Ganjil');
    }

    /** @return array{year_id: int, year_name: string, semester: string} */
    public static function current(): array
    {
        return [
            'year_id' => self::yearId() ?? 0,
            'year_name' => self::yearName() ?? '',
            'semester' => self::semester(),
        ];
    }
}
