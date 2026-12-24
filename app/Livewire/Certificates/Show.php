<?php

namespace App\Livewire\Certificates;

use App\Support\NotifiesUsers;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\SchoolSetting;
use App\Services\CertificateQrCode;
use App\Support\AcademicPeriod;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    use NotifiesUsers;

    #[Locked]
    public Certificate $certificate;

    public string $revokeReason = '';

    public string $printSide = 'both';

    public bool $showFrontCompanyLeader = true;

    public bool $showBackDudiMentor = true;

    public function mount(Certificate $certificate): void
    {
        abort_unless($certificate->internship?->academic_year_id === AcademicPeriod::yearId() && $certificate->internship?->semester === AcademicPeriod::semester(), 404);
        $this->certificate = $certificate;
    }

    public function updatedPrintSide(string $side): void
    {
        if (! in_array($side, ['front', 'back', 'both'], true)) {
            $this->printSide = 'both';
        }
    }

    public function revoke(): void
    {
        if ($this->certificate->status === 'revoked') {
            $this->addError('revokeReason', 'Sertifikat ini sudah dicabut.');

            return;
        }
        $validated = $this->validateWithToast(['revokeReason' => ['required', 'string', 'max:1000']]);
        $this->certificate->update([
            'status' => 'revoked',
            'revoked_at' => now(),
            'revoke_reason' => $validated['revokeReason'],
        ]);
        $this->toastSuccess('Sertifikat berhasil dicabut.');
        $this->revokeReason = '';
    }

    public function render(): View
    {
        $certificate = Certificate::query()->with([
            'internship.student.schoolClass',
            'internship.student.majorRelation',
            'internship.company',
            'internship.academicYear',
            'internship.scores.component',
            'template',
        ])->whereHas('internship', fn ($query) => $query->where('academic_year_id', AcademicPeriod::yearId())->where('semester', AcademicPeriod::semester()))
            ->findOrFail($this->certificate->id);

        return view('livewire.certificates.show', [
            'certificate' => $certificate,
            'school' => SchoolSetting::query()->first(),
            'template' => $certificate->template ?? CertificateTemplate::query()->where('is_active', true)->first(),
            'qrCode' => app(CertificateQrCode::class)->dataUri($certificate),
            'verificationUrl' => app(CertificateQrCode::class)->url($certificate),
            'printSide' => $this->printSide,
            'showFrontCompanyLeader' => $this->showFrontCompanyLeader,
            'showBackDudiMentor' => $this->showBackDudiMentor,
        ])->layout('layouts.certificate', ['title' => $certificate->certificate_number]);
    }
}
