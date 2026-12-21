<?php

namespace App\Services;

use App\Models\Certificate;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode as EndroidQrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\SvgWriter;

class CertificateQrCode
{
    public function url(Certificate $certificate): string
    {
        return $this->urlForRoute('certificates.verify', $certificate->verification_code);
    }

    public function urlForRoute(string $routeName, string $verificationCode): string
    {
        $path = route($routeName, $verificationCode, false);

        return rtrim((string) config('app.certificate_verification_url'), '/').'/'.ltrim($path, '/');
    }

    public function dataUri(Certificate $certificate): string
    {
        return $this->dataUriForUrl($this->url($certificate));
    }

    public function dataUriForUrl(string $verificationUrl): string
    {
        $code = new EndroidQrCode(
            data: $verificationUrl,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 240,
            margin: 8,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        );

        return (new SvgWriter)->write($code)->getDataUri();
    }
}
