<?php

namespace App\Livewire\Assessments;

use App\Support\NotifiesUsers;
use App\Models\AcademicYear;
use App\Models\Internship;
use App\Models\InternshipScore;
use App\Models\ScoreComponent;
use App\Services\AssessmentSpreadsheetService;
use App\Support\AcademicPeriod;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Index extends Component
{
    use NotifiesUsers;

    use WithFileUploads;
    use WithPagination;

    public ?int $academicYearId = null;

    public string $search = '';

    public $spreadsheet = null;

    /** @var array{imported: int, skipped: int, errors: list<string>}|null */
    public ?array $importSummary = null;

    /** @var array<int, array<int, string|float|null>> */
    public array $scores = [];

    public function mount(): void
    {
        $this->academicYearId = AcademicPeriod::yearId();
        $this->loadScores();
    }

    public function updatedAcademicYearId(): void
    {
        $this->academicYearId = AcademicPeriod::yearId();
        $this->resetPage();
        $this->loadScores();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function importSpreadsheet(): void
    {
        if (AcademicYear::query()->find(AcademicPeriod::yearId())?->closed_at) {
            $this->toastWarning('Tahun ajaran arsip bersifat baca saja. Buka arsip sebelum mengimpor nilai.');
            return;
        }
        $validated = $this->validateWithToast([
            'academicYearId' => ['required', 'integer', 'exists:academic_years,id'],
            'spreadsheet' => ['required', 'file', 'mimes:xlsx', 'extensions:xlsx', 'max:10240'],
        ]);
        try {
            $this->importSummary = app(AssessmentSpreadsheetService::class)->import($this->spreadsheet, AcademicPeriod::yearId(), AcademicPeriod::semester());
        } catch (ValidationException $exception) {
            $this->toastError($exception->validator->errors()->first());
            throw $exception;
        }
        $this->toastSuccess($this->importSummary['imported'].' nilai berhasil diimpor'.($this->importSummary['skipped'] > 0 ? ', '.$this->importSummary['skipped'].' baris dilewati.' : '.'));
        $this->reset('spreadsheet');
        $this->loadScores();
    }

    public function exportSpreadsheet(): StreamedResponse
    {
        $validated = $this->validateWithToast([
            'academicYearId' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        return app(AssessmentSpreadsheetService::class)->export(AcademicPeriod::yearId(), AcademicPeriod::semester());
    }

    public function saveScores(): void
    {
        if (AcademicYear::query()->find(AcademicPeriod::yearId())?->closed_at) {
            $this->toastWarning('Tahun ajaran arsip bersifat baca saja. Buka arsip sebelum mengubah nilai.');
            return;
        }
        $validated = $this->validateWithToast([
            'academicYearId' => ['required', 'integer', 'exists:academic_years,id'],
            'scores' => ['array'],
            'scores.*' => ['array'],
            'scores.*.*' => ['nullable', 'numeric', 'min:0'],
        ]);
        $componentNames = array_keys(ScoreComponent::rubricDescriptions());
        $components = ScoreComponent::query()->where('is_active', true)->whereIn('name', $componentNames)->get()->keyBy('id');
        if ($components->count() !== count($componentNames)) {
            throw ValidationException::withMessages(['scores' => 'Rubrik lima aspek belum diterapkan pada database. Admin perlu menjalankan migrasi aplikasi.']);
        }
        foreach ($validated['scores'] as $internshipId => $componentsScores) {
            foreach ($componentsScores as $componentId => $score) {
                if ($score === null || $score === '') {
                    continue;
                }
                $component = $components->get((int) $componentId);
                if (! $component || (float) $score > (float) $component->max_score) {
                    throw ValidationException::withMessages([
                        'scores.'.$internshipId.'.'.$componentId => 'Nilai harus berada di antara 0 dan nilai maksimum komponen.',
                    ]);
                }
            }
        }

        DB::transaction(function () use ($validated, $components): void {
            foreach ($validated['scores'] as $internshipId => $componentsScores) {
                $internship = Internship::query()
                    ->where('academic_year_id', AcademicPeriod::yearId())
                    ->where('semester', AcademicPeriod::semester())
                    ->find($internshipId);
                if (! $internship) {
                    continue;
                }
                foreach ($componentsScores as $componentId => $score) {
                    $component = $components->get((int) $componentId);
                    if (! $component || ($score === null || $score === '') && ! $component->internshipScores()->where('internship_id', $internship->id)->exists()) {
                        continue;
                    }
                    if ($score === null || $score === '') {
                        InternshipScore::query()->where('internship_id', $internship->id)->where('score_component_id', $component->id)->delete();
                    } else {
                        InternshipScore::query()->updateOrCreate(
                            ['internship_id' => $internship->id, 'score_component_id' => $component->id],
                            ['score' => $score],
                        );
                    }
                }
                $internship->recalculateFinalScore();
            }
        });

        $this->toastSuccess('Nilai siswa berhasil disimpan dan nilai akhir dihitung ulang.');
        $this->loadScores();
    }

    public function render(): View
    {
        $components = ScoreComponent::query()
            ->where('is_active', true)
            ->whereIn('name', array_keys(ScoreComponent::rubricDescriptions()))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $internships = Internship::query()
            ->with(['student.schoolClass', 'company', 'scores'])
            ->where('academic_year_id', AcademicPeriod::yearId())
            ->where('semester', AcademicPeriod::semester())
            ->when(trim($this->search) !== '', function ($query): void {
                $search = trim($this->search);
                $query->whereHas('student', fn ($students) => $students->where('name', 'like', "%{$search}%")->orWhere('student_number', 'like', "%{$search}%"));
            })
            ->orderBy('start_date')
            ->paginate(25);

        return view('livewire.assessments.index', [
            'academicYears' => AcademicYear::query()->orderByDesc('starts_on')->get(),
            'components' => $components,
            'rubricReady' => $components->count() === count(ScoreComponent::rubricDescriptions()),
            'internships' => $internships,
        ])->layout('layouts.app', ['title' => 'Penilaian siswa', 'breadcrumb' => 'Penilaian siswa']);
    }

    private function loadScores(): void
    {
        if (! $this->academicYearId) {
            $this->scores = [];

            return;
        }

        $this->scores = Internship::query()
            ->where('academic_year_id', $this->academicYearId)
            ->where('semester', AcademicPeriod::semester())
            ->with('scores')
            ->get()
            ->mapWithKeys(fn (Internship $internship) => [
                $internship->id => $internship->scores->mapWithKeys(fn (InternshipScore $score) => [$score->score_component_id => $score->score === null ? null : (string) $score->score])->all(),
            ])
            ->all();
    }
}
