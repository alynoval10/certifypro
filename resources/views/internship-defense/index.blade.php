@extends('layouts.app')

@section('title', 'Berkas sidang prakerin')
@section('breadcrumb', 'Berkas sidang prakerin')

@section('content')
<div>
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-indigo-600">Dokumen kegiatan</p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Berkas sidang Prakerin</h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Siapkan daftar hadir, berita acara, dan daftar nilai per kelas.</p>
        </div>
    </div>
    @include('partials.flash')
    <form method="GET" action="{{ route('internship-defense.print') }}" target="_blank" class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-7">
        <div>
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Pilih berkas yang akan dicetak</h2>
            <p class="mt-1 text-[10px] leading-5 text-slate-500 dark:text-slate-400">Pilih beberapa berkas sekaligus untuk mencetak satu paket sidang.</p>
        </div>
        <div class="mt-5 grid gap-3 sm:grid-cols-3">
            @foreach ($documents as $key => $label)
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-indigo-300 dark:border-slate-700 dark:hover:border-indigo-500">
                    <input class="mt-0.5 size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" type="checkbox" name="documents[]" value="{{ $key }}" checked>
                    <span><span class="block text-xs font-semibold text-slate-800 dark:text-slate-100">{{ $label }}</span><span class="mt-1 block text-[10px] text-slate-500 dark:text-slate-400">{{ ['attendance' => 'Nama peserta dan tanda tangan', 'minutes' => 'Catatan pelaksanaan sidang', 'grades' => 'Rincian nilai tiap peserta'][$key] }}</span></span>
                </label>
            @endforeach
        </div>

        <div class="mt-6 grid gap-4 border-t border-slate-100 pt-5 dark:border-slate-800 sm:grid-cols-3">
            <label class="field-label">Tahun ajaran
                <select class="field-input mt-1" name="academic_year_id" required>
                    <option value="">Pilih tahun ajaran</option>
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected($year->id === $activeAcademicYearId)>{{ $year->name }}{{ $year->is_active ? ' · Aktif' : '' }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field-label">Kelas
                <select class="field-input mt-1" name="class_key">
                    <option value="">Semua kelas</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class['key'] }}">{{ $class['name'] }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field-label">Ukuran kertas
                <select class="field-input mt-1" name="paper" required>
                    <option value="a4">A4</option>
                    <option value="f4">F4 / Folio</option>
                </select>
            </label>
        </div>
        <div class="mt-6 flex flex-col justify-between gap-3 border-t border-slate-100 pt-5 dark:border-slate-800 sm:flex-row sm:items-center">
            <p class="max-w-2xl text-[10px] leading-5 text-slate-500 dark:text-slate-400">Jika kelas tidak dipilih, berkas dibuat untuk semua kelas yang memiliki peserta Prakerin pada tahun ajaran tersebut. Dari dialog cetak, Anda juga bisa memilih Simpan sebagai PDF.</p>
            <button type="submit" class="primary-button shrink-0">Buka pratinjau cetak</button>
        </div>
    </form>
</div>
@endsection
