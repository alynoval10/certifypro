<div>
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-indigo-600">Penilaian Prakerin</p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Nilai peserta didik</h1>
            <p class="mt-1 text-xs text-slate-500">Isi satu nilai 0–100 untuk setiap aspek. Nilai akhir adalah rata-rata kelima aspek.</p>
        </div>
    </div>
    @include('partials.flash')

    @if ($importSummary)
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-800">
            Impor selesai: {{ $importSummary['imported'] }} peserta diperbarui, {{ $importSummary['skipped'] }} baris dilewati.
            @if ($importSummary['errors'])
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($importSummary['errors'] as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <section class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Input nilai</h2>
                <p class="mt-1 text-[10px] text-slate-500">Lengkapi semua aspek agar rata-rata tampil dan dapat digunakan untuk sertifikat.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <select class="search-input" wire:model.live="academicYearId" aria-label="Tahun ajaran">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}">{{ $year->name }}{{ $year->is_active ? ' · Aktif' : '' }}</option>
                    @endforeach
                </select>
                <input class="search-input" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau NIS siswa...">
            </div>
        </div>

        @if (! $rubricReady)
            <div class="p-8 text-center text-xs text-amber-800">Rubrik lima aspek belum diterapkan pada database. Admin perlu menjalankan migrasi aplikasi.</div>
        @elseif ($internships->isEmpty())
            <div class="p-8 text-center text-xs text-slate-500">Belum ada penempatan Prakerin pada tahun ajaran ini.</div>
        @else
            <div class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/70 p-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-800">Impor / ekspor Excel</p>
                    <p class="mt-1 text-[10px] text-slate-500">Ekspor nilai tahun ajaran terpilih, edit lima kolom aspek, lalu impor kembali. Sel nilai kosong tidak mengubah nilai tersimpan.</p>
                    <p wire:loading wire:target="spreadsheet" class="mt-1 text-[10px] text-indigo-600">Mengunggah berkas…</p>
                    @error('spreadsheet')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <button type="button" wire:click="exportSpreadsheet" wire:loading.attr="disabled" class="secondary-button">Ekspor Excel</button>
                    <form wire:submit="importSpreadsheet" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <input class="search-input max-w-xs" type="file" wire:model="spreadsheet" accept=".xlsx" required aria-label="Berkas nilai Excel">
                        <button class="primary-button" type="submit" wire:loading.attr="disabled" wire:target="importSpreadsheet,spreadsheet">Impor Excel</button>
                    </form>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table min-w-[1250px]">
                    <thead>
                        <tr>
                            <th class="sticky left-0 z-10 min-w-56 bg-slate-50">Peserta didik</th>
                            @foreach ($components as $component)
                                <th class="min-w-44 text-center">
                                    {{ $component->name }}
                                    <span class="mt-1 block text-[9px] font-normal text-slate-400">Nilai 0–100</span>
                                </th>
                            @endforeach
                            <th class="min-w-28 text-center">Rata-rata</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($internships as $internship)
                            <tr wire:key="assessment-{{ $internship->id }}">
                                <td class="sticky left-0 z-10 bg-white">
                                    <div class="font-semibold text-slate-800">{{ $internship->student->name }}</div>
                                    <div class="mt-1 text-[10px] text-slate-400">{{ $internship->student->student_number }} · {{ $internship->student->schoolClass?->name ?? $internship->student->class_name }}</div>
                                    <div class="mt-1 text-[9px] text-slate-400">{{ $internship->company->name }}</div>
                                </td>
                                @foreach ($components as $component)
                                    <td class="text-center">
                                        <input class="field-input mx-auto max-w-24 text-center" type="number" wire:model.blur="scores.{{ $internship->id }}.{{ $component->id }}" min="0" max="100" step="0.01" aria-label="Nilai {{ $component->name }} untuk {{ $internship->student->name }}">
                                        @error('scores.'.$internship->id.'.'.$component->id)<span class="field-error">{{ $message }}</span>@enderror
                                    </td>
                                @endforeach
                                <td class="text-center">
                                    @if ($internship->scores->whereIn('score_component_id', $components->pluck('id'))->whereNotNull('score')->count() === $components->count())
                                        <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-700">{{ number_format((float) $internship->score, 2, ',', '.') }}</span>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col justify-between gap-3 border-t border-slate-100 p-4 sm:flex-row sm:items-center">
                <div class="text-[10px] text-slate-500">{{ $internships->links() }}</div>
                <button wire:click="saveScores" wire:loading.attr="disabled" class="primary-button">
                    <span wire:loading.remove wire:target="saveScores">Simpan nilai tahun ini</span>
                    <span wire:loading wire:target="saveScores">Menyimpan nilai…</span>
                </button>
            </div>
        @endif
    </section>
</div>
