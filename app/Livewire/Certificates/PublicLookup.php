<?php

namespace App\Livewire\Certificates;

use App\Models\Certificate;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class PublicLookup extends Component
{
    public string $code = '';

    public function search(): void
    {
        $validated = $this->validate([
            'code' => ['required', 'string', 'regex:/^[A-Fa-f0-9]{8}$/'],
        ]);
        $code = strtoupper($validated['code']);

        $matches = Certificate::query()
            ->whereRaw("upper(replace(verification_code, '-', '')) like ?", [$code.'%'])
            ->limit(2)
            ->pluck('verification_code');

        if ($matches->isEmpty()) {
            $this->addError('code', 'Sertifikat dengan kode tersebut tidak ditemukan. Periksa kembali kode di pojok kanan bawah sertifikat.');

            return;
        }

        if ($matches->count() > 1) {
            $this->addError('code', 'Kode cocok dengan lebih dari satu sertifikat. Silakan pindai QR untuk membuka verifikasi yang tepat.');

            return;
        }

        $this->redirectRoute('certificates.verify', ['verificationCode' => $matches->first()], navigate: false);
    }

    public function render(): View
    {
        return view('livewire.certificates.public-lookup')
            ->layout('layouts.certificate', ['title' => 'Cari sertifikat']);
    }
}
