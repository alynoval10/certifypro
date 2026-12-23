<?php

namespace App\Livewire\SchoolStructure;

use App\Models\AcademicYear;
use App\Models\Major;
use App\Models\SchoolClass;
use App\Support\NotifiesUsers;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Index extends Component
{
    use NotifiesUsers;

    public string $className = '';

    /** @var array<int, string> */
    public array $selectedClassIds = [];

    public string $majorName = '';

    /** @var array<int, string> */
    public array $selectedMajorIds = [];

    public string $yearStartsOn = '';

    public string $yearEndsOn = '';

    public function mount(): void
    {
        $active = AcademicYear::active();
        $this->yearStartsOn = $active?->starts_on?->copy()->addYear()->format('Y-m-d') ?? '';
        $this->yearEndsOn = $active?->ends_on?->copy()->addYear()->format('Y-m-d') ?? '';
    }

    public function addClass(): void
    {
        $validated = $this->validateWithToast(['className' => ['required', 'string', 'max:50', 'unique:school_classes,name']]);
        SchoolClass::query()->create(['name' => trim($validated['className'])]);
        $this->reset('className');
        $this->toastSuccess('Kelas berhasil ditambahkan.');
    }

    public function deleteClass(int $id): void
    {
        $class = SchoolClass::query()->findOrFail($id);
        if ($class->students()->exists()) {
            $this->toastWarning('Kelas masih dipakai peserta didik dan tidak dapat dihapus.');

            return;
        }
        $class->delete();
        $this->reset('selectedClassIds');
        $this->toastSuccess('Kelas berhasil dihapus.');
    }

    public function selectDeletableClasses(): void
    {
        $this->selectedClassIds = SchoolClass::query()
            ->whereDoesntHave('students')
            ->orderBy('name')
            ->pluck('id')
            ->map(fn (int $id): string => (string) $id)
            ->all();
    }

    public function clearSelectedClasses(): void
    {
        $this->reset('selectedClassIds');
    }

    public function deleteSelectedClasses(): void
    {
        $validated = $this->validateWithToast([
            'selectedClassIds' => ['required', 'array', 'min:1'],
            'selectedClassIds.*' => ['required', 'integer', 'distinct', 'exists:school_classes,id'],
        ]);
        $classIds = array_map('intval', $validated['selectedClassIds']);
        $deletedCount = DB::transaction(fn (): int => SchoolClass::query()
            ->whereKey($classIds)
            ->whereDoesntHave('students')
            ->delete());
        $skippedCount = count($classIds) - $deletedCount;

        $this->reset('selectedClassIds');

        if ($deletedCount === 0) {
            $this->toastWarning('Tidak ada kelas yang dihapus karena kelas terpilih masih dipakai peserta didik.');

            return;
        }

        $this->toastSuccess($deletedCount.' kelas berhasil dihapus.'.($skippedCount > 0 ? ' '.$skippedCount.' kelas dilewati karena masih dipakai peserta didik.' : ''));
    }

    public function addMajor(): void
    {
        $validated = $this->validateWithToast(['majorName' => ['required', 'string', 'max:120', 'unique:majors,name']]);
        Major::query()->create(['name' => trim($validated['majorName'])]);
        $this->reset('majorName');
        $this->toastSuccess('Jurusan berhasil ditambahkan.');
    }

    public function deleteMajor(int $id): void
    {
        $major = Major::query()->findOrFail($id);
        if ($major->students()->exists()) {
            $this->toastWarning('Jurusan masih dipakai peserta didik dan tidak dapat dihapus.');

            return;
        }
        $major->delete();
        $this->reset('selectedMajorIds');
        $this->toastSuccess('Jurusan berhasil dihapus.');
    }

    public function selectDeletableMajors(): void
    {
        $this->selectedMajorIds = Major::query()
            ->whereDoesntHave('students')
            ->orderBy('name')
            ->pluck('id')
            ->map(fn (int $id): string => (string) $id)
            ->all();
    }

    public function clearSelectedMajors(): void
    {
        $this->reset('selectedMajorIds');
    }

    public function deleteSelectedMajors(): void
    {
        $validated = $this->validateWithToast([
            'selectedMajorIds' => ['required', 'array', 'min:1'],
            'selectedMajorIds.*' => ['required', 'integer', 'distinct', 'exists:majors,id'],
        ]);
        $majorIds = array_map('intval', $validated['selectedMajorIds']);
        $deletedCount = DB::transaction(fn (): int => Major::query()
            ->whereKey($majorIds)
            ->whereDoesntHave('students')
            ->delete());
        $skippedCount = count($majorIds) - $deletedCount;

        $this->reset('selectedMajorIds');

        if ($deletedCount === 0) {
            $this->toastWarning('Tidak ada jurusan yang dihapus karena jurusan terpilih masih dipakai peserta didik.');

            return;
        }

        $this->toastSuccess($deletedCount.' jurusan berhasil dihapus.'.($skippedCount > 0 ? ' '.$skippedCount.' jurusan dilewati karena masih dipakai peserta didik.' : ''));
    }

    public function addAcademicYear(): void
    {
        $validated = $this->validateWithToast([
            'yearStartsOn' => ['required', 'date'],
            'yearEndsOn' => ['required', 'date', 'after:yearStartsOn'],
        ]);
        $name = date('Y', strtotime($validated['yearStartsOn'])).'/'.date('Y', strtotime($validated['yearEndsOn']));
        if (AcademicYear::query()->where('name', $name)->exists()) {
            $this->addError('yearStartsOn', 'Tahun ajaran '.$name.' sudah terdaftar.');

            return;
        }
        AcademicYear::query()->create([
            'name' => $name,
            'starts_on' => $validated['yearStartsOn'],
            'ends_on' => $validated['yearEndsOn'],
            'is_active' => false,
        ]);
        $this->yearStartsOn = now()->addYear()->month(7)->day(1)->format('Y-m-d');
        $this->yearEndsOn = now()->addYears(2)->month(6)->day(30)->format('Y-m-d');
        $this->toastSuccess('Tahun ajaran '.$name.' berhasil ditambahkan.');
    }

    public function activateAcademicYear(int $id): void
    {
        $year = AcademicYear::query()->findOrFail($id);
        if ($year->closed_at) {
            $this->toastWarning('Buka kembali arsip tahun ajaran sebelum menjadikannya aktif.');

            return;
        }
        DB::transaction(function () use ($year): void {
            AcademicYear::query()->where('is_active', true)->update(['is_active' => false]);
            $year->update(['is_active' => true]);
        });
        $this->toastSuccess('Tahun ajaran '.$year->name.' sekarang aktif.');
    }

    public function closeAcademicYear(int $id): void
    {
        $year = AcademicYear::query()->findOrFail($id);
        if ($year->closed_at) {
            $this->toastInfo('Tahun ajaran '.$year->name.' sudah diarsipkan.');

            return;
        }
        $year->update(['closed_at' => now()]);
        $this->toastSuccess('Tahun ajaran '.$year->name.' ditutup dan diarsipkan. Riwayat tetap tersedia untuk laporan.');
    }

    public function reopenAcademicYear(int $id): void
    {
        $year = AcademicYear::query()->findOrFail($id);
        $year->update(['closed_at' => null]);
        $this->toastSuccess('Arsip tahun ajaran '.$year->name.' dibuka kembali.');
    }

    public function deleteAcademicYear(int $id): void
    {
        $year = AcademicYear::query()->findOrFail($id);
        if ($year->is_active || $year->internships()->exists()) {
            $this->toastWarning($year->is_active ? 'Tahun ajaran aktif tidak dapat dihapus.' : 'Tahun ajaran dengan riwayat Prakerin tidak dapat dihapus.');

            return;
        }
        $year->delete();
        $this->toastSuccess('Tahun ajaran berhasil dihapus.');
    }

    public function render(): View
    {
        return view('livewire.school-structure.index', [
            'classes' => SchoolClass::query()->withCount('students')->orderBy('name')->get(),
            'majors' => Major::query()->withCount('students')->orderBy('name')->get(),
            'academicYears' => AcademicYear::query()->withCount('internships')->orderByDesc('starts_on')->get(),
        ])->layout('layouts.app', ['title' => 'Data akademik', 'breadcrumb' => 'Data akademik']);
    }
}
