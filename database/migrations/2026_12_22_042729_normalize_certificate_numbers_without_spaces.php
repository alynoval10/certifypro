<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('certificates')
            ->select(['id', 'certificate_number'])
            ->orderBy('id')
            ->chunkById(500, function (Collection $certificates): void {
                foreach ($certificates as $certificate) {
                    $number = str_replace(' ', '', (string) $certificate->certificate_number);

                    if ($number !== $certificate->certificate_number) {
                        DB::table('certificates')->where('id', $certificate->id)->update(['certificate_number' => $number]);
                    }
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('certificates')
            ->select(['id', 'certificate_number'])
            ->orderBy('id')
            ->chunkById(500, function (Collection $certificates): void {
                foreach ($certificates as $certificate) {
                    $number = preg_replace('/^(\d{3,})\.(?=\d)/', '$1. ', (string) $certificate->certificate_number);

                    if ($number !== $certificate->certificate_number) {
                        DB::table('certificates')->where('id', $certificate->id)->update(['certificate_number' => $number]);
                    }
                }
            });
    }
};
