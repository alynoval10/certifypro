<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Internship;
use App\Models\InternshipScore;
use App\Models\ScoreComponent;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AssessmentSpreadsheetService
{
    /**
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function import(UploadedFile $file, int $academicYearId, string $semester): array
    {
        $components = $this->rubricComponents();

        try {
            $sheet = IOFactory::load($file->getRealPath())->getActiveSheet();
        } catch (Throwable) {
            throw ValidationException::withMessages(['spreadsheet' => 'File Excel tidak dapat dibaca. Gunakan file .xlsx hasil ekspor penilaian.']);
        }

        if ($sheet->getHighestRow() > 2001) {
            throw ValidationException::withMessages(['spreadsheet' => 'File dibatasi maksimal 2.000 baris data.']);
        }

        $rows = $sheet->toArray(null, true, true, true);
        $headers = array_map(fn ($value): string => $this->normalizeHeader((string) $value), array_shift($rows) ?? []);
        $columns = [];
        foreach ($headers as $column => $header) {
            if (in_array($header, ['nisnisn', 'nis', 'nisn'], true)) {
                $columns['student_number'] = $column;
            }

            foreach ($components as $component) {
                if ($header === $this->normalizeHeader($component->name)) {
                    $columns[$component->id] = $column;
                }
            }
        }

        if (! isset($columns['student_number']) || $components->contains(fn (ScoreComponent $component): bool => ! isset($columns[$component->id]))) {
            throw ValidationException::withMessages(['spreadsheet' => 'Kolom NIS/NISN dan kelima aspek wajib ada. Gunakan file hasil ekspor penilaian.']);
        }

        $internships = Internship::query()
            ->where('academic_year_id', $academicYearId)
            ->where('semester', $semester)
            ->with(['student:id,student_number', 'scores'])
            ->get()
            ->keyBy(fn (Internship $internship): string => (string) $internship->student->student_number);
        $seenNumbers = [];
        $updates = [];
        $errors = [];
        $skipped = 0;

        foreach ($rows as $rowIndex => $row) {
            $studentNumber = trim((string) ($row[$columns['student_number']] ?? ''));
            $values = [];

            foreach ($components as $component) {
                $values[$component->id] = trim((string) ($row[$columns[$component->id]] ?? ''));
            }

            if ($studentNumber === '' && collect($values)->every(fn (string $value): bool => $value === '')) {
                continue;
            }

            $error = null;
            if ($studentNumber === '') {
                $error = 'NIS/NISN wajib diisi.';
            } elseif (isset($seenNumbers[$studentNumber])) {
                $error = 'NIS/NISN duplikat di file.';
            } elseif (! $internships->has($studentNumber)) {
                $error = 'NIS/NISN tidak ditemukan pada tahun ajaran terpilih.';
            } else {
                foreach ($values as $value) {
                    if ($value !== '' && (! is_numeric($value) || (float) $value < 0 || (float) $value > 100)) {
                        $error = 'Nilai setiap aspek harus berupa angka 0 sampai 100.';

                        break;
                    }
                }
            }

            if ($error !== null) {
                $skipped++;
                if (count($errors) < 20) {
                    $errors[] = 'Baris '.($rowIndex + 2).': '.$error;
                }

                continue;
            }

            $seenNumbers[$studentNumber] = true;
            if (collect($values)->every(fn (string $value): bool => $value === '')) {
                continue;
            }

            $updates[$studentNumber] = ['internship' => $internships->get($studentNumber), 'scores' => $values];
        }

        DB::transaction(function () use ($updates): void {
            foreach ($updates as $update) {
                /** @var Internship $internship */
                $internship = $update['internship'];
                foreach ($update['scores'] as $componentId => $score) {
                    if ($score === '') {
                        continue;
                    }

                    InternshipScore::query()->updateOrCreate(
                        ['internship_id' => $internship->id, 'score_component_id' => $componentId],
                        ['score' => $score],
                    );
                }
                $internship->recalculateFinalScore();
            }
        });

        return ['imported' => count($updates), 'skipped' => $skipped, 'errors' => $errors];
    }

    public function export(int $academicYearId, string $semester): StreamedResponse
    {
        $academicYear = AcademicYear::query()->findOrFail($academicYearId);
        $components = $this->rubricComponents();
        $componentIds = $components->pluck('id');
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Nilai Prakerin');
        $sheet->fromArray([['NIS/NISN', 'Nama', 'Kelas', 'Mitra Prakerin', ...$components->pluck('name')->all(), 'Rata-rata']]);
        $sheet->getStyle('A1:J1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:J1');

        $internships = Internship::query()
            ->where('academic_year_id', $academicYearId)
            ->where('semester', $semester)
            ->with(['student.schoolClass', 'company', 'scores'])
            ->orderBy('student_id')
            ->get();

        foreach ($internships as $index => $internship) {
            $rowNumber = $index + 2;
            $scores = $internship->scores->keyBy('score_component_id');
            $hasCompleteRubric = $scores->whereIn('score_component_id', $componentIds)->whereNotNull('score')->count() === $components->count();
            $row = [
                $internship->student->student_number,
                $internship->student->name,
                $internship->student_class_at_placement ?: $internship->student->schoolClass?->name ?? $internship->student->class_name,
                $internship->company->name,
            ];

            foreach ($components as $component) {
                $row[] = $scores->get($component->id)?->score;
            }
            $row[] = $hasCompleteRubric ? $internship->score : null;
            $sheet->fromArray([$row], null, 'A'.$rowNumber);
            foreach (range('A', 'D') as $columnIndex => $column) {
                $sheet->setCellValueExplicit($column.$rowNumber, (string) $row[$columnIndex], DataType::TYPE_STRING);
            }
        }

        foreach (range('A', 'J') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $filename = 'nilai-prakerin-'.Str::slug($academicYear->name.'-'.$semester).'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** @return EloquentCollection<int, ScoreComponent> */
    private function rubricComponents(): EloquentCollection
    {
        $componentNames = array_keys(ScoreComponent::rubricDescriptions());
        $components = ScoreComponent::query()->where('is_active', true)->whereIn('name', $componentNames)->orderBy('sort_order')->get();

        if ($components->count() !== count($componentNames)) {
            throw ValidationException::withMessages(['spreadsheet' => 'Rubrik lima aspek belum diterapkan pada database. Jalankan migrasi aplikasi terlebih dahulu.']);
        }

        return $components;
    }

    private function normalizeHeader(string $header): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower($header)) ?? '';
    }
}
