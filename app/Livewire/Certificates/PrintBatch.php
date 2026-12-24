<?php

namespace App\Livewire\Certificates;

use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\SchoolSetting;
use App\Services\CertificateQrCode;
use App\Support\AcademicPeriod;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class PrintBatch extends Component
{
    /** @var list<int> */
    public array $certificateIds = [];

    public string $printSide = 'both';

    public bool $reverseBackOrder = true;

    public bool $showFrontCompanyLeader = true;

    public bool $showBackDudiMentor = true;

    public function mount(): void
    {
        $side = request()->query('side', 'both');
        $this->printSide = is_string($side) && in_array($side, ['front', 'back', 'both'], true) ? $side : 'both';
        $this->certificateIds = collect(explode(',', (string) request()->query('ids', '')))
            ->filter(fn (string $id): bool => ctype_digit($id))
            ->map(fn (string $id): int => (int) $id)
            ->unique()->values()->all();
        abort_if($this->certificateIds === [] || count($this->certificateIds) > 200, 404);
    }

    public function updatedPrintSide(string $side): void
    {
        if (! in_array($side, ['front', 'back', 'both'], true)) {
            $this->printSide = 'both';
        }
    }

    public function render(): View
    {
        $certificateOrder = $this->certificateIds;
        if ($this->printSide === 'back' && $this->reverseBackOrder) {
            $certificateOrder = array_reverse($certificateOrder);
        }

        $certificates = Certificate::query()->with([
            'template', 'internship.student.schoolClass', 'internship.student.majorRelation',
            'internship.company', 'internship.academicYear', 'internship.scores.component',
        ])->whereIn('id', $this->certificateIds)->where('status', 'issued')
            ->whereHas('internship', fn ($query) => $query->where('academic_year_id', AcademicPeriod::yearId())->where('semester', AcademicPeriod::semester()))
            ->get()->sortBy(
                fn (Certificate $certificate): int => array_search($certificate->id, $certificateOrder, true) ?: 0,
            )->values();
        abort_if($certificates->count() !== count($this->certificateIds), 404);
        $qrCodes = $certificates->mapWithKeys(fn (Certificate $certificate): array => [
            $certificate->id => app(CertificateQrCode::class)->dataUri($certificate),
        ]);
        $verificationUrls = $certificates->mapWithKeys(fn (Certificate $certificate): array => [
            $certificate->id => app(CertificateQrCode::class)->url($certificate),
        ]);

        return view('livewire.certificates.print-batch', [
            'certificates' => $certificates,
            'qrCodes' => $qrCodes,
            'verificationUrls' => $verificationUrls,
            'school' => SchoolSetting::query()->first(),
            'activeTemplate' => CertificateTemplate::query()->where('is_active', true)->first(),
            'printSide' => $this->printSide,
            'reverseBackOrder' => $this->reverseBackOrder,
            'showFrontCompanyLeader' => $this->showFrontCompanyLeader,
            'showBackDudiMentor' => $this->showBackDudiMentor,
        ])->layout('layouts.certificate', ['title' => 'Cetak banyak sertifikat']);
    }
}
