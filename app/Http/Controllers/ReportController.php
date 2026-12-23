<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Internship;
use App\Models\Major;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->filters($request);

        return view('reports.index', [
            'years' => AcademicYear::query()->orderByDesc('starts_on')->get(),
            'classes' => SchoolClass::query()->orderBy('name')->get(),
            'majors' => Major::query()->orderBy('name')->get(),
            'filters' => $filters,
            'internships' => $this->query($filters)->with(['student', 'company', 'scores.component', 'certificate'])->orderBy('academic_year', 'desc')->orderBy('id')->paginate(25)->withQueryString(),
            'totals' => $this->totals($filters),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->query($this->filters($request))->with(['student', 'company', 'scores.component', 'certificate'])->orderBy('academic_year', 'desc')->orderBy('id')->get();
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Laporan Prakerin');
        $sheet->fromArray([['Tahun Pelajaran', 'Semester', 'NIS/NISN', 'Nama Siswa', 'Kelas', 'Jurusan', 'Mitra DUDI', 'Mulai', 'Selesai', 'Status Prakerin', 'Nilai Akhir', 'Rincian Nilai', 'Status Sertifikat', 'Nomor Sertifikat']]);
        foreach ($rows as $internship) {
            $scores = $internship->scores->map(fn ($score) => ($score->component?->name ?? 'Nilai').': '.($score->score ?? '—'))->implode('; ');
            $sheet->fromArray([[
                $internship->academic_year, $internship->semester, $internship->student?->student_number,
                $internship->student?->name, $internship->student_class_at_placement ?: $internship->student?->class_name, $internship->student_major_at_placement ?: $internship->student?->major,
                $internship->company?->name, $internship->start_date?->format('d/m/Y'), $internship->end_date?->format('d/m/Y'),
                $internship->status === 'completed' ? 'Selesai' : 'Aktif', $internship->score, $scores,
                $internship->certificate?->status === 'issued' ? 'Terbit' : ($internship->certificate ? 'Dicabut' : 'Belum terbit'),
                $internship->certificate?->certificate_number,
            ]], null, 'A'.($sheet->getHighestRow() + 1));
        }
        foreach (range('A', 'N') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($book): void {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 'laporan-prakerin.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function print(Request $request)
    {
        $filters = $this->filters($request);

        return view('reports.print', [
            'filters' => $filters,
            'internships' => $this->query($filters)->with(['student', 'company'])->orderBy('academic_year', 'desc')->orderBy('id')->get(),
        ]);
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'major_id' => ['nullable', 'integer', 'exists:majors,id'],
            'semester' => ['nullable', 'in:Ganjil,Genap'],
            'status' => ['nullable', 'in:ongoing,completed'],
        ]);
    }

    private function query(array $filters): Builder
    {
        return Internship::query()
            ->when($filters['academic_year_id'] ?? null, fn (Builder $q, $id) => $q->where('academic_year_id', $id))
            ->when($filters['semester'] ?? null, fn (Builder $q, $semester) => $q->where('semester', $semester))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($filters['class_id'] ?? null, fn (Builder $q, $id) => $q->where('student_class_at_placement', SchoolClass::query()->findOrFail($id)->name))
            ->when($filters['major_id'] ?? null, fn (Builder $q, $id) => $q->where('student_major_at_placement', Major::query()->findOrFail($id)->name));
    }

    private function totals(array $filters): array
    {
        $query = $this->query($filters);

        return ['total' => (clone $query)->count(), 'active' => (clone $query)->where('status', 'ongoing')->count(), 'completed' => (clone $query)->where('status', 'completed')->count(), 'certified' => (clone $query)->whereHas('certificate', fn (Builder $q) => $q->where('status', 'issued'))->count()];
    }
}
