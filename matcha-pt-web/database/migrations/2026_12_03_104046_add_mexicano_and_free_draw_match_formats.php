<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah format Team Mexicano dan Undian Bebas (Mexicano sudah ada sebagai id 2).
     */
    public function up(): void
    {
        if (! Schema::hasTable('tb_match_format')) {
            return;
        }

        $sportId = DB::table('tb_match_format')->orderBy('match_format_id')->value('sport_id')
            ?? DB::table('tb_sport')->orderBy('sport_id')->value('sport_id');
        if ($sportId === null) {
            return;
        }

        $formats = [
            'Mexicano' => 'Pasangan & lawan diundi berdasarkan peringkat sementara setiap ronde.',
            'Team Mexicano' => 'Tim tetap, lawan diundi berdasarkan peringkat tim setiap ronde.',
            'Undian Bebas' => 'Pasangan & lawan diundi acak setiap ronde.',
        ];
        foreach ($formats as $name => $description) {
            $exists = DB::table('tb_match_format')->whereRaw('LOWER(nama_format) = ?', [strtolower($name)])->exists();
            if (! $exists) {
                DB::table('tb_match_format')->insert([
                    'sport_id' => $sportId,
                    'nama_format' => $name,
                    'deskripsi' => $description,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('tb_match_format')) {
            DB::table('tb_match_format')->whereIn('nama_format', ['Team Mexicano', 'Undian Bebas'])->delete();
        }
    }
};
