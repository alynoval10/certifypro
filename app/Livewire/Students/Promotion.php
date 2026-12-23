<?php

namespace App\Livewire\Students;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentMovement;
use App\Support\NotifiesUsers;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Promotion extends Component
{
    use NotifiesUsers;

    public string $sourceYearId = '';
    public string $destinationYearId = '';
    public string $classId = '';
    public string $destinationClassId = '';
    /** @var list<string> */
    public array $studentIds = [];

    public function mount(): void
    {
        $active = AcademicYear::active();
        $this->destinationYearId = (string) ($active?->id ?? '');
        $previous = AcademicYear::query()->when($active, fn ($q) => $q->where('starts_on', '<', $active->starts_on))->orderByDesc('starts_on')->first();
        $this->sourceYearId = (string) ($previous?->id ?? '');
    }

    public function updatedClassId(): void
    {
        $this->studentIds = [];
        $this->destinationClassId = '';
        $class = SchoolClass::query()->find((int) $this->classId);
        if (! $class) return;
        $targetName = $this->nextClassName($class->name);
        if ($targetName) {
            $this->destinationClassId = (string) (SchoolClass::query()->whereRaw('lower(name) = ?', [mb_strtolower($targetName)])->value('id') ?? '');
        }
    }

    public function selectAll(): void
    {
        $this->studentIds = $this->students()->pluck('id')->map(fn ($id): string => (string) $id)->all();
    }

    public function clearSelection(): void
    {
        $this->studentIds = [];
    }

    public function process(string $decision): void
    {
        $validated = $this->validateWithToast([
            'sourceYearId' => ['required', 'integer', 'exists:academic_years,id'],
            'destinationYearId' => ['required', 'integer', 'different:sourceYearId', 'exists:academic_years,id'],
            'classId' => ['required', 'integer', 'exists:school_classes,id'],
            'studentIds' => ['required', 'array', 'min:1'],
            'studentIds.*' => ['required', 'integer', 'distinct', 'exists:students,id'],
        ]);
        $sourceYear = AcademicYear::query()->findOrFail($validated['sourceYearId']);
        $destinationYear = AcademicYear::query()->findOrFail($validated['destinationYearId']);
        $sourceClass = SchoolClass::query()->findOrFail($validated['classId']);
        if ($destinationYear->closed_at) {
            $this->toastWarning('Tahun tujuan sudah ditutup. Pilih tahun ajaran yang masih terbuka.');
            return;
        }
        if ($destinationYear->starts_on->lte($sourceYear->starts_on)) {
            $this->toastWarning('Tahun tujuan harus lebih baru daripada tahun asal.');
            return;
        }
        $students = Student::query()->whereIn('id', $validated['studentIds'])->where('class_id', $sourceClass->id)->where('status', 'active')->get();
        if ($students->count() !== count($validated['studentIds'])) {
            $this->toastWarning('Sebagian siswa sudah berubah kelas atau status. Muat ulang daftar siswa.');
            return;
        }

        $grade = $this->grade($sourceClass->name);
        if ($decision === 'promote') {
            if (! in_array($grade, ['X', 'XI'], true)) {
                $this->toastWarning('Hanya siswa kelas X atau XI yang dapat dinaikkan ke tingkat berikutnya.');
                return;
            }
            $destinationClass = SchoolClass::query()->find((int) $this->destinationClassId);
            if (! $destinationClass || $this->grade($destinationClass->name) !== ($grade === 'X' ? 'XI' : 'XII')) {
                $this->toastWarning('Pilih kelas tujuan pada tingkat berikutnya. Buat kelas tujuan di Data Akademik jika belum tersedia.');
                return;
            }
            if ($destinationClass->students()->where('status', 'active')->exists()) {
                $requiredStep = $this->grade($destinationClass->name) === 'XII'
                    ? 'luluskan siswa kelas XII terlebih dahulu'
                    : 'naikkan siswa kelas XI ke kelas XII terlebih dahulu';
                $this->toastWarning('Kelas tujuan '.$destinationClass->name.' masih berisi siswa aktif. Silakan '.$requiredStep.'.');
                return;
            }
            $toClass = $destinationClass->name;
        } elseif ($decision === 'graduate') {
            if ($grade !== 'XII') {
                $this->toastWarning('Kelulusan hanya tersedia untuk siswa kelas XII.');
                return;
            }
            $toClass = null;
        } elseif ($decision === 'retain') {
            $toClass = $sourceClass->name;
        } else {
            $this->toastError('Keputusan kenaikan kelas tidak dikenali.');
            return;
        }

        $targetClass = $decision === 'promote' ? SchoolClass::query()->findOrFail((int) $this->destinationClassId) : null;
        DB::transaction(function () use ($students, $sourceYear, $destinationYear, $sourceClass, $decision, $toClass, $targetClass): void {
            foreach ($students as $student) {
                StudentMovement::query()->create([
                    'student_id' => $student->id,
                    'source_academic_year_id' => $sourceYear->id,
                    'destination_academic_year_id' => $destinationYear->id,
                    'from_class_name' => $sourceClass->name,
                    'to_class_name' => $toClass,
                    'decision' => $decision,
                    'processed_at' => now(),
                ]);
                if ($decision === 'promote') {
                    $student->update(['class_id' => $targetClass->id, 'class_name' => $targetClass->name]);
                } elseif ($decision === 'graduate') {
                    $student->update(['status' => 'graduated']);
                }
            }
        });

        $this->studentIds = [];
        $this->toastSuccess(count($students).' siswa diproses: '.match ($decision) {
            'promote' => 'naik ke '.$toClass,
            'graduate' => 'dinyatakan lulus',
            default => 'tetap di '.$sourceClass->name,
        }.'. Riwayat keputusan disimpan.');
    }

    public function render(): View
    {
        return view('livewire.students.promotion', [
            'years' => AcademicYear::query()->orderByDesc('starts_on')->get(),
            'classes' => SchoolClass::query()->orderBy('name')->get(),
            'students' => $this->students()->orderBy('name')->get(),
            'movements' => StudentMovement::query()->with(['student', 'sourceAcademicYear', 'destinationAcademicYear'])->latest('processed_at')->limit(30)->get(),
            'selectedClass' => SchoolClass::query()->find((int) $this->classId),
            'targetClass' => SchoolClass::query()->find((int) $this->destinationClassId),
            'targetActiveCount' => SchoolClass::query()->find((int) $this->destinationClassId)?->students()->where('status', 'active')->count() ?? 0,
        ])->layout('layouts.app', ['title' => 'Kenaikan kelas', 'breadcrumb' => 'Kenaikan kelas']);
    }

    private function students()
    {
        return Student::query()->where('status', 'active')->when($this->classId, fn ($q) => $q->where('class_id', (int) $this->classId));
    }

    private function grade(string $className): ?string
    {
        return preg_match('/^(XII|XI|X)(?=\s|$)/iu', trim($className), $matches) ? mb_strtoupper($matches[1]) : null;
    }

    private function nextClassName(string $className): ?string
    {
        $grade = $this->grade($className);
        if (! in_array($grade, ['X', 'XI'], true)) return null;
        $next = $grade === 'X' ? 'XI' : 'XII';
        return preg_replace('/^(XII|XI|X)(?=\s|$)/iu', $next, trim($className), 1);
    }
}
