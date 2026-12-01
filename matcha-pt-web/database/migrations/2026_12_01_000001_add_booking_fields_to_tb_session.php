<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kegiatan (sesi) yang dibuat dari booking: satu booking maksimal satu kegiatan.
     */
    public function up(): void
    {
        Schema::table('tb_session', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_session', 'booking_id')) {
                $table->unsignedBigInteger('booking_id')->nullable()->unique();
            }
            if (! Schema::hasColumn('tb_session', 'jenis_kegiatan')) {
                $table->string('jenis_kegiatan')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('tb_session', function (Blueprint $table) {
            $table->dropUnique(['booking_id']);
            $table->dropColumn(['booking_id', 'jenis_kegiatan']);
        });
    }
};
