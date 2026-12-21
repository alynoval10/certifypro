<div class="rank-certificate-page">
    @include('livewire.rank-certificates.partials.styles')
    <div class="no-print mx-auto mb-5 flex max-w-5xl items-center justify-between gap-3">
        <a href="{{ route('rank-certificates.index') }}" class="back-link">← Kembali ke sertifikat peringkat</a>
        <button type="button" onclick="window.print()" class="primary-button">Cetak {{ $rankCertificates->count() }} sertifikat · Simpan sebagai PDF</button>
    </div>
    @foreach ($rankCertificates as $rankCertificate)
        @php
            $verificationUrl = $verificationUrls[$rankCertificate->id];
            $qrCode = $qrCodes[$rankCertificate->id];
        @endphp
        <div class="rank-certificate-batch-item">
            @include('livewire.rank-certificates.partials.certificate')
        </div>
    @endforeach
</div>
