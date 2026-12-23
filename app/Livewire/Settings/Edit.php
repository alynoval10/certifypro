<?php

namespace App\Livewire\Settings;

use App\Support\NotifiesUsers;
use App\Models\AcademicYear;
use App\Models\SchoolSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class Edit extends Component
{
    use NotifiesUsers;

    use WithFileUploads;

    public string $schoolName = '';

    public string $npsn = '';

    public string $address = '';

    public string $phone = '';

    public string $email = '';

    public string $principalName = '';

    public string $principalNip = '';

    public string $certificateSignatureText = '';

    public string $rankCertificateSignatureText = '';

    public string $rankCertificateAcademicYear = '';

    public string $rankCertificateSemester = 'Ganjil';

    public string $programHeadName = '';

    public string $programHeadNip = '';

    public $logo = null;

    public function mount(): void
    {
        $school = SchoolSetting::query()->firstOrFail();
        $this->schoolName = $school->school_name;
        $this->npsn = $school->npsn ?? '';
        $this->address = $school->address ?? '';
        $this->phone = $school->phone ?? '';
        $this->email = $school->email ?? '';
        $this->principalName = $school->principal_name;
        $this->principalNip = $school->principal_nip ?? '';
        $this->certificateSignatureText = $school->certificate_signature_text ?? '';
        $this->rankCertificateSignatureText = $school->rank_certificate_signature_text ?? '';
        $this->rankCertificateAcademicYear = $school->rank_certificate_academic_year ?? AcademicYear::active()?->name ?? '';
        $this->rankCertificateSemester = $school->rank_certificate_semester ?? 'Ganjil';
        $this->programHeadName = $school->program_head_name ?? '';
        $this->programHeadNip = $school->program_head_nip ?? '';
    }

    public function save(): void
    {
        $validated = $this->validateWithToast([
            'schoolName' => ['required', 'string', 'max:255'],
            'npsn' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'principalName' => ['required', 'string', 'max:120'],
            'principalNip' => ['nullable', 'string', 'max:30'],
            'certificateSignatureText' => ['nullable', 'string', 'max:150'],
            'rankCertificateSignatureText' => ['nullable', 'string', 'max:150'],
            'rankCertificateAcademicYear' => ['required', 'string', 'max:9'],
            'rankCertificateSemester' => ['required', 'in:Ganjil,Genap'],
            'programHeadName' => ['nullable', 'string', 'max:120'],
            'programHeadNip' => ['nullable', 'string', 'max:30'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $school = SchoolSetting::query()->firstOrFail();
        $previousLogo = $school->logo_path;
        $school->update([
            'school_name' => $validated['schoolName'],
            'npsn' => $validated['npsn'] ?: null,
            'address' => $validated['address'] ?: null,
            'phone' => $validated['phone'] ?: null,
            'email' => $validated['email'] ?: null,
            'principal_name' => $validated['principalName'],
            'principal_nip' => $validated['principalNip'] ?: null,
            'certificate_signature_text' => $validated['certificateSignatureText'] ?: null,
            'rank_certificate_signature_text' => $validated['rankCertificateSignatureText'] ?: null,
            'rank_certificate_academic_year' => $validated['rankCertificateAcademicYear'],
            'rank_certificate_semester' => $validated['rankCertificateSemester'],
            'program_head_name' => $validated['programHeadName'] ?: null,
            'program_head_nip' => $validated['programHeadNip'] ?: null,
            'logo_path' => $this->logo ? $this->logo->storePublicly('school-logos', 'public') : $previousLogo,
        ]);
        if ($this->logo && $previousLogo) {
            Storage::disk('public')->delete($previousLogo);
        }
        $this->reset('logo');
        $this->toastSuccess('Identitas sekolah berhasil diperbarui.');
    }

    public function render(): View
    {
        return view('livewire.settings.edit', [
            'school' => SchoolSetting::query()->firstOrFail(),
            'activeAcademicYear' => AcademicYear::active(),
        ])
            ->layout('layouts.app', ['title' => 'Pengaturan sekolah', 'breadcrumb' => 'Pengaturan sekolah']);
    }
}
