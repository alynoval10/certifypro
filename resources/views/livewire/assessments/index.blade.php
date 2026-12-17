<div>
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-indigo-600">Penilaian Prakerin</p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Nilai peserta didik</h1>
            <p class="mt-1 text-xs text-slate-500">Isi satu nilai 0–100 untuk setiap aspek. Nilai akhir adalah rata-rata kelima aspek.</p>
        </div>
    </div>
    @include('partials.flash')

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

        @if ($components->isEmpty())
            <div class="p-8 text-center text-xs text-slate-500">Rubrik penilaian belum tersedia.</div>
        @elseif ($internships->isEmpty())
            <div class="p-8 text-center text-xs text-slate-500">Belum ada penempatan Prakerin pada tahun ajaran ini.</div>
        @else
            <div class="overflow-x-auto">
                <table class="data-table min-w-[1250px]">
                    <thead>
                        <tr>
                            <th class="sticky left-0 z-10 min-w-56 bg-slate-50">Peserta didik</th>
                            @foreach ($components as $component)
                                <th class="min-w-44 text-center">
                                    {{ $component->name }}
                                    <span class="mt-1 block text-[9px] font-normal leading-4 text-slate-500">{{ $component->description() }}</span>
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
