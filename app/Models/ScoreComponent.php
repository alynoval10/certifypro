<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScoreComponent extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'max_score', 'weight', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['max_score' => 'decimal:2', 'weight' => 'decimal:2', 'is_active' => 'boolean'];
    }

    /** @return array<string, string> */
    public static function rubricDescriptions(): array
    {
        return [
            'SIKAP' => 'Disiplin · Kerja sama · Inisiatif · Tanggung jawab · Kejujuran',
            'KUALITAS KERJA' => 'Persiapan kerja · Proses kerja · Hasil kerja · Sikap kerja · Waktu pengerjaan',
            'KOMPETENSI TEKNIS' => 'Instalasi PC/laptop · Media jaringan dan K3LH · Perbaikan periferal dan instalasi ulang · Instalasi jaringan kabel/nirkabel · Koneksi LAN/WAN · Penyambungan fiber optik',
            'SIDANG PRAKERIN' => 'Penguasaan materi · Sistematika presentasi · Ketepatan menjawab · Komunikasi · Sikap saat sidang',
            'PRAKTIK SIDANG PRAKERIN' => 'Persiapan alat dan bahan · Ketepatan prosedur · Penggunaan alat · Penerapan K3LH · Hasil praktik',
        ];
    }

    public function description(): ?string
    {
        return self::rubricDescriptions()[$this->name] ?? null;
    }

    public function internshipScores(): HasMany
    {
        return $this->hasMany(InternshipScore::class);
    }
}
