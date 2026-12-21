<div class="mx-auto max-w-6xl">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-indigo-600">Dokumen penghargaan</p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Sertifikat peringkat kelas</h1>
            <p class="mt-1 text-xs text-slate-500">Pilih siswa aktif kelas X atau XI dari data peserta didik. Data Prakerin tidak diperlukan.</p>
        </div>
    </div>
    @include('partials.flash')

    <form wire:submit="save" class="form-card mt-6 space-y-5">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Data siswa</h2>
            <p class="mt-1 text-[11px] text-slate-500">Pilih siswa dari daftar. Identitasnya akan terisi otomatis dan disimpan bersama sertifikat.</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="field-label sm:col-span-2">Nama siswa
                <select class="field-input" wire:model.live="studentId" required>
                    <option value="">Pilih siswa kelas X atau XI</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}">{{ $student->name }} · NIS {{ $student->student_number }} · {{ $student->class_name }}</option>
                    @endforeach
                </select>
                @error('studentId')<span class="field-error">{{ $message }}</span>@enderror
                @if ($students->isEmpty())<p class="mt-1 text-[10px] font-normal text-amber-700">Belum ada siswa aktif kelas X atau XI. Tambahkan atau impor data di <a class="font-semibold underline" href="{{ route('students.index') }}">Peserta didik</a>.</p>@endif
            </label>
            @if ($selectedStudent)
                <div class="sm:col-span-2 grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs sm:grid-cols-2">
                    <p><span class="text-slate-500">NIS:</span> <strong>{{ $selectedStudent->student_number }}</strong></p>
                    <p><span class="text-slate-500">Kelas:</span> <strong>{{ $selectedStudent->class_name }}</strong></p>
                </div>
            @endif
            <label class="field-label">Peringkat<input class="field-input" type="number" wire:model="rank" min="1" max="999" placeholder="Contoh: 1" required>@error('rank')<span class="field-error">{{ $message }}</span>@enderror</label>
        </div>
        <div class="flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-[11px] text-slate-500">Tanda tangan kepala sekolah diambil dari Pengaturan sekolah saat sertifikat dibuat.</p>
            <button type="submit" wire:loading.attr="disabled" @disabled(! $selectedStudent) class="primary-button"><span wire:loading.remove wire:target="save">Buat sertifikat</span><span wire:loading wire:target="save">Menyimpan…</span></button>
        </div>
    </form>

    <section class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div><h2 class="text-sm font-bold text-slate-900">Sertifikat tersimpan</h2><p class="mt-1 text-[11px] text-slate-500">Sertifikat yang sudah dibuat tetap tersedia untuk dicetak ulang.</p><span class="mt-2 inline-flex rounded-full bg-indigo-50 px-3 py-1 text-[11px] font-semibold text-indigo-700">{{ $rankCertificates->total() }} sertifikat</span></div>
            @if ($rankCertificates->isNotEmpty())
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="selectAll" class="secondary-button">Pilih semua sertifikat</button>
                    <button type="button" wire:click="clearSelection" class="secondary-button">Kosongkan</button>
                    <button type="button" wire:click="printSelected" @disabled($selectedRankCertificateIds === []) class="primary-button">Cetak pilihan ({{ count($selectedRankCertificateIds) }})</button>
                </div>
            @endif
        </div>
        @if ($rankCertificates->isEmpty())
            <div class="px-5 py-10 text-center text-sm text-slate-500">Belum ada sertifikat peringkat kelas.</div>
        @else
            <div class="overflow-x-auto">
                <table class="data-table w-full min-w-[720px]">
                    <thead><tr><th class="w-10"><span class="sr-only">Pilih</span></th><th>Nomor sertifikat</th><th>Siswa</th><th>Kelas</th><th>Peringkat</th><th>Tanggal dibuat</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($rankCertificates as $rankCertificate)
                            <tr wire:key="rank-certificate-{{ $rankCertificate->id }}">
                                <td><input type="checkbox" wire:model.live="selectedRankCertificateIds" value="{{ $rankCertificate->id }}" aria-label="Pilih sertifikat {{ $rankCertificate->certificate_number }}" class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"></td>
                                <td class="font-medium text-indigo-700">{{ $rankCertificate->certificate_number }}</td>
                                <td><div class="font-semibold text-slate-800">{{ $rankCertificate->student_name }}</div><div class="mt-1 text-[10px] text-slate-500">NIS {{ $rankCertificate->student_number }}</div></td>
                                <td>{{ $rankCertificate->class_name }}</td>
                                <td>Ke-{{ $rankCertificate->rank }}</td>
                                <td>{{ $rankCertificate->issued_at->format('d/m/Y') }}</td>
                                <td><div class="flex justify-end gap-2"><a class="table-action" target="_blank" rel="noopener" href="{{ route('rank-certificates.show', $rankCertificate) }}">Lihat / cetak</a><button type="button" class="table-action text-rose-600" wire:click="delete({{ $rankCertificate->id }})" wire:confirm="Hapus sertifikat {{ $rankCertificate->certificate_number }}? Tindakan ini tidak dapat dibatalkan.">Hapus</button></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $rankCertificates->links() }}</div>
        @endif
    </section>
</div>
