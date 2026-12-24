<div>
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-indigo-600">Dokumen resmi</p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Sertifikat Prakerin</h1>
            <p class="mt-1 text-xs text-slate-500">Kelola, cetak, dan verifikasi sertifikat peserta didik. Cetak massal maksimal 200 sertifikat.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <select class="search-input min-w-48" wire:model.live="companyFilter" aria-label="Pilih DUDI untuk cetak massal">
                <option value="">Pilih DUDI untuk cetak</option>
                @foreach ($companies as $company)
                    <option value="{{ $company->id }}">{{ $company->name }}</option>
                @endforeach
            </select>
            <button type="button" wire:click="printCompanyCertificates" @disabled($companyFilter === '') class="secondary-button">Cetak sertifikat DUDI</button>
            <button type="button" wire:click="toggleAllCertificates" @disabled($selectableCount === 0) class="secondary-button">
                {{ $allSelectableIdsSelected ? 'Batalkan pilih semua' : 'Pilih semua ('.$selectableCount.')' }}
            </button>
            <button type="button" wire:click="clearSelection" @disabled(count($selectedIds) === 0) class="secondary-button">Kosongkan</button>
            <button type="button" wire:click="deleteSelected" wire:confirm="Hapus {{ count($selectedIds) }} sertifikat terpilih? Tindakan ini tidak dapat dibatalkan." @disabled(count($selectedIds) === 0) class="secondary-button text-rose-600">Hapus pilihan ({{ count($selectedIds) }})</button>
            <a href="{{ $selectedIds ? route('certificates.print-batch', ['ids' => implode(',', $selectedIds)]) : '#' }}" target="_blank" rel="noopener" @class(['secondary-button', 'pointer-events-none opacity-50' => ! $selectedIds]) aria-disabled="{{ $selectedIds ? 'false' : 'true' }}">Cetak pilihan ({{ count($selectedIds) }})</a>
            <a wire:navigate href="{{ route('certificates.create') }}" class="primary-button">＋ Buat sertifikat</a>
        </div>
    </div>
    @include('partials.flash')
    @if ($totalIssued > 200)
        <p class="mt-3 text-[10px] text-amber-700">Ada {{ number_format($totalIssued) }} sertifikat terbit yang sesuai filter. “Pilih semua” memilih maksimal 200 sertifikat terbaru.</p>
    @endif

    <section class="mt-7 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/30">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs font-semibold text-slate-700">{{ number_format($certificates->total()) }} sertifikat</p>
            <div class="flex flex-wrap gap-2">
                <input class="search-input" wire:model.live.debounce.300ms="search" placeholder="Cari nomor, nama, atau NIS...">
                <select class="search-input" wire:model.live="statusFilter">
                    <option value="">Semua status</option>
                    <option value="issued">Terbit</option>
                    <option value="revoked">Dicabut</option>
                </select>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><input type="checkbox" @checked($allSelectableIdsSelected) wire:click="toggleAllCertificates" @disabled($selectableCount === 0) aria-label="Pilih semua sertifikat terbit yang sesuai filter"></th>
                        <th>Nomor sertifikat</th>
                        <th>Peserta didik</th>
                        <th>Mitra industri</th>
                        <th>Tanggal terbit</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($certificates as $certificate)
                        <tr wire:key="certificate-{{ $certificate->id }}">
                            <td>
                                @if ($certificate->status === 'issued')
                                    <input aria-label="Pilih {{ $certificate->certificate_number }} untuk cetak massal" type="checkbox" wire:model.live="selectedIds" value="{{ $certificate->id }}" class="size-4 rounded border-slate-300 text-indigo-600">
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td><div class="font-semibold text-indigo-700">{{ $certificate->certificate_number }}</div><div class="mt-1 text-[10px] text-slate-400">Predikat {{ $certificate->predicate }}</div></td>
                            <td><div class="font-semibold text-slate-800">{{ $certificate->internship->student->name }}</div><div class="mt-1 text-[10px] text-slate-400">{{ $certificate->internship->student->student_number }} · {{ $certificate->internship->student->class_name }}</div></td>
                            <td>{{ $certificate->internship->company->name }}</td>
                            <td>{{ $certificate->issued_at->format('d/m/Y') }}</td>
                            <td><span @class(['status-badge', 'bg-emerald-50 text-emerald-700' => $certificate->status === 'issued', 'bg-rose-50 text-rose-700' => $certificate->status === 'revoked'])>{{ $certificate->status === 'issued' ? 'Terbit' : 'Dicabut' }}</span></td>
                            <td><div class="flex justify-end gap-2"><a class="table-action" target="_blank" rel="noopener" href="{{ route('certificates.show', $certificate) }}">Lihat / cetak</a><button type="button" class="table-action text-rose-600" wire:click="delete({{ $certificate->id }})" wire:confirm="Hapus sertifikat {{ $certificate->certificate_number }}? Tindakan ini tidak dapat dibatalkan.">Hapus</button></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state"><strong>Belum ada sertifikat</strong><span>Selesaikan penilaian dan terbitkan sertifikat Prakerin.</span><a wire:navigate href="{{ route('internships.index') }}" class="mt-3 font-semibold text-indigo-600">Lihat data Prakerin →</a></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($certificates->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">{{ $certificates->links() }}</div>
        @endif
    </section>
</div>
