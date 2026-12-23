<div>
    <div><p class="text-[10px] font-bold uppercase tracking-[0.16em] text-indigo-600">Pengaturan akademik</p><h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Data akademik</h1><p class="mt-1 text-xs text-slate-500">Kelola kelas, jurusan, tahun ajaran, dan kriteria penilaian.</p></div>
    @include('partials.flash')
    <div class="mt-7 grid gap-5 xl:grid-cols-2">
        <section id="kelas" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div class="flex items-start justify-between gap-4"><div><h2 class="text-sm font-bold text-slate-900">Kelas</h2><p class="mt-1 text-[10px] text-slate-500">Pilihan peserta didik.</p></div><span class="rounded-full bg-indigo-50 px-2.5 py-1 text-[10px] font-semibold text-indigo-700">{{ $classes->count() }} kelas</span></div>
            <form wire:submit="addClass" class="mt-4 flex gap-2"><div class="min-w-0 flex-1"><input class="field-input" wire:model="className" placeholder="Contoh: XII RPL 1" maxlength="50" required>@error('className')<span class="field-error">{{ $message }}</span>@enderror</div><button class="primary-button" type="submit">Tambah</button></form>
            <div class="mt-4 divide-y divide-slate-100">
                @forelse ($classes as $class)
                    <div wire:key="class-{{ $class->id }}" class="flex items-center gap-3 py-3">
                        <input type="checkbox" wire:model="selectedClassIds" value="{{ $class->id }}" aria-label="Pilih kelas {{ $class->name }}" @disabled($class->students_count > 0) class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-40">
                        <span class="min-w-0 flex-1"><span class="block text-xs font-semibold text-slate-800">{{ $class->name }}</span><span class="mt-1 block text-[10px] text-slate-400">{{ $class->students_count }} peserta didik{{ $class->students_count > 0 ? ' · tidak dapat dihapus' : '' }}</span></span>
                        @if ($class->students_count === 0)
                            <button type="button" class="table-action text-rose-600" wire:click="deleteClass({{ $class->id }})" wire:confirm="Hapus kelas {{ $class->name }}?">Hapus</button>
                        @endif
                    </div>
                @empty
                    <p class="py-5 text-center text-xs text-slate-400">Belum ada kelas.</p>
                @endforelse
            </div>
            @if ($classes->isNotEmpty())
                <div class="mt-3 border-t border-slate-100 pt-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-[10px] text-slate-500">{{ count($selectedClassIds) }} kelas dipilih</p>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="table-action text-indigo-600" wire:click="selectDeletableClasses">Pilih semua yang bisa dihapus</button>
                            <button type="button" class="table-action" wire:click="clearSelectedClasses" @disabled(count($selectedClassIds) === 0)>Batal pilih</button>
                            <button type="button" class="table-action text-rose-600" wire:click="deleteSelectedClasses" wire:confirm="Hapus semua kelas yang dicentang? Kelas yang masih dipakai peserta didik akan dilewati." wire:loading.attr="disabled" wire:target="deleteSelectedClasses" @disabled(count($selectedClassIds) === 0)>Hapus pilihan</button>
                        </div>
                    </div>
                    @error('selectedClassIds')<p class="field-error mt-2">{{ $message }}</p>@enderror
                </div>
            @endif
        </section>
        <section id="jurusan" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div class="flex items-start justify-between gap-4"><div><h2 class="text-sm font-bold text-slate-900">Jurusan / program keahlian</h2><p class="mt-1 text-[10px] text-slate-500">Pilihan program keahlian peserta didik.</p></div><span class="rounded-full bg-indigo-50 px-2.5 py-1 text-[10px] font-semibold text-indigo-700">{{ $majors->count() }} jurusan</span></div>
            <form wire:submit="addMajor" class="mt-4 flex gap-2"><div class="min-w-0 flex-1"><input class="field-input" wire:model="majorName" placeholder="Rekayasa Perangkat Lunak" maxlength="120" required>@error('majorName')<span class="field-error">{{ $message }}</span>@enderror</div><button class="primary-button" type="submit">Tambah</button></form>
            <div class="mt-4 divide-y divide-slate-100">
                @forelse ($majors as $major)
                    <div wire:key="major-{{ $major->id }}" class="flex items-center gap-3 py-3">
                        <input type="checkbox" wire:model="selectedMajorIds" value="{{ $major->id }}" aria-label="Pilih jurusan {{ $major->name }}" @disabled($major->students_count > 0) class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-40">
                        <span class="min-w-0 flex-1"><span class="block text-xs font-semibold text-slate-800">{{ $major->name }}</span><span class="mt-1 block text-[10px] text-slate-400">{{ $major->students_count }} peserta didik{{ $major->students_count > 0 ? ' · tidak dapat dihapus' : '' }}</span></span>
                        @if ($major->students_count === 0)
                            <button type="button" class="table-action text-rose-600" wire:click="deleteMajor({{ $major->id }})" wire:confirm="Hapus jurusan {{ $major->name }}?">Hapus</button>
                        @endif
                    </div>
                @empty
                    <p class="py-5 text-center text-xs text-slate-400">Belum ada jurusan.</p>
                @endforelse
            </div>
            @if ($majors->isNotEmpty())
                <div class="mt-3 border-t border-slate-100 pt-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-[10px] text-slate-500">{{ count($selectedMajorIds) }} jurusan dipilih</p>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="table-action text-indigo-600" wire:click="selectDeletableMajors">Pilih semua yang bisa dihapus</button>
                            <button type="button" class="table-action" wire:click="clearSelectedMajors" @disabled(count($selectedMajorIds) === 0)>Batal pilih</button>
                            <button type="button" class="table-action text-rose-600" wire:click="deleteSelectedMajors" wire:confirm="Hapus semua jurusan yang dicentang? Jurusan yang masih dipakai peserta didik akan dilewati." wire:loading.attr="disabled" wire:target="deleteSelectedMajors" @disabled(count($selectedMajorIds) === 0)>Hapus pilihan</button>
                        </div>
                    </div>
                    @error('selectedMajorIds')<p class="field-error mt-2">{{ $message }}</p>@enderror
                </div>
            @endif
        </section>
    </div>
    <section id="tahun-ajaran" class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start"><div><h2 class="text-sm font-bold text-slate-900">Tahun ajaran</h2><p class="mt-1 max-w-2xl text-[10px] leading-5 text-slate-500">Tahun aktif menjadi pilihan awal Prakerin dan konteks ringkasan. Catatan lama tetap terhubung dengan tahun asalnya.</p></div><a wire:navigate href="{{ route('assessments.index') }}#komponen" class="text-xs font-semibold text-indigo-600">Atur komponen nilai →</a></div>
        <form wire:submit="addAcademicYear" class="mt-5 grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end"><label class="field-label">Tanggal mulai<input class="field-input" type="date" wire:model="yearStartsOn" required>@error('yearStartsOn')<span class="field-error">{{ $message }}</span>@enderror</label><label class="field-label">Tanggal selesai<input class="field-input" type="date" wire:model="yearEndsOn" required>@error('yearEndsOn')<span class="field-error">{{ $message }}</span>@enderror</label><button class="primary-button" type="submit">Tambah tahun</button></form>
        <div class="mt-5 overflow-x-auto"><table class="data-table"><thead><tr><th>Tahun ajaran</th><th>Rentang</th><th>Riwayat Prakerin</th><th>Status</th><th class="text-right">Aksi</th></tr></thead><tbody>@foreach ($academicYears as $year)<tr wire:key="year-{{ $year->id }}"><td class="font-semibold text-slate-800">{{ $year->name }}</td><td>{{ $year->starts_on->format('d/m/Y') }} – {{ $year->ends_on->format('d/m/Y') }}</td><td>{{ $year->internships_count }} catatan</td><td>@if ($year->closed_at)<span class="status-badge bg-slate-100 text-slate-600">Ditutup · Arsip</span>@elseif ($year->is_active)<span class="status-badge bg-emerald-50 text-emerald-700">Aktif</span>@else<span class="status-badge bg-amber-50 text-amber-700">Terbuka</span>@endif</td><td><div class="flex justify-end gap-2">@if ($year->closed_at)<button class="table-action text-indigo-600" wire:click="reopenAcademicYear({{ $year->id }})">Buka arsip</button>@else<button class="table-action text-amber-700" wire:click="closeAcademicYear({{ $year->id }})" wire:confirm="Tutup dan arsipkan tahun {{ $year->name }}? Riwayat tetap bisa dilihat dan dilaporkan.">Tutup & arsipkan</button>@unless ($year->is_active)<button class="table-action text-indigo-600" wire:click="activateAcademicYear({{ $year->id }})">Jadikan aktif</button>@if ($year->internships_count === 0)<button class="table-action text-rose-600" wire:click="deleteAcademicYear({{ $year->id }})" wire:confirm="Hapus tahun ajaran {{ $year->name }}?">Hapus</button>@endif @endunless @endif</div></td></tr>@endforeach</tbody></table></div>
    </section>
</div>
