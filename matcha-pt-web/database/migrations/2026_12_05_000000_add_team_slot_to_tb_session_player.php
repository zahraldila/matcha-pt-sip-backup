<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Urutan pemain sesi yang pasti: format tim memasangkan pemain per dua sesuai urutan ini,
     * dan Host bisa menukar/mengacak pasangan dengan menukar nilainya.
     */
    public function up(): void
    {
        if (! Schema::hasTable('tb_session_player') || Schema::hasColumn('tb_session_player', 'team_slot')) {
            return;
        }

        if (DB::getDriverName() === 'pgsql') {
            // BIGSERIAL mengisi baris lama sesuai urutan fisik saat ini (pasangan yang sedang tampil tetap sama),
            // dan baris baru otomatis mendapat nilai berikutnya = urutan join.
            DB::statement('ALTER TABLE tb_session_player ADD COLUMN team_slot BIGSERIAL');

            return;
        }

        Schema::table('tb_session_player', function (Blueprint $table) {
            $table->unsignedBigInteger('team_slot')->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('tb_session_player') && Schema::hasColumn('tb_session_player', 'team_slot')) {
            Schema::table('tb_session_player', function (Blueprint $table) {
                $table->dropColumn('team_slot');
            });
        }
    }
};
