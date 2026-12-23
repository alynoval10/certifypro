<?php

namespace App\Livewire\Internships;

use App\Models\AcademicYear;
use App\Models\Company;
use App\Models\Internship;
use App\Models\InternshipScore;
use App\Models\ScoreComponent;
use App\Models\Student;
use App\Models\SchoolSetting;
use App\Models\Teacher;
use App\Support\AcademicPeriod;
use App\Support\InternshipSchedule;
use App\Support\NotifiesUsers;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use NotifiesUsers;
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'status', except: '')]
    public string $statusFilter = '';

    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?string $originalStartDate = null;

    public array $form = [];

    public array $batch = [];

    public array $selectedStudentIds = [];

    public string $availableStudentSearch = '';

    public function mount(?Internship $internship = null): void
    {
        $this->resetForm();
        if (request()->routeIs('internships.create')) {
            $this->create();
        } elseif ($internship?->exists) {
            $this->edit($internship->id);
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedFormStartDate(): void
    {
        $this->originalStartDate ??= '';
        $this->applyScheduleTo('form');
    }

    public function updatedBatchStartDate(): void
    {
        $this->applyScheduleTo('batch');
    }

    public function updatedBatch(mixed $value, ?string $key = null): void
    {
        if ($key === 'company_id') {
            $company = Company::query()->find($value);
            $this->batch['mentor_name'] = $company?->mentor_name ?? '';
            $this->batch['department'] = $company?->industry ?? '';
        }
        if (in_array($key, ['company_id', 'academic_year_id'], true)) {
            $this->selectedStudentIds = [];
        }
    }

    public function addStudentToSelection(int $studentId): void
    {
        $yearId = (int) ($this->batch['academic_year_id'] ?? 0);
        $eligible = Student::query()
            ->whereKey($studentId)
            ->where('status', 'active')
            ->whereDoesntHave('internships', fn (Builder $query) => $query->where('academic_year_id', $yearId)->where('semester', AcademicPeriod::semester()))
            ->exists();
        if ($yearId > 0 && $eligible && ! in_array($studentId, $this->selectedStudentIds, true)) {
            $this->selectedStudentIds[] = $studentId;
        }
    }

    public function removeStudentFromSelection(int $studentId): void
    {
        $this->selectedStudentIds = array_values(array_filter(
            $this->selectedStudentIds,
            fn (int $selectedId): bool => $selectedId !== $studentId,
        ));
    }

    public function saveBatchPlacement(): void
    {
        $validated = $this->validateWithToast([
            'batch.company_id' => ['required', 'integer', 'exists:companies,id'],
            'batch.academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'batch.start_date' => ['required', 'date'],
            'batch.department' => ['nullable', 'string', 'max:120'],
            'batch.school_supervisor_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'selectedStudentIds' => ['required', 'array', 'min:1'],
            'selectedStudentIds.*' => ['required', 'integer', 'distinct', 'exists:students,id'],
        ]);
        $company = Company::query()->findOrFail($validated['batch']['company_id']);
        $period = AcademicPeriod::current();
        $academicYear = AcademicYear::query()->findOrFail($period['year_id']);
        if ($academicYear->closed_at) {
            $this->toastWarning('Tahun ajaran ini sudah ditutup dan diarsipkan. Buka arsip sebelum menambah penempatan.');
            return;
        }
        $teacher = Teacher::query()->find($validated['batch']['school_supervisor_id'] ?? null);
        $durationMonths = $this->defaultDurationMonths();
        $schedule = app(InternshipSchedule::class)->calculate($validated['batch']['start_date'], $durationMonths);
        $pickupDate = $schedule['pickup_date']->toDateString();
        $studentsById = Student::query()->whereIn('id', $validated['selectedStudentIds'])->get()->keyBy('id');
        if (Student::query()->whereIn('id', $validated['selectedStudentIds'])->where('status', 'active')->count() !== count($validated['selectedStudentIds'])) {
            $this->addError('selectedStudentIds', 'Siswa yang berstatus Lulus tidak dapat ditempatkan pada Prakerin baru.');

            return;
        }
        $createdCount = 0;
        DB::transaction(function () use ($validated, $company, $academicYear, $teacher, $period, $studentsById, &$createdCount): void {
            foreach ($validated['selectedStudentIds'] as $studentId) {
                if (Internship::query()->where('student_id', $studentId)->where('academic_year_id', $academicYear->id)->where('semester', $period['semester'])->exists()) {
                    continue;
                }
                $student = $studentsById->get((int) $studentId);
                Internship::query()->create([
                    'student_id' => $studentId,
                    'student_class_at_placement' => $student?->class_name,
                    'student_major_at_placement' => $student?->major,
                    'company_id' => $company->id,
                    'academic_year_id' => $academicYear->id,
                    'academic_year' => $academicYear->name,
                    'semester' => $period['semester'],
                    'department' => $validated['batch']['department'] ?? $company->industry,
                    'mentor_name' => $company->mentor_name,
                    'school_supervisor' => $teacher?->name,
                    'school_supervisor_id' => $teacher?->id,
                    'start_date' => $validated['batch']['start_date'],
                    'monitoring_date' => $schedule['monitoring_date']->toDateString(),
                    'duration_months' => $durationMonths,
                    'end_date' => $pickupDate,
                    'status' => $pickupDate < today()->toDateString() ? 'completed' : 'ongoing',
                ]);
                $createdCount++;
            }
        });

        $this->selectedStudentIds = [];
        $this->toastSuccess($createdCount.' siswa berhasil ditempatkan di '.$company->name.'.');
    }

    public function create(): void
    {
        $this->editingId = null;
        $this->originalStartDate = null;
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $internshipId): void
    {
        $internship = Internship::query()->where('academic_year_id', AcademicPeriod::yearId())->where('semester', AcademicPeriod::semester())->findOrFail($internshipId);
        if ($internship->academicYear?->closed_at) {
            $this->toastWarning('Penempatan pada tahun ajaran arsip bersifat baca saja.');
            return;
        }
        if ($internship->certificate()->exists()) {
            $this->toastWarning('Data Prakerin yang sudah memiliki sertifikat tidak dapat diubah.');

            return;
        }
        $this->editingId = $internship->id;
        $this->form = $internship->only(['student_id', 'company_id', 'academic_year_id', 'department', 'mentor_name', 'school_supervisor', 'school_supervisor_id', 'start_date', 'end_date', 'monitoring_date', 'duration_months', 'final_note']);
        $this->form['start_date'] = $internship->start_date?->format('Y-m-d');
        $this->form['end_date'] = $internship->end_date?->format('Y-m-d');
        $this->form['monitoring_date'] = $internship->monitoring_date?->format('Y-m-d') ?? app(InternshipSchedule::class)->monitoringDateBetween($internship->start_date, $internship->end_date)->toDateString();
        $this->form['duration_months'] = $internship->duration_months ?? $this->defaultDurationMonths();
        $this->originalStartDate = $this->form['start_date'];
        $this->showForm = true;
    }

    public function save(): void
    {
        $internship = $this->editingId ? Internship::query()->where('academic_year_id', AcademicPeriod::yearId())->where('semester', AcademicPeriod::semester())->findOrFail($this->editingId) : new Internship;
        if (AcademicYear::query()->find(AcademicPeriod::yearId())?->closed_at) {
            $this->toastWarning('Tahun ajaran ini sudah ditutup dan diarsipkan. Buka arsip sebelum mengubah penempatan.');
            return;
        }
        if ($internship->exists && $internship->certificate()->exists()) {
            $this->toastWarning('Data Prakerin yang sudah memiliki sertifikat tidak dapat diubah.');
            $this->showForm = false;

            return;
        }
        $existingStudentId = $internship->exists ? $internship->student_id : null;
        $data = $this->validateWithToast([
            'form.student_id' => [
                'required',
                'integer',
                Rule::exists('students', 'id')->where(fn ($query) => $query->where('status', 'active')->orWhere('id', $existingStudentId ?? 0)),
            ],
            'form.company_id' => ['required', 'integer', 'exists:companies,id'],
            'form.academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'form.department' => ['nullable', 'string', 'max:120'],
            'form.mentor_name' => ['nullable', 'string', 'max:255'],
            'form.school_supervisor_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'form.start_date' => ['required', 'date'],
            'form.final_note' => ['nullable', 'string', 'max:4000'],
        ])['form'];
        $period = AcademicPeriod::current();
        $data['academic_year_id'] = $period['year_id'];
        $data['academic_year'] = $period['year_name'];
        $data['semester'] = $period['semester'];
        $teacher = Teacher::query()->find($data['school_supervisor_id'] ?? null);
        $student = Student::query()->findOrFail($data['student_id']);
        $data['student_class_at_placement'] = $student->class_name;
        $data['student_major_at_placement'] = $student->major;
        if (! $internship->exists || $data['start_date'] !== $this->originalStartDate) {
            $durationMonths = $internship->exists ? (int) ($this->form['duration_months'] ?: $this->defaultDurationMonths()) : $this->defaultDurationMonths();
            $schedule = app(InternshipSchedule::class)->calculate($data['start_date'], $durationMonths);
            $data['monitoring_date'] = $schedule['monitoring_date']->toDateString();
            $data['duration_months'] = $durationMonths;
            $data['end_date'] = $schedule['pickup_date']->toDateString();
        } else {
            $data['monitoring_date'] = $internship->monitoring_date?->toDateString() ?? app(InternshipSchedule::class)->monitoringDateBetween($internship->start_date, $internship->end_date)->toDateString();
            $data['duration_months'] = $internship->duration_months;
            $data['end_date'] = $internship->end_date->toDateString();
        }
        $data['school_supervisor'] = $teacher?->name ?? ($internship->exists ? $internship->school_supervisor : null);
        $data['status'] = $data['end_date'] < today()->toDateString() ? 'completed' : 'ongoing';
        $internship->fill($data)->save();
        $this->showForm = false;
        $this->resetForm();
        $this->toastSuccess('Data Prakerin berhasil disimpan.');

    }

    public function delete(int $internshipId): void
    {
        $internship = Internship::query()->where('academic_year_id', AcademicPeriod::yearId())->where('semester', AcademicPeriod::semester())->findOrFail($internshipId);
        if ($internship->academicYear?->closed_at) {
            $this->toastWarning('Penempatan pada tahun ajaran arsip tidak dapat dihapus.');
            return;
        }
        if ($internship->certificate()->exists()) {
            $this->toastWarning('Prakerin yang memiliki sertifikat tidak dapat dihapus.');

            return;
        }
        $internship->delete();
        $this->toastSuccess('Data Prakerin berhasil dihapus.');
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->originalStartDate = null;
        $this->resetForm();
        $this->resetValidation();
        if (request()->routeIs('internships.create', 'internships.edit')) {

            return;
        }
    }

    public function render(): View
    {
        Internship::syncStatusesFromDate();
        $search = trim($this->search);
        $internships = Internship::query()->with(['student', 'company', 'certificate', 'academicYear', 'schoolSupervisor'])
            ->where('academic_year_id', AcademicPeriod::yearId())
            ->where('semester', AcademicPeriod::semester())
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $scope) use ($search): void {
                    $scope->whereHas('student', fn (Builder $students) => $students->where('name', 'like', "%{$search}%")->orWhere('student_number', 'like', "%{$search}%"))
                        ->orWhereHas('company', fn (Builder $companies) => $companies->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($this->statusFilter, ['ongoing', 'completed'], true), fn (Builder $query) => $query->where('status', $this->statusFilter))
            ->latest('start_date')->latest('id')->paginate(12);
        $activeComponentIds = ScoreComponent::query()->where('is_active', true)->pluck('id');
        $readyInternshipIds = $activeComponentIds->isNotEmpty() && $internships->isNotEmpty()
            ? InternshipScore::query()->whereIn('internship_id', $internships->getCollection()->pluck('id'))
                ->whereIn('score_component_id', $activeComponentIds)->whereNotNull('score')
                ->select('internship_id')->groupBy('internship_id')
                ->havingRaw('COUNT(DISTINCT score_component_id) = ?', [$activeComponentIds->count()])
                ->pluck('internship_id')->map(fn ($id): int => (int) $id)->all()
            : [];

        return view('livewire.internships.index', [
            'internships' => $internships,
            'readyInternshipIds' => $readyInternshipIds,
            'students' => Student::query()
                ->where(fn (Builder $query) => $query->where('status', 'active')->orWhereKey($this->form['student_id'] ?? 0))
                ->orderBy('name')->get(),
            'companies' => Company::query()->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('starts_on')->get(),
            'teachers' => Teacher::query()->orderBy('name')->get(),
            'activeAcademicYear' => AcademicYear::query()->find(AcademicPeriod::yearId()),
            'availableStudents' => Student::query()->where('status', 'active')->whereDoesntHave('internships', fn (Builder $query) => $query->where('academic_year_id', AcademicPeriod::yearId())->where('semester', AcademicPeriod::semester()))
                ->when(trim($this->availableStudentSearch) !== '', function (Builder $query): void {
                    $search = trim($this->availableStudentSearch);
                    $query->where(fn (Builder $students) => $students->where('name', 'like', "%{$search}%")->orWhere('student_number', 'like', "%{$search}%"));
                })->orderBy('name')->limit(300)->get(),
            'selectedStudents' => Student::query()->whereIn('id', $this->selectedStudentIds)->orderBy('name')->get(),
            'dudiGroups' => Internship::query()->with(['company', 'student'])
                ->where('academic_year_id', AcademicPeriod::yearId())
                ->where('semester', AcademicPeriod::semester())
                ->orderBy('company_id')->orderBy('start_date')
                ->get()->groupBy('company_id')->map(function ($placements) {
                    $scheduler = app(InternshipSchedule::class);
                    $startDate = $placements->sortBy(fn (Internship $item) => $item->start_date->timestamp)->first()->start_date;
                    $pickupDate = $placements->sortBy(fn (Internship $item) => $item->end_date->timestamp)->last()->end_date;
                    $monitoringDates = $placements->map(fn (Internship $item) => $scheduler->timeline($item)['monitoring_date'])->sortBy(fn ($date) => $date->getTimestamp())->values();
                    $monitoringDate = $monitoringDates->get((int) floor(($monitoringDates->count() - 1) / 2));

                    return [
                        'company' => $placements->first()->company,
                        'student_count' => $placements->count(),
                        'active_count' => $placements->where('status', 'ongoing')->count(),
                        'start_date' => $startDate,
                        ...$scheduler->timelineBetween($startDate, $monitoringDate, $pickupDate),
                    ];
                })->values(),
        ])->layout('layouts.app', ['title' => 'Data Prakerin', 'breadcrumb' => 'Data Prakerin']);
    }

    private function resetForm(): void
    {
        $durationMonths = $this->defaultDurationMonths();
        $this->form = [
            'student_id' => '', 'company_id' => '', 'academic_year_id' => AcademicPeriod::yearId() ?? '',
            'department' => '', 'mentor_name' => '', 'school_supervisor_id' => '', 'start_date' => '',
            'monitoring_date' => '', 'duration_months' => $durationMonths, 'end_date' => '', 'final_note' => '',
        ];
        $this->batch = [
            'company_id' => '',
            'academic_year_id' => AcademicPeriod::yearId() ?? '',
            'department' => '',
            'mentor_name' => '',
            'school_supervisor_id' => '',
            'start_date' => '',
            'monitoring_date' => '',
            'duration_months' => $durationMonths,
            'end_date' => '',
        ];
    }

    private function defaultDurationMonths(): int
    {
        return (int) (SchoolSetting::query()->value('internship_duration_months') ?: 5);
    }

    private function applyScheduleTo(string $property): void
    {
        $start = $this->{$property}['start_date'] ?? null;
        if (! $start) {
            $this->{$property}['monitoring_date'] = '';
            $this->{$property}['end_date'] = '';
            return;
        }
        $durationMonths = (int) ($this->{$property}['duration_months'] ?? $this->defaultDurationMonths());
        $schedule = app(InternshipSchedule::class)->calculate($start, $durationMonths);
        $this->{$property}['monitoring_date'] = $schedule['monitoring_date']->toDateString();
        $this->{$property}['end_date'] = $schedule['pickup_date']->toDateString();
    }
}
