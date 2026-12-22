<?php

namespace App\Livewire\RankCertificates;

use App\Models\AcademicYear;
use App\Models\RankCertificate;
use App\Models\SchoolSetting;
use App\Services\CertificateQrCode;
use App\Support\AcademicPeriod;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class PrintBatch extends Component
{
    /** @var list<int> */
    public array $rankCertificateIds = [];

    public function mount(): void
    {
        $this->rankCertificateIds = collect(explode(',', (string) request()->query('ids', '')))
            ->filter(fn (string $id): bool => ctype_digit($id))
            ->map(fn (string $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        abort_if($this->rankCertificateIds === [], 404);
    }

    public function render(): View
    {
        $certificates = RankCertificate::query()
            ->whereIn('id', $this->rankCertificateIds)
            ->where('academic_year', AcademicPeriod::yearName())
            ->where('semester', AcademicPeriod::semester())
            ->where('academic_year', AcademicPeriod::yearName())
            ->where('semester', AcademicPeriod::semester())
            ->get()
            ->sortBy(fn (RankCertificate $certificate): int => array_search($certificate->id, $this->rankCertificateIds, true))
            ->values();

        abort_if($certificates->count() !== count($this->rankCertificateIds), 404);
        $qrCodeService = app(CertificateQrCode::class);
        $verificationUrls = $certificates->mapWithKeys(fn (RankCertificate $certificate): array => [
            $certificate->id => $qrCodeService->urlForRoute('rank-certificates.verify', $certificate->verification_code),
        ]);
        $qrCodes = $verificationUrls->map(fn (string $verificationUrl): string => $qrCodeService->dataUriForUrl($verificationUrl));

        return view('livewire.rank-certificates.print-batch', [
            'rankCertificates' => $certificates,
            'verificationUrls' => $verificationUrls,
            'qrCodes' => $qrCodes,
            'school' => SchoolSetting::query()->first(),
            'activeAcademicYear' => AcademicYear::active(),
        ])->layout('layouts.certificate', ['title' => 'Cetak sertifikat peringkat kelas']);
    }
}
