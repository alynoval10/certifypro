<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('rank_certificates', function (Blueprint $table): void {
            $table->uuid('verification_code')->nullable()->unique();
        });

        DB::table('rank_certificates')->select('id')->orderBy('id')->chunkById(100, function (Collection $certificates): void {
            foreach ($certificates as $certificate) {
                DB::table('rank_certificates')->where('id', $certificate->id)->update([
                    'verification_code' => (string) Str::uuid(),
                ]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rank_certificates', function (Blueprint $table): void {
            $table->dropUnique(['verification_code']);
            $table->dropColumn('verification_code');
        });
    }
};
