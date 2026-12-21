<div class="mx-auto max-w-6xl">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-indigo-600">Dokumen penghargaan</p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Sertifikat peringkat kelas</h1>
            <p class="mt-1 text-xs text-slate-500">Buat dan simpan sertifikat penghargaan siswa kelas X dan XI. Data Prakerin tidak diperlukan.</p>
        </div>
    </div>

    <form wire:submit="create" class="form-card mt-6 space-y-5">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Data siswa</h2>
            <p class="mt-1 text-[11px] text-slate-500">Nama dan identitas yang dimasukkan akan tersimpan bersama sertifikat agar dapat dicetak kembali.</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="field-label">Nama lengkap<input class="field-input" wire:model="studentName" maxlength="255" autocomplete="name" required>@error('studentName')<span class="field-error">{{ $message }}</span>@enderror</label>
            <label class="field-label">NIS<input class="field-input" wire:model="studentNumber" maxlength="30" required>@error('studentNumber')<span class="field-error">{{ $message }}</span>@enderror</label>
            <label class="field-label">Tempat lahir<input class="field-input" wire:model="birthPlace" maxlength="100" required>@error('birthPlace')<span class="field-error">{{ $message }}</span>@enderror</label>
            <label class="field-label">Tanggal lahir<input class="field-input" type="date" wire:model="birthDate" required>@error('birthDate')<span class="field-error">{{ $message }}</span>@enderror</label>
            <label class="field-label">Kelas<input class="field-input" wire:model="className" maxlength="50" placeholder="Contoh: X TKJ 1" required>@error('className')<span class="field-error">{{ $message }}</span>@enderror</label>
            <label class="field-label">Peringkat<input class="field-input" type="number" wire:model="rank" min="1" max="999" placeholder="Contoh: 1" required>@error('rank')<span class="field-error">{{ $message }}</span>@enderror</label>
        </div>
        <div class="flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-[11px] text-slate-500">Tanda tangan kepala sekolah akan diambil dari Pengaturan sekolah saat sertifikat dibuat.</p>
            <button type="submit" wire:loading.attr="disabled" class="primary-button"><span wire:loading.remove wire:target="create">Buat sertifikat</span><span wire:loading wire:target="create">Menyimpan…</span></button>
        </div>
    </form>

    <section class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <div><h2 class="text-sm font-bold text-slate-900">Sertifikat tersimpan</h2><p class="mt-1 text-[11px] text-slate-500">Sertifikat yang sudah dibuat tetap tersedia untuk dicetak ulang.</p></div>
            <span class="rounded-full bg-indigo-50 px-3 py-1 text-[11px] font-semibold text-indigo-700">{{ $rankCertificates->total() }} sertifikat</span>
        </div>
        @if ($rankCertificates->isEmpty())
            <div class="px-5 py-10 text-center text-sm text-slate-500">Belum ada sertifikat peringkat kelas.</div>
        @else
            <div class="overflow-x-auto">
                <table class="data-table w-full min-w-[680px]">
                    <thead><tr><th>Nomor sertifikat</th><th>Siswa</th><th>Kelas</th><th>Peringkat</th><th>Tanggal dibuat</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($rankCertificates as $rankCertificate)
                            <tr wire:key="rank-certificate-{{ $rankCertificate->id }}">
                                <td class="font-medium text-indigo-700">{{ $rankCertificate->certificate_number }}</td>
                                <td><div class="font-semibold text-slate-800">{{ $rankCertificate->student_name }}</div><div class="mt-1 text-[10px] text-slate-500">NIS {{ $rankCertificate->student_number }}</div></td>
                                <td>{{ $rankCertificate->class_name }}</td>
                                <td>Ke-{{ $rankCertificate->rank }}</td>
                                <td>{{ $rankCertificate->issued_at->format('d/m/Y') }}</td>
                                <td class="text-right"><a class="table-action" target="_blank" rel="noopener" href="{{ route('rank-certificates.show', $rankCertificate) }}">Lihat / cetak</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $rankCertificates->links() }}</div>
        @endif
    </section>
</div>
