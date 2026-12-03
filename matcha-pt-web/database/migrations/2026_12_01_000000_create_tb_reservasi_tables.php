<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Booking lapangan: satu booking (satu kode) memiliki banyak slot jam.
     * Tipe 'blokir' dipakai owner untuk menutup jadwal tanpa pelanggan.
     */
    public function up(): void
    {
        if (! Schema::hasTable('tb_reservasi')) {
            Schema::create('tb_reservasi', function (Blueprint $table) {
                $table->id('booking_id');
                $table->string('kode_booking', 20)->unique();
                $table->foreignId('court_id')->constrained('tb_court', 'court_id')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('tb_user', 'user_id')->nullOnDelete();
                $table->date('tanggal');
                $table->string('nama_pemesan')->nullable();
                $table->string('no_hp', 30)->nullable();
                $table->string('tipe', 20)->default('user'); // user | manual | blokir
                $table->string('status', 20)->default('aktif'); // aktif | dibatalkan
                $table->string('status_pembayaran', 30)->default('belum_bayar'); // belum_bayar | menunggu_konfirmasi | lunas
                $table->unsignedInteger('total_harga')->default(0);
                $table->text('catatan')->nullable();
                $table->timestamps();

                $table->index(['court_id', 'tanggal']);
            });
        }

        if (! Schema::hasTable('tb_reservasi_slot')) {
            Schema::create('tb_reservasi_slot', function (Blueprint $table) {
                $table->id('booking_slot_id');
                $table->foreignId('booking_id')->constrained('tb_reservasi', 'booking_id')->cascadeOnDelete();
                $table->unsignedBigInteger('court_id');
                $table->date('tanggal');
                $table->unsignedTinyInteger('jam_mulai'); // jam 0-23, durasi 1 jam
                $table->unsignedInteger('harga')->default(0);
                // true = slot terpakai, NULL = dilepas. NULL tidak bentrok di unique index,
                // sehingga slot yang dibatalkan bisa dipesan lagi, tapi slot aktif tidak bisa ganda.
                $table->boolean('aktif')->nullable()->default(true);

                $table->unique(['court_id', 'tanggal', 'jam_mulai', 'aktif'], 'tb_reservasi_slot_no_double');
            });
        }

        // Supabase: tutup akses langsung via PostgREST (anon/authenticated). Laravel memakai role pemilik tabel,
        // yang tidak terkena RLS, dan otorisasi owner/user ditegakkan di controller.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE tb_reservasi ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE tb_reservasi_slot ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_reservasi_slot');
        Schema::dropIfExists('tb_reservasi');
    }
};
