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

    <main class="rank-certificate-sheet mx-auto">
        <div class="rank-certificate-frame shadow-xl shadow-slate-300/70">
            <div class="rank-certificate-inner flex flex-col px-8 py-7 text-center sm:px-14 sm:py-9">
                <div class="rank-certificate-header relative z-10 flex items-center justify-center gap-4 border-b pb-5" style="border-color: #b58b454d">
                    @if ($school?->logo_path)
                        <img src="{{ Storage::disk('public')->url($school->logo_path) }}" alt="Logo {{ $school->school_name }}" class="size-20 object-contain">
                    @else
                        <span class="flex size-16 items-center justify-center rounded-full border text-xl font-extrabold text-indigo-950" style="border-color: #b58b45">{{ mb_strtoupper(mb_substr($school?->school_name ?? 'SM', 0, 2)) }}</span>
                    @endif
                    <div class="text-left">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-700">Dokumen resmi sekolah{{ $school?->npsn ? ' · NPSN '.$school->npsn : '' }}</p>
                        <h1 class="mt-1 text-2xl font-extrabold uppercase tracking-[0.06em] text-indigo-950 sm:text-3xl">{{ $school?->school_name ?? 'Nama Sekolah' }}</h1>
                        @if ($school?->address)<p class="mt-1 max-w-2xl text-xs text-slate-600">{{ $school->address }}</p>@endif
                    </div>
                </div>

                <div class="rank-certificate-main relative z-10 flex flex-1 flex-col items-center justify-center py-5">
                    <p class="text-sm font-bold uppercase tracking-[0.3em] text-amber-700">Sertifikat Penghargaan</p>
                    <h2 class="mt-2 text-4xl font-black uppercase tracking-[0.1em] text-indigo-950 sm:text-5xl">Peringkat Kelas</h2>
                    <div class="mt-4 flex items-center gap-3"><span class="h-px w-12 bg-amber-600"></span><span class="size-2 rotate-45 border border-amber-600"></span><span class="text-xs font-medium tracking-[0.12em] text-slate-600">{{ $rankCertificate->certificate_number }}</span><span class="size-2 rotate-45 border border-amber-600"></span><span class="h-px w-12 bg-amber-600"></span></div>
                    <p class="mt-5 text-base text-slate-700">Dengan bangga diberikan kepada</p>
                    <p class="mt-2 font-serif text-4xl font-medium italic tracking-wide text-indigo-950 sm:text-5xl">{{ $rankCertificate->student_name }}</p>
                    <p class="mt-3 text-sm font-medium text-slate-700">NIS {{ $rankCertificate->student_number }} <span class="mx-2 text-amber-700">•</span> {{ $rankCertificate->class_name }}</p>
                    <p class="mt-2 text-sm font-semibold text-slate-700">Tahun Pelajaran {{ $rankCertificate->academic_year ?: $school?->rank_certificate_academic_year ?: $activeAcademicYear?->name ?? '—' }} <span class="mx-2 text-amber-700">•</span> Semester {{ $rankCertificate->semester ?: $school?->rank_certificate_semester ?: 'Ganjil' }}</p>
                    <div class="rank-certificate-award mt-5 rounded-2xl border border-amber-700/25 bg-amber-50/70 px-8 py-4 shadow-sm">
                        <p class="text-xs font-bold uppercase tracking-[0.22em] text-amber-800">Prestasi akademik</p>
                        <p class="mt-1 text-base text-slate-700">Atas dedikasi dan semangat belajar yang membanggakan, meraih</p>
                        <p class="mt-1 text-3xl font-black tracking-wide text-indigo-950 sm:text-4xl">PERINGKAT KE-{{ $rankCertificate->rank }}</p>
                        <p class="mt-1 text-lg font-semibold text-slate-700">di kelas {{ $rankCertificate->class_name }}</p>
                    </div>
                    <p class="rank-certificate-wish mt-3 max-w-2xl text-sm italic leading-6 text-slate-600">Semoga pencapaian ini menjadi awal dari langkah hebat berikutnya. Terus belajar, berkarya, dan raih cita-cita setinggi mungkin.</p>
                </div>

                <div class="rank-certificate-signature relative z-10 mb-6 flex justify-center pb-2 text-center">
                    <div class="w-64">
                        <p class="text-sm text-slate-700">{{ $rankCertificate->signature_text ?: $rankCertificate->issued_at->locale('id')->translatedFormat('d F Y') }}</p>
                        <p class="mt-1 text-sm text-slate-700">Kepala Sekolah</p>
                        <div class="rank-certificate-sign-space h-16"></div>
                        <p class="whitespace-nowrap border-t border-slate-400 pt-2 text-xs font-bold text-slate-900">{{ $rankCertificate->principal_name ?: '________________________' }}</p>
                        @if ($rankCertificate->principal_nip)<p class="rank-certificate-principal-nip mt-1 text-xs text-slate-700">NIP. {{ $rankCertificate->principal_nip }}</p>@endif
                    </div>
                </div>
                <div class="rank-certificate-footer relative z-10 flex flex-wrap items-center justify-between gap-2 border-t pt-2 text-left text-[10px] text-slate-600" style="border-color: #b58b453d"><span>{{ $rankCertificate->certificate_number }}</span><span>CertifyPro · Sertifikat Peringkat Kelas</span></div>
            </div>
        </div>
    </main>
</div>
