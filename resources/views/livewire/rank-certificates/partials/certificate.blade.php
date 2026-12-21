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
                <div class="mt-4 flex items-center gap-3"><span class="h-px w-12 bg-amber-600"></span><span class="size-2 rotate-45 border border-amber-600"></span><span class="text-xs font-semibold tracking-[0.16em] text-slate-700">KODE VERIFIKASI {{ mb_strtoupper(mb_substr($rankCertificate->verification_code, 0, 8)) }}</span><span class="size-2 rotate-45 border border-amber-600"></span><span class="h-px w-12 bg-amber-600"></span></div>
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

            <div class="rank-certificate-signature relative z-10 mb-6 flex w-full items-end justify-center pb-2 text-center">
                <div class="w-72">
                    <p class="text-sm text-slate-700">{{ $rankCertificate->signature_text ?: $rankCertificate->issued_at->locale('id')->translatedFormat('d F Y') }}</p>
                    <p class="mt-1 text-sm text-slate-700">Kepala Sekolah</p>
                    <div class="rank-certificate-sign-space h-16"></div>
                    <p class="whitespace-nowrap border-t border-slate-400 pt-2 text-xs font-bold text-slate-900">{{ $rankCertificate->principal_name ?: '________________________' }}</p>
                    @if ($rankCertificate->principal_nip)<p class="rank-certificate-principal-nip mt-1 text-xs text-slate-700">NIP. {{ $rankCertificate->principal_nip }}</p>@endif
                </div>
                <div class="absolute bottom-0 right-0 flex flex-col items-center">
                    <img src="{{ $qrCode }}" alt="Pindai QR untuk memverifikasi sertifikat {{ $rankCertificate->certificate_number }}" class="shrink-0 bg-white p-1" style="width: 28mm; height: 28mm">
                    <p class="mt-1 text-xs font-semibold text-slate-700">Pindai untuk verifikasi</p>
                </div>
            </div>
            <div class="rank-certificate-footer relative z-10 flex flex-wrap items-center justify-between gap-2 border-t pt-2 text-left text-[10px] text-slate-600" style="border-color: #b58b453d"><span>Verifikasi digital: {{ $verificationUrl }}</span><span class="whitespace-nowrap">No. {{ $rankCertificate->certificate_number }}</span></div>
        </div>
    </div>
</main>
