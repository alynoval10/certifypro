<?php

namespace App\Livewire\RankCertificates;

use App\Models\AcademicYear;
use App\Models\RankCertificate;
use App\Models\SchoolSetting;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Show extends Component
{
    public RankCertificate $rankCertificate;

    public function mount(RankCertificate $rankCertificate): void
    {
        $this->rankCertificate = $rankCertificate;
    }

    public function render(): View
    {
        return view('livewire.rank-certificates.show', [
            'school' => SchoolSetting::query()->first(),
            'activeAcademicYear' => AcademicYear::active(),
        ])->layout('layouts.certificate', [
            'title' => $this->rankCertificate->certificate_number,
        ]);
    }
}
