<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Internship;
use App\Models\SchoolSetting;
use App\Models\ScoreComponent;
use App\Support\AcademicPeriod;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class InternshipDefenseDocumentController extends Controller
{
    /** @var array<string, string> */
    private const DOCUMENTS = [
        'attendance' => 'Daftar hadir',
        'minutes' => 'Berita acara',
        'grades' => 'Daftar nilai',
    ];

    public function index(): View
    {
        $activeAcademicYearId = AcademicPeriod::yearId();
        $internships = Internship::query()
            ->where('academic_year_id', AcademicPeriod::yearId())
            ->where('semester', AcademicPeriod::semester())
            ->with(['student.schoolClass'])
            ->get();
        $classes = $internships
            ->map(fn (Internship $internship): array => [
                'key' => $internship->student->class_id ? 'id:'.$internship->student->class_id : 'name:'.($internship->student->class_name ?? ''),
                'name' => $internship->student->schoolClass?->name ?? $internship->student->class_name ?? 'Kelas belum ditentukan',
            ])
            ->unique('key')
            ->sortBy('name')
            ->values();

        return view('internship-defense.index', [
            'academicYears' => AcademicYear::query()->orderByDesc('starts_on')->get(),
            'activeAcademicYearId' => $activeAcademicYearId,
            'classes' => $classes,
            'documents' => self::DOCUMENTS,
        ]);
    }

    public function print(Request $request): View|RedirectResponse
    {
        $validated = Validator::make($request->query(), [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'paper' => ['required', Rule::in(['a4', 'f4'])],
            'class_key' => ['nullable', 'string', 'max:255'],
            'documents' => ['required', 'array', 'min:1'],
            'documents.*' => ['required', Rule::in(array_keys(self::DOCUMENTS))],
        ])->validate();

        $internships = Internship::query()
            ->with(['student.schoolClass', 'company', 'schoolSupervisor', 'scores.component'])
            ->where('academic_year_id', AcademicPeriod::yearId())
            ->where('semester', AcademicPeriod::semester())
            ->whereHas('student')
            ->get()
            ->when($validated['class_key'] ?? null, fn ($internships, string $classKey) => $internships->filter(fn (Internship $internship): bool => ($internship->student->class_id ? 'id:'.$internship->student->class_id : 'name:'.($internship->student->class_name ?? '')) === $classKey))
            ->sortBy(fn (Internship $internship): string => ($internship->student->schoolClass?->name ?? $internship->student->class_name ?? 'ZZZ').'|'.$internship->student->name)
            ->values();

        if ($internships->isEmpty()) {
            return redirect()->route('internship-defense.index')->with('error', 'Belum ada peserta Prakerin untuk pilihan tahun ajaran dan kelas tersebut.');
        }

        $classGroups = $internships->groupBy(fn (Internship $internship): string => $internship->student->class_id
            ? 'id:'.$internship->student->class_id
            : 'name:'.($internship->student->class_name ?? ''));
        $components = ScoreComponent::query()->where('is_active', true)
            ->whereIn('name', array_keys(ScoreComponent::rubricDescriptions()))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('internship-defense.print', [
            'academicYear' => AcademicYear::query()->findOrFail(AcademicPeriod::yearId()),
            'classGroups' => $classGroups,
            'components' => $components,
            'documents' => collect($validated['documents'])->unique()->mapWithKeys(fn (string $key) => [$key => self::DOCUMENTS[$key]]),
            'paper' => $validated['paper'],
            'school' => SchoolSetting::query()->first(),
        ]);
    }
}
