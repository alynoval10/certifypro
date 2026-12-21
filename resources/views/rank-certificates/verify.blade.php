<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Verifikasi sertifikat peringkat · CertifyPro</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="min-h-screen bg-[#f5f7fb] px-4 py-12 text-slate-800">
    <main class="mx-auto max-w-xl rounded-3xl border border-slate-200 bg-white p-7 shadow-xl shadow-slate-200/40 sm:p-10">
        <a href="{{ route('about') }}" class="text-sm font-bold tracking-tight text-slate-900">Certify<span class="text-indigo-600">Pro</span></a>
        <div class="mt-8 flex size-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600"><svg viewBox="0 0 24 24" fill="none" class="size-6" aria-hidden="true"><path d="m5 12.5 4.2 4.2L19.5 6.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
        <p class="mt-5 text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-700">Sertifikat peringkat kelas valid</p>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Dokumen ini terverifikasi</h1>
        <p class="mt-2 text-xs leading-6 text-slate-500">Sertifikat ini tercatat sebagai penghargaan peringkat kelas {{ $rankCertificate->class_name }} pada Tahun Pelajaran {{ $rankCertificate->academic_year ?: $school?->rank_certificate_academic_year ?? '—' }}, Semester {{ $rankCertificate->semester ?: $school?->rank_certificate_semester ?? 'Ganjil' }}.</p>
        <dl class="mt-7 grid gap-4 rounded-2xl bg-slate-50 p-5 text-xs">
            <div><dt class="text-[10px] text-slate-400">Jenis sertifikat</dt><dd class="mt-1 font-bold text-emerald-700">Peringkat Kelas</dd></div>
            <div><dt class="text-[10px] text-slate-400">Nomor sertifikat</dt><dd class="mt-1 font-bold text-indigo-700">{{ $rankCertificate->certificate_number }}</dd></div>
            <div><dt class="text-[10px] text-slate-400">Kode verifikasi</dt><dd class="mt-1 font-mono font-bold uppercase tracking-wider text-slate-800">{{ mb_strtoupper(mb_substr($rankCertificate->verification_code, 0, 8)) }}</dd></div>
            <div><dt class="text-[10px] text-slate-400">Nama siswa</dt><dd class="mt-1 font-semibold text-slate-800">{{ $rankCertificate->student_name }}</dd></div>
            <div><dt class="text-[10px] text-slate-400">Kelas</dt><dd class="mt-1 font-medium text-slate-700">{{ $rankCertificate->class_name }}</dd></div>
            <div><dt class="text-[10px] text-slate-400">Peringkat</dt><dd class="mt-1 font-medium text-slate-700">Ke-{{ $rankCertificate->rank }}</dd></div>
            <div><dt class="text-[10px] text-slate-400">Tahun pelajaran</dt><dd class="mt-1 font-medium text-slate-700">{{ $rankCertificate->academic_year ?: $school?->rank_certificate_academic_year ?? '—' }}</dd></div>
            <div><dt class="text-[10px] text-slate-400">Semester</dt><dd class="mt-1 font-medium text-slate-700">{{ $rankCertificate->semester ?: $school?->rank_certificate_semester ?? 'Ganjil' }}</dd></div>
            <div><dt class="text-[10px] text-slate-400">Tanggal terbit</dt><dd class="mt-1 font-medium text-slate-700">{{ $rankCertificate->issued_at->format('d M Y') }}</dd></div>
        </dl>
        <a href="{{ route('certificates.lookup') }}" class="mt-6 inline-flex text-xs font-semibold text-indigo-600">Cari sertifikat lain →</a>
    </main>
</body></html>
