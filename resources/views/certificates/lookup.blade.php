<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Cari sertifikat · CertifyPro</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="min-h-screen bg-[#f5f7fb] px-4 py-12 text-slate-800">
    <main class="mx-auto max-w-xl rounded-3xl border border-slate-200 bg-white p-7 shadow-xl shadow-slate-200/40 sm:p-10">
        <a href="{{ route('about') }}" class="text-sm font-bold tracking-tight text-slate-900">Certify<span class="text-indigo-600">Pro</span></a>
        <div class="mt-8 flex size-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600"><svg viewBox="0 0 24 24" fill="none" class="size-6" aria-hidden="true"><path d="M10.5 18a7.5 7.5 0 1 1 5.3-2.2M16 16l5 5m-8-9h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></div>
        <p class="mt-5 text-[10px] font-bold uppercase tracking-[0.16em] text-indigo-600">Verifikasi dokumen</p>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Cari sertifikat</h1>
        <p class="mt-2 text-xs leading-6 text-slate-500">Masukkan 8 karakter kode verifikasi yang tercetak di pojok kanan bawah sertifikat.</p>
        <form method="GET" action="{{ route('certificates.lookup') }}" class="mt-7 space-y-3">
            <label for="verification-code" class="field-label">Kode verifikasi
                <input id="verification-code" type="text" name="code" value="{{ $code }}" maxlength="8" minlength="8" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="Contoh: 3E10EF1E" class="field-input mt-2 font-mono uppercase tracking-[0.18em]" required>
            </label>
            @if ($codeError)<p class="text-xs text-rose-600">{{ $codeError }}</p>@endif
            <button type="submit" class="primary-button w-full justify-center">Cari sertifikat</button>
        </form>
        <p class="mt-6 text-[11px] leading-5 text-slate-400">Anda juga dapat memindai QR pada sertifikat untuk membuka hasil verifikasi secara langsung.</p>
    </main>
</body></html>
