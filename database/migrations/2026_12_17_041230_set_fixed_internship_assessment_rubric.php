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
        $now = now();
        $rubric = [
            ['name' => 'SIKAP', 'sort_order' => 1],
            ['name' => 'KUALITAS KERJA', 'sort_order' => 2],
            ['name' => 'KOMPETENSI TEKNIS', 'sort_order' => 3],
            ['name' => 'SIDANG PRAKERIN', 'sort_order' => 4],
            ['name' => 'PRAKTIK SIDANG PRAKERIN', 'sort_order' => 5],
        ];

        DB::transaction(function () use ($now, $rubric): void {
            DB::table('score_components')->where('is_active', true)->update(['is_active' => false, 'updated_at' => $now]);

            foreach ($rubric as $component) {
                $values = ['max_score' => 100, 'weight' => 20, 'sort_order' => $component['sort_order'], 'is_active' => true, 'updated_at' => $now];
                $existing = DB::table('score_components')->where('name', $component['name'])->exists();

                DB::table('score_components')->updateOrInsert(
                    ['name' => $component['name']],
                    $existing ? $values : [...$values, 'created_at' => $now],
                );
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $now = now();
        DB::table('score_components')->whereIn('name', [
            'SIKAP',
            'KUALITAS KERJA',
            'KOMPETENSI TEKNIS',
            'SIDANG PRAKERIN',
            'PRAKTIK SIDANG PRAKERIN',
        ])->update(['is_active' => false, 'updated_at' => $now]);

        DB::table('score_components')->whereIn('name', [
            'Kedisiplinan',
            'Ketepatan waktu',
            'Kerajinan',
            'Tanggung jawab',
            'Kerja sama',
        ])->update(['is_active' => true, 'updated_at' => $now]);
    }
};
