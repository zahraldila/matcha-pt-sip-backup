<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Simpan kriteria leaderboard sesi: 'point' (total poin) atau 'win' (jumlah kemenangan).
     */
    public function up(): void
    {
        if (Schema::hasTable('tb_session')) {
            Schema::table('tb_session', function (Blueprint $table) {
                if (! Schema::hasColumn('tb_session', 'rank_by')) {
                    $table->string('rank_by', 10)->default('point')->after('scoring_system');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('tb_session')) {
            Schema::table('tb_session', function (Blueprint $table) {
                if (Schema::hasColumn('tb_session', 'rank_by')) {
                    $table->dropColumn('rank_by');
                }
            });
        }
    }
};
