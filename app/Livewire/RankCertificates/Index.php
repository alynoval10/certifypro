<?php

namespace App\Livewire\RankCertificates;

use App\Support\NotifiesUsers;
use App\Models\RankCertificate;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Support\AcademicPeriod;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use NotifiesUsers;

    use WithPagination;

    public string $studentId = '';

    public string $rank = '';

    /** @var list<string> */
    public array $selectedRankCertificateIds = [];

    public function save(): void
    {
        $validated = $this->validateWithToast([
            'studentId' => ['required', 'integer', 'exists:students,id'],
            'rank' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $student = $this->eligibleStudents()->firstWhere('id', (int) $validated['studentId']);
        if (! $student) {
            $this->addError('studentId', 'Pilih siswa aktif dari kelas X atau XI.');
            $this->toastWarning('Pilih siswa aktif dari kelas X atau XI.');

            return;
        }
        $school = SchoolSetting::query()->first();
        if (\App\Models\AcademicYear::query()->find(AcademicPeriod::yearId())?->closed_at) {
            $this->toastWarning('Tahun ajaran arsip bersifat baca saja. Buka arsip sebelum menerbitkan sertifikat peringkat.');
            return;
        }

        $period = AcademicPeriod::current();

        $rankCertificate = DB::transaction(function () use ($validated, $school, $student, $period): RankCertificate {
            $rankCertificate = RankCertificate::query()->create([
                'student_name' => $student->name,
                'student_number' => $student->student_number,
                'class_name' => $student->class_name,
                'academic_year' => $period['year_name'],
                'semester' => $period['semester'],
                'verification_code' => (string) Str::uuid(),
                'rank' => $validated['rank'],
                'principal_name' => $school?->principal_name,
                'principal_nip' => $school?->principal_nip,
                'signature_text' => $school?->rank_certificate_signature_text,
                'issued_at' => now()->toDateString(),
            ]);

            $rankCertificate->update([
                'certificate_number' => sprintf('PERINGKAT/%s/%05d', now()->format('Y'), $rankCertificate->id),
            ]);

            return $rankCertificate;
        });

        session()->flash('success', 'Sertifikat peringkat '.$rankCertificate->rank.' berhasil diterbitkan.');

        $this->redirectRoute('rank-certificates.show', ['rankCertificate' => $rankCertificate], navigate: true);
    }

    public function delete(int $rankCertificateId): void
    {
        if (\App\Models\AcademicYear::query()->find(AcademicPeriod::yearId())?->closed_at) {
            $this->toastWarning('Sertifikat peringkat pada tahun ajaran arsip tidak dapat dihapus.');
            return;
        }
        $this->currentPeriodCertificates()->findOrFail($rankCertificateId)->delete();
        $this->resetPage();
        $this->toastSuccess('Sertifikat peringkat kelas berhasil dihapus.');
    }

    public function selectAll(): void
    {
        $this->selectedRankCertificateIds = $this->currentPeriodCertificates()
            ->latest('id')
            ->pluck('id')
            ->map(fn (int|string $id): string => (string) $id)
            ->all();
    }

    public function clearSelection(): void
    {
        $this->selectedRankCertificateIds = [];
    }

    public function printSelected(): void
    {
        $validated = $this->validateWithToast([
            'selectedRankCertificateIds' => ['required', 'array', 'min:1'],
            'selectedRankCertificateIds.*' => ['required', 'integer', 'distinct', 'exists:rank_certificates,id'],
        ]);
        $this->currentPeriodCertificates()->whereKey($validated['selectedRankCertificateIds'])->firstOrFail();

        $this->redirectRoute('rank-certificates.print-batch', [
            'ids' => implode(',', $validated['selectedRankCertificateIds']),
        ], navigate: false);
    }

    public function render(): View
    {
        $students = $this->eligibleStudents();

        return view('livewire.rank-certificates.index', [
            'rankCertificates' => $this->currentPeriodCertificates()->latest('id')->paginate(15),
            'students' => $students,
            'selectedStudent' => $students->firstWhere('id', (int) $this->studentId),
        ])->layout('layouts.app', ['title' => 'Sertifikat Peringkat Kelas', 'breadcrumb' => 'Sertifikat peringkat kelas']);
    }

    /** @return Collection<int, Student> */
    private function eligibleStudents(): Collection
    {
        return Student::query()
            ->where('status', 'active')
            ->where('class_name', 'like', 'X%')
            ->with('schoolClass')
            ->orderBy('name')
            ->get()
            ->filter(fn (Student $student): bool => preg_match('/^(?:X|XI)(?:\s|$)/i', trim($student->class_name)) === 1)
            ->values();
    }

    private function currentPeriodCertificates(): Builder
    {
        return RankCertificate::query()
            ->where('academic_year', AcademicPeriod::yearName())
            ->where('semester', AcademicPeriod::semester());
    }
}
