<?php

namespace App\Livewire\RankCertificates;

use App\Models\RankCertificate;
use App\Models\SchoolSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $studentName = '';

    public string $studentNumber = '';

    public string $birthPlace = '';

    public string $birthDate = '';

    public string $className = '';

    public string $rank = '';

    public function save(): void
    {
        $validated = $this->validate([
            'studentName' => ['required', 'string', 'max:255'],
            'studentNumber' => ['required', 'string', 'max:30'],
            'birthPlace' => ['required', 'string', 'max:100'],
            'birthDate' => ['required', 'date', 'before:today'],
            'className' => ['required', 'string', 'max:50'],
            'rank' => ['required', 'integer', 'min:1', 'max:999'],
        ], [
            'birthDate.before' => 'Tanggal lahir harus sebelum hari ini.',
        ]);

        $school = SchoolSetting::query()->first();

        $rankCertificate = DB::transaction(function () use ($validated, $school): RankCertificate {
            $rankCertificate = RankCertificate::query()->create([
                'student_name' => trim($validated['studentName']),
                'student_number' => trim($validated['studentNumber']),
                'birth_place' => trim($validated['birthPlace']),
                'birth_date' => $validated['birthDate'],
                'class_name' => trim($validated['className']),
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

    public function render(): View
    {
        return view('livewire.rank-certificates.index', [
            'rankCertificates' => RankCertificate::query()->latest('id')->paginate(15),
        ])->layout('layouts.app', ['title' => 'Sertifikat Peringkat Kelas', 'breadcrumb' => 'Sertifikat peringkat kelas']);
    }
}
