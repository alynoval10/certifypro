<div>
    <style>
        @page { size: A4 landscape; margin: 7mm; }
        .certificate-sheet { width: min(100%, 1180px); min-height: 690px; }
        .certificate-frame { background: linear-gradient(135deg, var(--template-primary, #1e1b4b), var(--template-accent, #b58b45) 18%, var(--template-primary, #1e1b4b) 49%, var(--template-accent, #b58b45) 78%, var(--template-primary, #1e1b4b)); padding: 9px; }
        .certificate-inner { background: #fffefa; border: 1px solid var(--template-accent, #d8c18d); min-height: 672px; position: relative; overflow: hidden; }
        .certificate-inner::before, .certificate-inner::after { content: ""; position: absolute; width: 170px; height: 170px; border: 1px solid color-mix(in srgb, var(--template-accent, #b58b45) 20%, transparent); border-radius: 50%; pointer-events: none; }
        .certificate-inner::before { left: -92px; top: -92px; box-shadow: 0 0 0 12px color-mix(in srgb, var(--template-accent, #b58b45) 5%, transparent), 0 0 0 24px color-mix(in srgb, var(--template-accent, #b58b45) 5%, transparent); }
        .certificate-inner::after { right: -92px; bottom: -92px; box-shadow: 0 0 0 12px color-mix(in srgb, var(--template-accent, #b58b45) 5%, transparent), 0 0 0 24px color-mix(in srgb, var(--template-accent, #b58b45) 5%, transparent); }
        .certificate-back { width: min(100%, 1180px); min-height: 690px; }
        @media print {
            html, body { background: #fff !important; }
            body { padding: 0 !important; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .certificate-sheet { width: 283mm !important; height: 190mm; min-height: 0; max-width: none !important; }
            .certificate-frame { height: 190mm; box-sizing: border-box; padding: 2.5mm; }
            .certificate-inner { min-height: 0; height: 185mm; }
            .certificate-sheet .certificate-inner { padding: 4mm 8mm !important; }
            .certificate-front-main { padding-top: 1mm !important; padding-bottom: 1mm !important; }
            .certificate-front-main .mt-5 { margin-top: 2mm !important; }
            .certificate-front-main .mt-3 { margin-top: 1.5mm !important; }
            .certificate-front-main .mt-2 { margin-top: 1mm !important; }
            .certificate-front-signatures { padding-bottom: 1mm !important; }
            .certificate-front-signatures > div > div { height: 12mm !important; }
            .certificate-back { width: 283mm !important; min-height: 0; height: 190mm; max-width: none !important; }
            .certificate-back .certificate-inner { padding: 4mm 8mm !important; }
            .certificate-back-heading { padding-bottom: 2mm !important; }
            .certificate-back-heading p { font-size: 12px !important; }
            .certificate-back-meta { margin-top: 2mm !important; padding: 2mm 3mm !important; font-size: 12px !important; }
            .certificate-back-scores { margin-top: 3mm !important; }
            .certificate-back-scores table { font-size: 12px !important; }
            .certificate-back-scores th { padding: 2mm 3mm !important; }
            .certificate-back-scores td { padding: 2mm 3mm !important; }
            .certificate-back-scores td span { margin-top: 0 !important; font-size: 10px !important; line-height: 1.25 !important; }
            .certificate-back-average { margin-top: 3mm !important; padding: 2mm 3mm !important; }
            .certificate-back-average > div > p:first-child { font-size: 12px !important; }
            .certificate-back-average > div > p:last-child { font-size: 13px !important; }
            .certificate-back-note { margin-top: 2mm !important; padding: 2mm 3mm !important; }
            .certificate-back-signatures { margin-top: 8mm !important; padding-top: 3mm !important; font-size: 12px !important; }
            .certificate-back-signatures > div > div { height: 18mm !important; }
            .certificate-back-signatures > div > p { padding-top: 1mm !important; font-size: 12px !important; }
            .certificate-back-signatures > div > p.mt-1 { margin-top: 0.5mm !important; padding-top: 0 !important; font-size: 10px !important; }
            .certificate-back-footer { margin-top: auto !important; padding-top: 1mm !important; font-size: 9px !important; }
            @if (($printSide ?? 'both') === 'both')
                .certificate-back { break-before: page; page-break-before: always; }
            @endif
            .no-print { display: none !important; }
            .certificate-inner, .certificate-frame { break-inside: avoid; }
        }
    </style>
    @unless ($batchMode ?? false)
        <div class="no-print mx-auto mb-5 flex max-w-5xl flex-col gap-3 rounded-2xl border border-indigo-100 bg-white p-4 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <a wire:navigate href="{{ route('certificates.index') }}" class="back-link">← Kembali ke daftar</a>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ $verificationUrl }}" target="_blank" class="secondary-button">Lihat verifikasi</a>
                    <select class="search-input" wire:model.live="printSide" aria-label="Pilih sisi sertifikat untuk dicetak"><option value="front">Depan saja</option><option value="back">Belakang saja</option><option value="both">Depan dan belakang</option></select>
                    <button type="button" onclick="window.print()" class="primary-button">Cetak {{ $printSide === 'both' ? 'depan & belakang' : ($printSide === 'front' ? 'depan' : 'belakang') }}</button>
                </div>
            </div>
            <div class="flex flex-wrap gap-x-5 gap-y-2 border-t border-slate-100 pt-3">
                @if ($printSide !== 'back')
                    <label class="flex items-center gap-2 text-[11px] text-slate-600"><input type="checkbox" wire:model.live="showFrontCompanyLeader" class="size-4 rounded border-slate-300 text-indigo-600">Cantumkan pimpinan DUDI di bagian depan</label>
                @endif
                @if ($printSide !== 'front')
                    <label class="flex items-center gap-2 text-[11px] text-slate-600"><input type="checkbox" wire:model.live="showBackDudiMentor" class="size-4 rounded border-slate-300 text-indigo-600">Cantumkan pembimbing DUDI di bagian belakang</label>
                @endif
            </div>
        </div>
    @endunless
    @if (($printSide ?? 'both') !== 'back')
    <main class="certificate-sheet mx-auto">
        <div class="certificate-frame shadow-xl shadow-slate-300/70" style="--template-primary: {{ $template?->primary_color ?? '#1e1b4b' }}; --template-accent: {{ $template?->accent_color ?? '#b58b45' }}">
            <div class="certificate-inner flex flex-col px-8 py-7 text-center sm:px-14 sm:py-9">
                @if ($certificate->status === 'revoked')<div class="absolute right-7 top-7 z-10 rotate-6 rounded border-2 border-rose-600 px-3 py-2 text-xs font-black uppercase tracking-[0.2em] text-rose-600">Dicabut</div>@endif
                <div class="relative z-10 flex items-center justify-center gap-4 border-b pb-5" style="border-color: color-mix(in srgb, var(--template-accent) 28%, transparent)">
                    @if ($school?->logo_path)<img src="{{ Storage::disk('public')->url($school->logo_path) }}" alt="Logo {{ $school->school_name }}" class="size-20 object-contain">@else<span class="flex size-16 items-center justify-center rounded-full border text-xl font-extrabold" style="border-color: var(--template-accent); color: var(--template-primary)">{{ mb_strtoupper(mb_substr($school?->school_name ?? 'CP', 0, 2)) }}</span>@endif
                    <div class="text-left"><p class="text-xs font-bold uppercase tracking-[0.2em]" style="color: var(--template-accent)">Dokumen resmi sekolah{{ $school?->npsn ? ' · NPSN '.$school->npsn : '' }}</p><h1 class="mt-1 text-xl font-extrabold uppercase tracking-[0.06em] sm:text-3xl" style="color: var(--template-primary)">{{ $school?->school_name ?? 'Nama Sekolah' }}</h1>@if ($school?->address)<p class="mt-1 max-w-2xl text-xs text-slate-600">{{ $school->address }}{{ $school->phone ? ' · '.$school->phone : '' }}</p>@endif</div>
                </div>
                <div class="certificate-front-main relative z-10 flex flex-1 flex-col items-center justify-center py-5">
                    <p class="text-sm font-bold uppercase tracking-[0.3em]" style="color: var(--template-accent)">Sertifikat</p>
                    <h2 class="mt-2 text-3xl font-black uppercase tracking-[0.1em] sm:text-5xl" style="color: var(--template-primary)">{{ $template?->front_heading ?? 'Sertifikat Praktik Kerja Industri' }}</h2>
                    <div class="mt-4 flex items-center gap-3"><span class="h-px w-12" style="background: var(--template-accent)"></span><span class="size-2 rotate-45 border bg-[#fffefa]" style="border-color: var(--template-accent)"></span><span class="text-xs font-medium tracking-[0.12em] text-slate-600">{{ $certificate->certificate_number }}</span><span class="size-2 rotate-45 border bg-[#fffefa]" style="border-color: var(--template-accent)"></span><span class="h-px w-12" style="background: var(--template-accent)"></span></div>
                    <p class="mt-5 text-base text-slate-700">{{ $template?->front_subheading ?? 'Dengan ini menerangkan bahwa' }}</p>
                    <p class="mt-2 text-4xl font-bold tracking-wide text-slate-900 sm:text-5xl">{{ $certificate->internship->student->name }}</p>
                    <p class="mt-3 text-sm font-medium text-slate-700">NIS / NISN <strong class="text-slate-900">{{ $certificate->internship->student->student_number }}</strong><span class="mx-2" style="color: var(--template-accent)">•</span>{{ $certificate->internship->student_class_at_placement ?: $certificate->internship->student->schoolClass?->name ?? $certificate->internship->student->class_name }}<span class="mx-2" style="color: var(--template-accent)">•</span>{{ $certificate->internship->student_major_at_placement ?: $certificate->internship->student->majorRelation?->name ?? $certificate->internship->student->major }}</p>
                    <p class="mx-auto mt-5 max-w-4xl text-base leading-7 text-slate-800">{{ $certificate->description ?: 'Telah menyelesaikan kegiatan Praktik Kerja Industri dengan baik.' }} Kegiatan dilaksanakan di <strong class="text-indigo-950">{{ $certificate->internship->company->name }}</strong>, pada {{ $certificate->internship->start_date->format('d/m/Y') }} sampai {{ $certificate->internship->end_date->format('d/m/Y') }}.</p>
                    <p class="mt-3 text-sm font-medium text-slate-700">Tahun ajaran <strong class="text-slate-900">{{ $certificate->internship->academicYear?->name ?? $certificate->internship->academic_year }}</strong></p>
                </div>
                <div class="certificate-front-signatures relative z-10 mx-auto grid w-full max-w-3xl grid-cols-3 items-end gap-4 pb-4 text-center">
                    <div><div class="flex h-10 flex-col justify-end">@if ($showFrontCompanyLeader ?? true)<p class="text-xs text-slate-700">{{ $template?->front_company_sign_label ?? 'Pimpinan DUDI' }}</p>@endif</div><div class="h-16"></div><p @class(['whitespace-nowrap border-t border-slate-400 pt-2 text-xs font-bold text-slate-900' => $showFrontCompanyLeader ?? true, 'whitespace-nowrap pt-2 text-xs font-bold text-slate-900' => ! ($showFrontCompanyLeader ?? true)])>{{ ($showFrontCompanyLeader ?? true) ? ($certificate->internship->company->leader_name ?: '________________________') : '' }}</p><p class="invisible mt-1 text-xs">NIP.</p></div>
                    <div class="flex flex-col items-center"><img src="{{ $qrCode }}" alt="Pindai QR untuk memverifikasi sertifikat {{ $certificate->certificate_number }}" class="shrink-0 bg-white p-1" style="width: 28mm; height: 28mm"><p class="mt-1 text-xs font-semibold text-slate-700">Pindai untuk verifikasi</p><p class="mt-1 text-xs text-slate-600">Terbit {{ $certificate->issued_at->format('d/m/Y') }}</p></div>
                    <div><div class="flex h-10 flex-col justify-end">@if ($school?->certificate_signature_text)<p class="text-xs text-slate-700">{{ $school->certificate_signature_text }}</p>@endif<p class="text-xs text-slate-700">{{ $template?->front_school_sign_label ?? 'Kepala Sekolah' }}</p></div><div class="h-16"></div><p class="whitespace-nowrap border-t border-slate-400 pt-2 text-xs font-bold text-slate-900">{{ $school?->principal_name ?? '________________________' }}</p><p class="mt-1 text-xs text-slate-700">NIP. {{ $school?->principal_nip ?: '........................................' }}</p></div>
                </div>
                <div class="relative z-10 flex flex-wrap items-center justify-between gap-2 border-t pt-2 text-left text-[10px] text-slate-600" style="border-color: color-mix(in srgb, var(--template-accent) 24%, transparent)"><span>Verifikasi digital: {{ $verificationUrl }}</span><span>Kode {{ mb_strtoupper(mb_substr($certificate->verification_code, 0, 8)) }}</span></div>
            </div>
        </div>
    </main>
    @endif
    @if (($printSide ?? 'both') !== 'front')
    <main @class(['certificate-back mx-auto', 'mt-6 sm:mt-8' => ($printSide ?? 'both') === 'both'])>
        <div class="certificate-frame h-full shadow-xl shadow-slate-300/70" style="--template-primary: {{ $template?->primary_color ?? '#1e1b4b' }}; --template-accent: {{ $template?->accent_color ?? '#b58b45' }}"><div class="certificate-inner flex h-full flex-col px-8 py-7 sm:px-14 sm:py-9">
            <div class="certificate-back-heading flex items-center justify-between gap-4 border-b pb-4" style="border-color: color-mix(in srgb, var(--template-accent) 28%, transparent)"><div><p class="text-[11px] font-bold uppercase tracking-[0.2em]" style="color: var(--template-accent)">Lampiran sertifikat</p><h2 class="mt-1 text-xl font-extrabold uppercase tracking-[0.08em]" style="color: var(--template-primary)">{{ $template?->back_heading ?? 'Rincian Penilaian Prakerin' }}</h2></div><p class="text-right text-[11px] font-semibold text-slate-600">{{ $certificate->certificate_number }}</p></div>
            <div class="certificate-back-meta mt-4 grid gap-2 rounded-xl bg-slate-50 px-4 py-3 text-[12px] sm:grid-cols-2"><p><span class="text-slate-600">Nama peserta:</span> <strong>{{ $certificate->internship->student->name }}</strong></p><p><span class="text-slate-600">NIS / NISN:</span> <strong>{{ $certificate->internship->student->student_number }}</strong></p><p><span class="text-slate-600">Kelas / jurusan:</span> <strong>{{ $certificate->internship->student_class_at_placement ?: $certificate->internship->student->schoolClass?->name ?? $certificate->internship->student->class_name }} · {{ $certificate->internship->student_major_at_placement ?: $certificate->internship->student->majorRelation?->name ?? $certificate->internship->student->major }}</strong></p><p><span class="text-slate-600">Mitra industri:</span> <strong>{{ $certificate->internship->company->name }}</strong></p></div>
            @php($certificateScores = $certificate->internship->scores->filter(fn ($score) => $score->score !== null && $score->component?->is_active)->sortBy(fn ($score) => $score->component?->sort_order))
            @if ($certificateScores->isEmpty())
                @php($certificateScores = $certificate->internship->scores->filter(fn ($score) => $score->score !== null)->sortBy(fn ($score) => $score->component?->sort_order))
            @endif
            <div class="certificate-back-scores mt-5 overflow-hidden rounded-xl border border-slate-200"><table class="w-full text-left text-[11px]"><thead class="text-white" style="background: var(--template-primary)"><tr><th class="px-4 py-3">Aspek penilaian</th><th class="px-4 py-3 text-right">Nilai (0–100)</th></tr></thead><tbody class="divide-y divide-slate-100">@forelse ($certificateScores as $score)<tr><td class="px-4 py-2.5 font-semibold text-slate-800">{{ $score->component?->name ?? 'Aspek penilaian' }}@if ($score->component?->description())<span class="mt-1 block text-[10px] font-normal leading-4 text-slate-600">{{ $score->component->description() }}</span>@endif</td><td class="px-4 py-2.5 text-right text-[12px] font-bold text-slate-900">{{ number_format((float) $score->score, 2, ',', '.') }}</td></tr>@empty<tr><td colspan="2" class="px-4 py-6 text-center text-slate-500">Sertifikat ini menggunakan format nilai lama; rincian komponen tidak tersedia.</td></tr>@endforelse</tbody></table></div>
            <div class="certificate-back-average mt-4 flex flex-wrap items-center justify-between gap-4 rounded-xl border px-5 py-4" style="border-color: color-mix(in srgb, var(--template-accent) 38%, transparent); background: color-mix(in srgb, var(--template-accent) 9%, white)"><div><p class="text-[11px] font-bold uppercase tracking-[0.15em]" style="color: var(--template-primary)">Rata-rata lima aspek</p><p class="mt-1 text-[12px] text-slate-700">Predikat {{ $certificate->predicate }}</p></div><p class="text-3xl font-black tracking-tight" style="color: var(--template-primary)">{{ $certificate->internship->score !== null ? number_format((float) $certificate->internship->score, 2, ',', '.') : '—' }}<span class="ml-1 text-sm font-semibold text-slate-500">/ 100</span></p></div>
            @if ($certificate->internship->final_note)<div class="certificate-back-note mt-4 rounded-xl border border-slate-200 px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Catatan pembimbing</p><p class="mt-1 text-[12px] leading-5 text-slate-700">{{ $certificate->internship->final_note }}</p></div>@endif
            <div class="certificate-back-signatures mt-auto pt-6 text-center text-[11px] text-slate-700" style="display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 8mm;">
                <div class="mx-auto w-full" style="max-width: 70mm;">@if ($showBackDudiMentor ?? true)<p class="font-medium">{{ $template?->back_mentor_sign_label ?? 'Pembimbing DUDI' }}</p>@endif<div class="h-16"></div><p @class(['border-t border-slate-400 pt-2 text-[12px] font-bold text-slate-900' => $showBackDudiMentor ?? true, 'pt-2 text-[12px] font-bold text-slate-900' => ! ($showBackDudiMentor ?? true)])>{{ ($showBackDudiMentor ?? true) ? ($certificate->internship->mentor_name ?: $certificate->internship->company->mentor_name ?: '________________________') : '' }}</p></div>
                <div class="mx-auto w-full" style="max-width: 70mm;"><p class="font-medium">Kepala Program Keahlian TKJ</p><div class="h-16"></div><p class="border-t border-slate-400 pt-2 text-[12px] font-bold text-slate-900">{{ $school?->program_head_name ?: '________________________' }}</p><p class="mt-1 text-[10px] text-slate-700">NIP. {{ $school?->program_head_nip ?: '........................................' }}</p></div>
            </div>
            <div class="certificate-back-footer mt-3 border-t border-amber-700/20 pt-2 text-[10px] text-slate-600">Lampiran sah sebagai satu kesatuan dengan {{ $certificate->certificate_number }} · {{ $verificationUrl }}</div>
        </div></div>
    </main>
    @endif
    @unless ($batchMode ?? false)
    @if ($certificate->status === 'issued')
        <section class="no-print mx-auto mt-5 max-w-5xl rounded-2xl border border-rose-200 bg-white p-5"><h2 class="text-xs font-bold text-rose-700">Cabut sertifikat</h2><p class="mt-1 text-[10px] text-slate-500">Pencabutan menandai sertifikat tidak berlaku pada halaman verifikasi.</p><form wire:submit="revoke" class="mt-3 flex flex-col gap-2 sm:flex-row"><input class="field-input flex-1" wire:model="revokeReason" maxlength="1000" placeholder="Alasan pencabutan" required>@error('revokeReason')<span class="field-error">{{ $message }}</span>@enderror<button type="submit" wire:confirm="Cabut sertifikat ini? Tindakan ini tidak dapat dibatalkan." class="rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-rose-700">Cabut sertifikat</button></form></section>
    @elseif ($certificate->revoke_reason)
        <section class="no-print mx-auto mt-5 max-w-5xl rounded-2xl border border-rose-200 bg-rose-50 p-5 text-xs text-rose-800"><strong>Alasan pencabutan:</strong> {{ $certificate->revoke_reason }}</section>
    @endif
    @endunless
</div>
