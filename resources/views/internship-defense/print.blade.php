<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Berkas Sidang Prakerin · {{ $academicYear->name }}</title>
    @php
        $paperPortrait = $paper === 'f4' ? '215mm 330mm' : 'A4 portrait';
        $paperLandscape = $paper === 'f4' ? '330mm 215mm' : 'A4 landscape';
    @endphp
    <style>
        @page attendance { size: {{ $paperPortrait }}; margin: 12mm 14mm; }
        @page minutes { size: {{ $paperPortrait }}; margin: 15mm 18mm; }
        @page grades { size: {{ $paperLandscape }}; margin: 10mm 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #eef1f5; color: #172033; font: 12px Arial, Helvetica, sans-serif; }
        .toolbar { position: sticky; top: 0; z-index: 5; display: flex; justify-content: space-between; align-items: center; gap: 16px; max-width: 1100px; margin: 16px auto; padding: 14px 18px; border: 1px solid #dfe4ec; border-radius: 12px; background: #fff; box-shadow: 0 8px 24px #17203312; }
        .toolbar h1 { margin: 0; font-size: 14px; }
        .toolbar p { margin: 5px 0 0; color: #64748b; font-size: 11px; }
        .actions { display: flex; gap: 8px; }
        .button { display: inline-block; padding: 10px 14px; border: 0; border-radius: 8px; background: #eef2ff; color: #3730a3; font-size: 11px; font-weight: 700; text-decoration: none; cursor: pointer; }
        .button.primary { background: #4f46e5; color: white; }
        .sheet { width: min(100% - 32px, 1000px); min-height: 500px; margin: 0 auto 18px; padding: 28px; background: white; box-shadow: 0 8px 24px #17203312; page: attendance; }
        .sheet.attendance { page: attendance; }
        .sheet.minutes { page: minutes; }
        .sheet.grades { page: grades; }
        .school-header { display: flex; justify-content: center; gap: 14px; padding-bottom: 12px; border-bottom: 3px double #172033; text-align: center; }
        .school-header h2 { margin: 0; font-size: 16px; text-transform: uppercase; }
        .school-header p { margin: 4px 0 0; font-size: 10px; }
        .doc-title { margin: 16px 0 4px; text-align: center; font-size: 14px; text-transform: uppercase; }
        .subtitle { margin: 0 0 16px; text-align: center; font-size: 11px; }
        .metadata { margin: 16px 0; line-height: 1.8; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #334155; padding: 6px 7px; vertical-align: middle; }
        th { background: #f1f5f9; text-align: center; font-weight: 700; }
        td.center, th.center { text-align: center; }
        .attendance-table th, .attendance-table td { padding: 7px 6px; }
        .signature { width: 115px; height: 34px; }
        .grade-table th, .grade-table td { padding: 5px; }
        .grade-table { font-size: 10px; }
        .grade-table td:not(:nth-child(2)) { text-align: center; }
        .grade-table td:nth-child(2) { min-width: 170px; }
        .signatures { display: flex; justify-content: space-between; gap: 50px; margin-top: 44px; text-align: center; line-height: 1.6; }
        .signatures > div { width: 45%; }
        .signature-space { height: 60px; }
        .minutes-body { line-height: 1.9; text-align: justify; }
        .minutes-body p { margin: 12px 0; }
        .notes-lines { height: 100px; margin-top: 10px; background: repeating-linear-gradient(to bottom, transparent 0, transparent 25px, #94a3b8 26px); }
        .muted { color: #64748b; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; break-after: page; page-break-after: always; }
            .sheet:last-child { break-after: auto; page-break-after: auto; }
            tr, .signatures, .school-header { break-inside: avoid; page-break-inside: avoid; }
            th { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <div><h1>Pratinjau berkas sidang Prakerin</h1><p>{{ $academicYear->name }} · {{ strtoupper($paper) }}{{ $paper === 'f4' ? ' / Folio' : '' }} · {{ $classGroups->count() }} kelas · {{ $documents->count() }} jenis dokumen</p></div>
        <div class="actions"><a class="button" href="{{ route('internship-defense.index') }}">Kembali</a><button class="button primary" type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
    </div>

    @foreach ($documents as $documentType => $documentName)
        @foreach ($classGroups as $classInternships)
            @php
                $firstInternship = $classInternships->first();
                $className = $firstInternship->student->schoolClass?->name ?? $firstInternship->student->class_name ?? 'Kelas belum ditentukan';
                $isGrades = $documentType === 'grades';
            @endphp
            <section @class(['sheet', 'attendance' => $documentType === 'attendance', 'minutes' => $documentType === 'minutes', 'grades' => $isGrades])>
                <header class="school-header">
                    <div>
                        <h2>{{ $school?->school_name ?? 'Nama Sekolah' }}</h2>
                        @if ($school?->address)<p>{{ $school->address }}</p>@endif
                        @if ($school?->npsn)<p>NPSN {{ $school->npsn }}</p>@endif
                    </div>
                </header>
                <h1 class="doc-title">{{ $documentName }} Sidang Prakerin</h1>
                <p class="subtitle">Tahun Ajaran {{ $academicYear->name }} · Kelas {{ $className }}</p>

                @if ($documentType === 'attendance')
                    <div class="metadata">Hari / tanggal: ............................................................ &nbsp;&nbsp; Tempat: ............................................................</div>
                    <table class="attendance-table">
                        <thead><tr><th style="width: 38px">No.</th><th style="width: 105px">NIS</th><th>Nama peserta didik</th><th style="width: 135px">Tempat Prakerin</th><th style="width: 58px">L / P</th><th style="width: 125px">Tanda tangan</th></tr></thead>
                        <tbody>
                            @foreach ($classInternships as $index => $internship)
                                <tr><td class="center">{{ $index + 1 }}</td><td>{{ $internship->student->student_number }}</td><td>{{ $internship->student->name }}</td><td>{{ $internship->company->name }}</td><td class="center">{{ $internship->student->gender ? strtoupper(substr($internship->student->gender, 0, 1)) : '' }}</td><td class="signature">{{ $index + 1 }}.</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="signatures"><div>Mengetahui,<br>Ketua Sidang<div class="signature-space"></div><strong>(........................................)</strong></div><div>{{ $school?->school_name ?? '........................' }}, ........................<br>Petugas daftar hadir<div class="signature-space"></div><strong>(........................................)</strong></div></div>
                @elseif ($documentType === 'minutes')
                    <div class="metadata">Hari / tanggal: ............................................................<br>Waktu: .................................... s.d. ....................................<br>Tempat: ................................................................................................................</div>
                    <div class="minutes-body">
                        <p>Pada hari dan tanggal sebagaimana tercantum di atas, telah dilaksanakan sidang Prakerin tahun ajaran {{ $academicYear->name }} untuk peserta didik kelas <strong>{{ $className }}</strong> dengan jumlah peserta <strong>{{ $classInternships->count() }} orang</strong>.</p>
                        <p>Sidang dilaksanakan oleh tim penguji dan pembimbing. Peserta memaparkan hasil pelaksanaan Prakerin dan menjawab pertanyaan penguji sesuai ketentuan yang berlaku.</p>
                        <p>Catatan / keputusan sidang:</p>
                        <div class="notes-lines"></div>
                        <p>Berita acara ini dibuat dengan sebenarnya untuk digunakan sebagaimana mestinya.</p>
                    </div>
                    <div class="signatures"><div>Ketua Sidang<div class="signature-space"></div><strong>(........................................)</strong><br>NIP. ........................................</div><div>Penguji / Pembimbing<div class="signature-space"></div><strong>(........................................)</strong><br>NIP. ........................................</div></div>
                @else
                    <table class="grade-table">
                        <thead><tr><th style="width: 34px">No.</th><th>NIS / Nama peserta didik</th><th style="width: 115px">Tempat Prakerin</th>@foreach ($components as $component)<th>{{ $component->name }}</th>@endforeach<th style="width: 72px">Nilai akhir</th><th style="width: 130px">Tanda tangan penguji</th></tr></thead>
                        <tbody>
                            @foreach ($classInternships as $index => $internship)
                                @php($scoresByComponent = $internship->scores->keyBy('score_component_id'))
                                <tr><td>{{ $index + 1 }}</td><td><strong>{{ $internship->student->student_number }}</strong><br>{{ $internship->student->name }}</td><td>{{ $internship->company->name }}</td>@foreach ($components as $component)<td>{{ $scoresByComponent->get($component->id)?->score !== null ? number_format((float) $scoresByComponent->get($component->id)->score, 2, ',', '.') : '—' }}</td>@endforeach<td><strong>{{ $internship->score !== null ? number_format((float) $internship->score, 2, ',', '.') : '—' }}</strong></td><td></td></tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="signatures"><div>Ketua Sidang<div class="signature-space"></div><strong>(........................................)</strong></div><div>Guru pembimbing<div class="signature-space"></div><strong>(........................................)</strong></div></div>
                @endif
            </section>
        @endforeach
    @endforeach
</body>
</html>
