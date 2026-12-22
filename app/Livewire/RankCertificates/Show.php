<?php

namespace App\Livewire\RankCertificates;

use App\Models\AcademicYear;
use App\Models\RankCertificate;
use App\Models\SchoolSetting;
use App\Services\CertificateQrCode;
use App\Support\AcademicPeriod;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Show extends Component
{
    public RankCertificate $rankCertificate;

    public function mount(RankCertificate $rankCertificate): void
    {
        abort_unless($rankCertificate->academic_year === AcademicPeriod::yearName() && $rankCertificate->semester === AcademicPeriod::semester(), 404);
        abort_unless($rankCertificate->academic_year === AcademicPeriod::yearName() && $rankCertificate->semester === AcademicPeriod::semester(), 404);
        $this->rankCertificate = $rankCertificate;
    }

    public function render(): View
    {
        $qrCodeService = app(CertificateQrCode::class);
        $verificationUrl = $qrCodeService->urlForRoute('rank-certificates.verify', $this->rankCertificate->verification_code);

        return view('livewire.rank-certificates.show', [
            'school' => SchoolSetting::query()->first(),
            'activeAcademicYear' => AcademicYear::active(),
            'qrCode' => $qrCodeService->dataUriForUrl($verificationUrl),
            'verificationUrl' => $verificationUrl,
        ])->layout('layouts.certificate', [
            'title' => $this->rankCertificate->certificate_number,
        ]);
    }
}
