<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('certificates')
            ->whereNotNull('certificate_number')
            ->orderBy('id')
            ->get(['id', 'certificate_number'])
            ->each(function (object $certificate): void {
                if (preg_match('/^(.+)\/(\d+)$/', $certificate->certificate_number, $matches) !== 1) {
                    return;
                }

                DB::table('certificates')
                    ->where('id', $certificate->id)
                    ->update(['certificate_number' => $matches[2].'. '.$matches[1]]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('certificates')
            ->whereNotNull('certificate_number')
            ->orderBy('id')
            ->get(['id', 'certificate_number'])
            ->each(function (object $certificate): void {
                if (preg_match('/^(\d+)\. (.+)$/', $certificate->certificate_number, $matches) !== 1) {
                    return;
                }

                DB::table('certificates')
                    ->where('id', $certificate->id)
                    ->update(['certificate_number' => $matches[2].'/'.$matches[1]]);
            });
    }
};
