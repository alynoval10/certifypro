<div @class(['print-batch', 'print-batch-front' => $printSide === 'front', 'print-batch-back' => $printSide === 'back', 'print-batch-both' => $printSide === 'both'])>
    <style>
        @media print {
            .print-batch-front .batch-entry:not(:last-child) .certificate-sheet { break-after: page; page-break-after: always; }
            .print-batch-back .batch-entry:not(:last-child) .certificate-back,
            .print-batch-both .batch-entry:not(:last-child) .certificate-back { break-after: page; page-break-after: always; }
        }
    </style>
    <div class="no-print mx-auto mb-6 flex max-w-5xl flex-col gap-4 rounded-2xl border border-indigo-100 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-sm font-bold text-slate-900">Cetak {{ $certificates->count() }} sertifikat</h1>
            @if ($printSide === 'front')
                <p class="mt-1 text-[10px] text-slate-500">Mencetak sisi depan semua sertifikat terpilih.</p>
            @elseif ($printSide === 'back')
                <p class="mt-1 text-[10px] text-slate-500">Untuk cetak manual, cetak sisi depan terlebih dahulu lalu masukkan kembali kertas untuk mencetak sisi belakang.</p>
            @else
                <p class="mt-1 text-[10px] text-slate-500">Mencetak sisi depan dan belakang tiap sertifikat berurutan.</p>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <label class="sr-only" for="print-side">Sisi sertifikat</label>
            <select id="print-side" class="search-input" wire:model.live="printSide">
                <option value="front">Depan saja</option>
                <option value="back">Belakang saja</option>
                <option value="both">Depan dan belakang</option>
            </select>
            @if ($printSide !== 'back')
                <label class="flex items-center gap-2 text-[10px] text-slate-600">
                    <input type="checkbox" wire:model.live="showFrontCompanyLeader" class="size-4 rounded border-slate-300 text-indigo-600">
                    Cantumkan pimpinan DUDI
                </label>
            @endif
            @if ($printSide !== 'front')
                <label class="flex items-center gap-2 text-[10px] text-slate-600">
                    <input type="checkbox" wire:model.live="showBackDudiMentor" class="size-4 rounded border-slate-300 text-indigo-600">
                    Cantumkan pembimbing DUDI
                </label>
            @endif
            @if ($printSide === 'back')
                <label class="flex items-center gap-2 text-[10px] text-slate-600">
                    <input type="checkbox" wire:model.live="reverseBackOrder" class="size-4 rounded border-slate-300 text-indigo-600">
                    Urutkan belakang terbalik
                </label>
            @endif
            <a href="{{ route('certificates.index') }}" class="secondary-button">Kembali</a>
            <button type="button" onclick="window.print()" class="primary-button">Cetak {{ $printSide === 'both' ? 'depan & belakang' : ($printSide === 'front' ? 'depan' : 'belakang') }}</button>
        </div>
    </div>
    @foreach ($certificates as $certificate)
        @php
            $template = $certificate->template ?? $activeTemplate;
            $qrCode = $qrCodes[$certificate->id];
            $verificationUrl = $verificationUrls[$certificate->id];
            $batchMode = true;
        @endphp
        <div class="batch-entry">
            @include('certificates.show')
        </div>
    @endforeach
</div>
