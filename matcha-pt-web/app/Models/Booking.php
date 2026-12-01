<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $table = 'tb_reservasi';

    protected $primaryKey = 'booking_id';

    protected $fillable = [
        'kode_booking', 'court_id', 'user_id', 'tanggal', 'nama_pemesan', 'no_hp',
        'tipe', 'status', 'status_pembayaran', 'total_harga', 'catatan',
    ];

    // tanggal sengaja tanpa cast 'date': disimpan sebagai 'Y-m-d' agar query per tanggal konsisten di SQLite & Postgres.

    public const PEMBAYARAN_LABEL = [
        'belum_bayar' => 'Belum Bayar',
        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
        'lunas' => 'Lunas',
    ];

    public function court()
    {
        return $this->belongsTo(Court::class, 'court_id', 'court_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function slots()
    {
        return $this->hasMany(BookingSlot::class, 'booking_id', 'booking_id')->orderBy('jam_mulai');
    }

    /** Kegiatan (sesi mabar dll.) yang dibuat dari booking ini. */
    public function session()
    {
        return $this->hasOne(SessionModel::class, 'booking_id', 'booking_id');
    }

    /** Jam slot aktif, mis. [8, 9, 13]. */
    public function hours(): array
    {
        return $this->slots->where('aktif', true)->pluck('jam_mulai')->map(fn ($h) => (int) $h)->values()->all();
    }

    /** Label rentang jam, mis. "08:00 - 10:00, 13:00 - 14:00". */
    public function hoursLabel(): string
    {
        $hours = $this->hours() ?: $this->slots->pluck('jam_mulai')->map(fn ($h) => (int) $h)->all();
        sort($hours);
        $ranges = [];
        foreach ($hours as $h) {
            if ($ranges && end($ranges)[1] === $h) {
                $ranges[array_key_last($ranges)][1] = $h + 1;
            } else {
                $ranges[] = [$h, $h + 1];
            }
        }

        return implode(', ', array_map(fn ($r) => sprintf('%02d:00 - %02d:00', $r[0], $r[1]), $ranges));
    }

    public function pembayaranLabel(): string
    {
        return self::PEMBAYARAN_LABEL[$this->status_pembayaran] ?? $this->status_pembayaran;
    }
}
