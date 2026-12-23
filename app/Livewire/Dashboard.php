<?php

namespace App\Livewire;

use App\Models\AcademicYear;
use App\Models\Certificate;
use App\Models\Company;
use App\Models\Internship;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Support\AcademicPeriod;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Dashboard extends Component
{
    public string $academicYearId = '';

    public string $semester = 'Ganjil';

    public function mount(): void
    {
        $this->academicYearId = (string) AcademicPeriod::yearId();
        $this->semester = AcademicPeriod::semester();
    }

    public function updatedAcademicYearId(): void
    {
        $this->storeAcademicPeriod();
    }

    public function updatedSemester(): void
    {
        $this->storeAcademicPeriod();
    }

    public function render(): View
    {
        Internship::syncStatusesFromDate();
        $activeAcademicYear = AcademicYear::query()->find((int) $this->academicYearId);
        $selectedAcademicYear = $this->academicYearId !== ''
            ? AcademicYear::query()->find((int) $this->academicYearId)
            : null;
        $selectedAcademicYear ??= $activeAcademicYear;
        $yearId = $selectedAcademicYear?->id;
        $internships = Internship::query()->where('academic_year_id', $yearId);
        $internships->where('semester', $this->semester);
        $certificates = Certificate::query()->whereHas('internship', fn ($query) => $query->where('academic_year_id', $yearId));
        $certificates->whereHas('internship', fn ($query) => $query->where('semester', $this->semester));
        $internshipCount = (clone $internships)->count();
        $issuedCount = (clone $certificates)->where('status', 'issued')->count();
        $unplacedStudents = Student::query()->where('status', 'active')
            ->whereDoesntHave('internships', fn ($query) => $query->where('academic_year_id', $yearId)->where('semester', $this->semester))
            ->orderBy('name')->limit(8)->get();
        $unscoredInternships = (clone $internships)->whereNull('score')->with(['student', 'company'])->orderBy('end_date')->limit(8)->get();
        $uncertifiedInternships = (clone $internships)->where('status', 'completed')->whereDoesntHave('certificate')->with(['student', 'company'])->orderBy('end_date')->limit(8)->get();

        return view('livewire.dashboard', [
            'activeAcademicYear' => $selectedAcademicYear,
            'academicYears' => AcademicYear::query()->orderByDesc('starts_on')->get(),
            'certificateCount' => (clone $certificates)->count(),
            'pendingCertificateCount' => (clone $internships)->where('status', 'completed')->whereDoesntHave('certificate')->count(),
            'studentCount' => Student::query()->whereHas('internships', fn ($query) => $query->where('academic_year_id', $yearId)->where('semester', $this->semester))->count(),
            'activeStudentCount' => Student::query()->where('status', 'active')->whereHas('internships', fn ($query) => $query->where('academic_year_id', $yearId)->where('semester', $this->semester))->count(),
            'graduatedStudentCount' => Student::query()->where('status', 'graduated')->whereHas('internships', fn ($query) => $query->where('academic_year_id', $yearId)->where('semester', $this->semester))->count(),
            'companyCount' => Company::query()->whereHas('internships', fn ($query) => $query->where('academic_year_id', $yearId)->where('semester', $this->semester))->count(),
            'ongoingCount' => (clone $internships)->where('status', 'ongoing')->count(),
            'completedCount' => (clone $internships)->where('status', 'completed')->count(),
            'school' => SchoolSetting::query()->first(),
            'issuedCount' => $issuedCount,
            'internshipCount' => $internshipCount,
            'progressPercentage' => $internshipCount > 0 ? (int) round($issuedCount / $internshipCount * 100) : 0,
            'recentCertificates' => (clone $certificates)->with(['internship.student', 'internship.company'])->latest('issued_at')->latest('id')->paginate(5),
            'unplacedStudents' => $unplacedStudents,
            'unscoredInternships' => $unscoredInternships,
            'uncertifiedInternships' => $uncertifiedInternships,
            'unplacedCount' => Student::query()->where('status', 'active')->whereDoesntHave('internships', fn ($query) => $query->where('academic_year_id', $yearId)->where('semester', $this->semester))->count(),
            'unscoredCount' => (clone $internships)->whereNull('score')->count(),
            'uncertifiedCount' => (clone $internships)->where('status', 'completed')->whereDoesntHave('certificate')->count(),
        ])->layout('layouts.app', ['title' => 'Ringkasan', 'breadcrumb' => 'Ringkasan']);
    }

    private function storeAcademicPeriod(): void
    {
        $year = AcademicYear::query()->findOrFail((int) $this->academicYearId);
        if (! in_array($this->semester, ['Ganjil', 'Genap'], true)) {
            $this->semester = 'Ganjil';
        }
        session()->put('academic_period', [
            'year_id' => $year->id,
            'year_name' => $year->name,
            'semester' => $this->semester,
        ]);
    }
}
