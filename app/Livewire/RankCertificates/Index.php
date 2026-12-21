<?php

namespace App\Livewire\RankCertificates;

use App\Models\RankCertificate;
use App\Models\SchoolSetting;
use App\Models\Student;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $studentId = '';

    public string $rank = '';

    public function save(): void
    {
        $validated = $this->validate([
            'studentId' => ['required', 'integer', 'exists:students,id'],
            'rank' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $student = $this->eligibleStudents()->firstWhere('id', (int) $validated['studentId']);
        if (! $student) {
            $this->addError('studentId', 'Pilih siswa aktif dari kelas X atau XI.');

            return;
        }
        if (! $student->birth_place || ! $student->birth_date) {
            $this->addError('studentId', 'Tempat atau tanggal lahir siswa belum diisi. Perbarui data melalui template impor peserta didik terlebih dahulu.');

            return;
        }

        $school = SchoolSetting::query()->first();

        $rankCertificate = DB::transaction(function () use ($validated, $school, $student): RankCertificate {
            $rankCertificate = RankCertificate::query()->create([
                'student_name' => $student->name,
                'student_number' => $student->student_number,
                'birth_place' => $student->birth_place,
                'birth_date' => $student->birth_date,
                'class_name' => $student->class_name,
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

        $this->redirectRoute('rank-certificates.show', ['rankCertificate' => $rankCertificate], navigate: true);
    }

    public function delete(int $rankCertificateId): void
    {
        RankCertificate::query()->findOrFail($rankCertificateId)->delete();
        $this->resetPage();
        session()->flash('success', 'Sertifikat peringkat kelas berhasil dihapus.');
    }

    public function render(): View
    {
        $students = $this->eligibleStudents();

        return view('livewire.rank-certificates.index', [
            'rankCertificates' => RankCertificate::query()->latest('id')->paginate(15),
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
}
