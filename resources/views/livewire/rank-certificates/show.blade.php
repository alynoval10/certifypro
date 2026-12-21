<div class="rank-certificate-page">
    <style>
        @page { size: A4 landscape; margin: 7mm; }
        .rank-certificate-sheet { width: min(100%, 1180px); min-height: 690px; }
        .rank-certificate-frame { background: linear-gradient(135deg, #1e1b4b, #b58b45 18%, #1e1b4b 49%, #b58b45 78%, #1e1b4b); padding: 9px; }
        .rank-certificate-inner { position: relative; min-height: 672px; overflow: hidden; border: 1px solid #b58b45; background: #fffefa; }
        .rank-certificate-inner::before, .rank-certificate-inner::after { position: absolute; width: 170px; height: 170px; border: 1px solid #b58b4533; border-radius: 50%; content: ""; pointer-events: none; }
        .rank-certificate-inner::before { top: -92px; left: -92px; box-shadow: 0 0 0 12px #b58b4510, 0 0 0 24px #b58b4510; }
        .rank-certificate-inner::after { right: -92px; bottom: -92px; box-shadow: 0 0 0 12px #b58b4510, 0 0 0 24px #b58b4510; }
        @media print {
            html, body { background: #fff !important; }
            body { padding: 0 !important; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .rank-certificate-sheet { width: 283mm !important; height: 190mm; min-height: 0; max-width: none !important; }
            .rank-certificate-frame { height: 190mm; padding: 2.5mm; }
            .rank-certificate-inner { height: 185mm; min-height: 0; padding: 4mm 8mm !important; }
            .rank-certificate-header { padding-bottom: 2mm !important; }
            .rank-certificate-main { padding-top: 1mm !important; padding-bottom: 1mm !important; }
            .rank-certificate-main .mt-5 { margin-top: 2mm !important; }
            .rank-certificate-main .mt-4 { margin-top: 1.5mm !important; }
            .rank-certificate-main .mt-3 { margin-top: 1mm !important; }
            .rank-certificate-main .mt-2 { margin-top: 1mm !important; }
            .rank-certificate-award { padding: 2mm 6mm !important; }
            .rank-certificate-wish { margin-top: 2mm !important; font-size: 13px !important; line-height: 1.45 !important; }
            .rank-certificate-signature { margin-bottom: 4mm !important; padding-bottom: 0 !important; font-size: 12px !important; }
            .rank-certificate-sign-space { height: 22mm !important; }
            .rank-certificate-signature > div > p { margin-top: 0.5mm !important; padding-top: 1mm !important; font-size: 12px !important; }
            .rank-certificate-principal-nip { font-size: 11px !important; }
            .rank-certificate-footer { margin-top: 2mm !important; padding-top: 1mm !important; font-size: 8px !important; }
            .rank-certificate-page .no-print { display: none !important; }
            .rank-certificate-frame, .rank-certificate-inner { break-inside: avoid; }
        }
    </style>
    <div class="no-print mx-auto mb-5 flex max-w-5xl items-center justify-between gap-3">
        <a href="{{ route('rank-certificates.index') }}" class="back-link">← Kembali ke sertifikat peringkat</a>
        <button type="button" onclick="window.print()" class="primary-button">Cetak sertifikat</button>
    </div>

    @include('livewire.rank-certificates.partials.certificate')
</div>
