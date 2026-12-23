<?php

namespace App\Services;

use App\Models\Major;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class StudentImportService
{
    /** @return array{total: int, duplicateCount: int, rows: list<array{line: int, number: string, name: string, issue: string|null}>} */
    public function preview(UploadedFile $file): array
    {
        $sheet = IOFactory::load($file->getRealPath())->getActiveSheet();
        if ($sheet->getHighestRow() > 2001) {
            throw ValidationException::withMessages(['spreadsheet' => 'File dibatasi maksimal 2.000 baris data.']);
        }
        $rows = $sheet->toArray(null, true, true, true);
        $headers = array_map(fn ($header) => $this->normalizeHeader((string) $header), array_shift($rows) ?? []);
        $numberColumn = null;
        $nameColumn = null;
        foreach ($headers as $column => $header) {
            if (in_array($header, ['nisnisn', 'nis', 'nisn'], true)) $numberColumn = $column;
            if (in_array($header, ['nama', 'namalengkap'], true)) $nameColumn = $column;
        }
        if (! $numberColumn || ! $nameColumn) {
            throw ValidationException::withMessages(['spreadsheet' => 'Kolom NIS/NISN dan Nama wajib tersedia. Gunakan template resmi.']);
        }
        $seen = [];
        $previewRows = [];
        $duplicateCount = 0;
        $total = 0;
        foreach ($rows as $index => $row) {
            $number = trim((string) ($row[$numberColumn] ?? ''));
            $name = trim((string) ($row[$nameColumn] ?? ''));
            if ($number === '' && $name === '') continue;
            $total++;
            $issue = null;
            if ($number === '') $issue = 'NIS/NISN kosong.';
            elseif ($name === '') $issue = 'Nama siswa kosong.';
            elseif (isset($seen[mb_strtolower($number)])) $issue = 'NIS/NISN duplikat di file.';
            elseif (Student::query()->whereRaw('lower(student_number) = ?', [mb_strtolower($number)])->exists()) $issue = 'NIS/NISN sudah terdaftar.';
            if ($issue) $duplicateCount++;
            $seen[mb_strtolower($number)] = true;
            if (count($previewRows) < 100) $previewRows[] = ['line' => $index + 2, 'number' => $number, 'name' => $name, 'issue' => $issue];
        }

        return ['total' => $total, 'duplicateCount' => $duplicateCount, 'rows' => $previewRows];
    }

    /**
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function import(UploadedFile $file): array
    {
        $sheet = IOFactory::load($file->getRealPath())->getActiveSheet();
        if ($sheet->getHighestRow() > 2001) {
            throw ValidationException::withMessages(['spreadsheet' => 'File dibatasi maksimal 2.000 baris data.']);
        }

        $rows = $sheet->toArray(null, true, true, true);
        $headers = array_map(fn ($header) => $this->normalizeHeader((string) $header), array_shift($rows) ?? []);
        $aliases = [
            'student_number' => ['nisnisn', 'nis', 'nisn'],
            'name' => ['nama', 'namalengkap'],
            'birth_place' => ['tempatlahir'],
            'birth_date' => ['tanggallahir', 'tanggalultah', 'dateofbirth'],
            'status' => ['status', 'statussiswa'],
            'class_name' => ['kelas'],
            'major' => ['jurusan', 'programkeahlian'],
            'gender' => ['jeniskelaminlp', 'jeniskelamin', 'gender'],
            'email' => ['email'],
            'phone' => ['telepon', 'nomortelepon', 'nohp', 'phone'],
            'address' => ['alamat', 'address'],
        ];
        $columns = [];
        foreach ($aliases as $field => $options) {
            foreach ($headers as $column => $header) {
                if (in_array($header, $options, true)) {
                    $columns[$field] = $column;
                    break;
                }
            }
        }
        foreach (['student_number', 'name', 'class_name', 'major'] as $requiredColumn) {
            if (! isset($columns[$requiredColumn])) {
                throw ValidationException::withMessages(['spreadsheet' => 'Kolom wajib harus ada: NIS/NISN, Nama, Kelas, dan Jurusan. Unduh template agar formatnya sesuai.']);
            }
        }

        $seenNumbers = [];
        $seenEmails = [];
        $imported = 0;
        $skipped = 0;
        $errors = [];
        foreach ($rows as $rowNumber => $row) {
            $data = [];
            foreach ($columns as $field => $column) {
                $data[$field] = trim((string) ($row[$column] ?? ''));
            }
            foreach (['gender', 'email', 'phone', 'address', 'birth_place', 'birth_date'] as $optionalField) {
                $data[$optionalField] ??= '';
            }
            $data['birth_date'] = $this->normalizeBirthDate($data['birth_date']);
            if (collect($data)->every(fn ($value) => $value === '')) {
                continue;
            }

            $data['status'] ??= '';
            $data['gender'] = match (mb_strtoupper($data['gender'] ?? '')) {
                'L', 'LAKI-LAKI', 'LAKI LAKI', 'M' => 'L',
                'P', 'PEREMPUAN', 'F' => 'P',
                '' => null,
                default => $data['gender'],
            };
            $data['email'] = $data['email'] !== '' ? $data['email'] : null;
            $data['status'] = match (mb_strtolower(trim($data['status']))) {
                '', 'aktif', 'active' => 'active',
                'lulus', 'lulus sekolah', 'graduated', 'alumni' => 'graduated',
                default => $data['status'],
            };
            $existingStudent = Student::query()->where('student_number', $data['student_number'] ?? '')->first();
            if ($existingStudent) {
                $skipped++;
                if (count($errors) < 20) $errors[] = 'Baris '.($rowNumber + 2).': NIS/NISN sudah terdaftar; baris dilewati.';
                continue;
            }
            $emailRule = Rule::unique('students', 'email');
            if ($existingStudent) {
                $emailRule->ignore($existingStudent);
            }
            $validator = Validator::make($data, [
                'student_number' => ['required', 'string', 'max:30'],
                'name' => ['required', 'string', 'max:255'],
                'status' => ['required', Rule::in(['active', 'graduated'])],
                'class_name' => ['required', 'string', 'max:50'],
                'major' => ['required', 'string', 'max:120'],
                'birth_place' => ['nullable', 'string', 'max:100'],
                'birth_date' => ['nullable', 'date'],
                'gender' => ['nullable', Rule::in(['L', 'P'])],
                'email' => ['nullable', 'email', 'max:255', $emailRule],
                'phone' => ['nullable', 'string', 'max:30'],
                'address' => ['nullable', 'string', 'max:2000'],
            ]);
            if (isset($seenNumbers[$data['student_number'] ?? ''])) {
                $validator->errors()->add('student_number', 'NIS/NISN duplikat di file.');
            }
            if ($data['email'] !== null && isset($seenEmails[mb_strtolower($data['email'])])) {
                $validator->errors()->add('email', 'Email duplikat di file.');
            }
            if ($validator->fails()) {
                $skipped++;
                if (count($errors) < 20) {
                    $errors[] = 'Baris '.($rowNumber + 2).': '.$validator->errors()->first();
                }

                continue;
            }

            $seenNumbers[$data['student_number']] = true;
            if ($data['email'] !== null) {
                $seenEmails[mb_strtolower($data['email'])] = true;
            }
            $class = SchoolClass::query()->firstOrCreate(['name' => $data['class_name']]);
            $major = Major::query()->firstOrCreate(['name' => $data['major']]);
            $student = new Student;
            $student->fill([
                'student_number' => $data['student_number'],
                'name' => $data['name'],
                'status' => $data['status'],
                'class_id' => $class->id,
                'major_id' => $major->id,
                'class_name' => $class->name,
                'major' => $major->name,
                'birth_place' => $data['birth_place'] !== '' ? $data['birth_place'] : null,
                'birth_date' => $data['birth_date'] ?: null,
                'gender' => $data['gender'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?: null,
                'address' => $data['address'] ?: null,
            ]);
            $student->save();
            $imported++;
        }

        return compact('imported', 'skipped', 'errors');
    }

    private function normalizeHeader(string $header): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower($header)) ?? '';
    }

    private function normalizeBirthDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value >= 10000 && (float) $value <= 100000) {
            return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        foreach (['!Y-m-d', '!d/m/Y', '!d-m-Y', '!d.m.Y'] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $value);
            if ($date !== false && $date->format(substr($format, 1)) === $value) {
                return $date->format('Y-m-d');
            }
        }

        return $value;
    }
}
