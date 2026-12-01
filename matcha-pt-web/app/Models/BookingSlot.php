<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingSlot extends Model
{
    protected $table = 'tb_reservasi_slot';

    protected $primaryKey = 'booking_slot_id';

    public $timestamps = false;

    protected $fillable = ['booking_id', 'court_id', 'tanggal', 'jam_mulai', 'harga', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class, 'booking_id', 'booking_id');
    }
}
