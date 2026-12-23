<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Internship extends Model
{
    public static function syncStatusesFromDate(): void
    {
        DB::table('internships')->whereDate('end_date', '<', today())->where('status', '!=', 'completed')->update(['status' => 'completed']);
        DB::table('internships')->whereDate('end_date', '>=', today())->where('status', '!=', 'ongoing')->update(['status' => 'ongoing']);
    }

    protected $fillable = [
        'student_id',
        'student_class_at_placement',
        'student_major_at_placement',
        'monitoring_date',
        'duration_months',
        'company_id',
        'academic_year',
        'academic_year_id',
        'semester',
        'department',
        'mentor_name',
        'school_supervisor',
        'school_supervisor_id',
        'start_date',
        'end_date',
        'score',
        'final_note',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'monitoring_date' => 'date',
            'duration_months' => 'integer',
            'score' => 'decimal:2',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolSupervisor(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'school_supervisor_id');
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(InternshipScore::class);
    }

    public function recalculateFinalScore(): void
    {
        $componentNames = array_keys(ScoreComponent::rubricDescriptions());
        $components = ScoreComponent::query()->where('is_active', true)->whereIn('name', $componentNames)->get();
        $scores = $this->scores()->with('component')->whereIn('score_component_id', $components->pluck('id'))->whereNotNull('score')->get();

        if ($components->count() !== count($componentNames) || $scores->count() !== $components->count()) {
            $this->update(['score' => null]);

            return;
        }

        $weightedTotal = $scores->sum(function (InternshipScore $score): float {
            $maximum = (float) $score->component->max_score;

            return $maximum > 0
                ? ((float) $score->score / $maximum * 100) * (float) $score->component->weight
                : 0;
        });
        $weightTotal = $components->sum(fn (ScoreComponent $component): float => (float) $component->weight);

        if ($weightTotal <= 0) {
            $this->update(['score' => null]);

            return;
        }

        $this->update(['score' => round($weightedTotal / $weightTotal, 2)]);
    }
}
