<?php

namespace App\Http\Controllers;

use App\Models\RankCertificate;
use App\Models\SchoolSetting;
use Illuminate\Contracts\View\View;

class RankCertificateController extends Controller
{
    public function verify(string $verificationCode): View
    {
        $rankCertificate = RankCertificate::query()
            ->where('verification_code', $verificationCode)
            ->firstOrFail();

        return view('rank-certificates.verify', [
            'rankCertificate' => $rankCertificate,
            'school' => SchoolSetting::query()->first(),
        ]);
    }
}
