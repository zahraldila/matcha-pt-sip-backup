<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\SessionModel;
use App\Models\Venue;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /** User boleh batal/ubah jadwal paling lambat sekian jam sebelum slot pertama. */
    public const BATAS_JAM_PERUBAHAN = 2;

    /** Jam mulai slot yang bisa dipesan, dari jam_operasional "06:00 - 23:00 WIB". */
    public function operatingHours(?Venue $venue): array
    {
        $open = 6;
        $close = 23;
        if ($venue && preg_match('/(\d{1,2}):\d{2}\s*-\s*(\d{1,2}):\d{2}/', (string) $venue->jam_operasional, $m)) {
            $open = (int) $m[1];
            $close = (int) $m[2] === 0 ? 24 : (int) $m[2];
        }

        return $close > $open ? range($open, $close - 1) : [];
    }

    /**
     * Jadwal satu court pada satu tanggal.
     *
     * @return array<int, array{jam:int,label:string,status:string,booking:?Booking}>
     */
    public function schedule(Court $court, string $date): array
    {
        $slots = BookingSlot::with('booking.user')
            ->where('court_id', $court->court_id)
            ->where('tanggal', $date)
            ->where('aktif', true)
            ->get()
            ->keyBy(fn ($s) => (int) $s->jam_mulai);

        $now = now();

        return array_map(function (int $h) use ($slots, $date, $now) {
            $booking = $slots->get($h)?->booking;
            $status = match (true) {
                $booking?->tipe === 'blokir' => 'blokir',
                $booking !== null => 'terisi',
                Carbon::parse($date)->setTime($h, 0)->lte($now) => 'lewat',
                default => 'tersedia',
            };

            return [
                'jam' => $h,
                'label' => sprintf('%02d:00 - %02d:00', $h, $h + 1),
                'status' => $status,
                'booking' => $booking,
            ];
        }, $this->operatingHours($court->venue));
    }

    /**
     * Buat booking berisi beberapa slot dalam satu transaksi.
     * Unique index tb_reservasi_slot_no_double menjamin tidak ada double booking walau dua request bersamaan.
     */
    public function create(Court $court, string $date, array $hours, array $attrs): Booking
    {
        $hours = $this->validateHours($court, $date, $hours);
        $price = $attrs['tipe'] === 'blokir' ? 0 : (int) $court->harga_per_jam;

        return $this->guardDouble(fn () => DB::transaction(function () use ($court, $date, $hours, $attrs, $price) {
            $booking = Booking::create($attrs + [
                'kode_booking' => $this->newCode(),
                'court_id' => $court->court_id,
                'tanggal' => $date,
                'total_harga' => $price * count($hours),
            ]);
            $this->insertSlots($booking, $date, $hours, $price);

            return $booking->load('slots');
        }));
    }

    public function reschedule(Booking $booking, string $date, array $hours): Booking
    {
        $court = $booking->court;
        $hours = $this->validateHours($court, $date, $hours);
        // Harga per jam tetap seperti saat booking dibuat; perubahan harga court tidak berlaku surut.
        $price = $booking->tipe === 'blokir' ? 0 : (int) ($booking->slots()->value('harga') ?? $court->harga_per_jam);

        return $this->guardDouble(fn () => DB::transaction(function () use ($booking, $date, $hours, $price) {
            // Lepas slot lama dulu agar jam yang sama di tanggal yang sama boleh dipilih lagi.
            $booking->slots()->delete();
            $this->insertSlots($booking, $date, $hours, $price);
            $booking->update(['tanggal' => $date, 'total_harga' => $price * count($hours)]);
            $booking->load('slots');

            $session = $booking->session;
            if ($session && ! $this->sessionClosed($session)) {
                $time = $this->sessionTime($booking);
                $session->update([
                    'datetime' => "{$time['tanggal']} {$time['jam']}:00",
                    'waktu_session' => "{$time['jam']} WIB ({$time['durasi']})",
                ]);
                SessionModel::flushListCache();
            }

            return $booking;
        }));
    }

    public function cancel(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $booking->slots()->update(['aktif' => null]);
            $booking->update(['status' => 'dibatalkan']);

            $session = $booking->session;
            if ($session && ! $this->sessionClosed($session)) {
                $session->update(['status_session' => 'Cancelled']);
                SessionModel::flushListCache();
            }
        });
    }

    /**
     * Waktu kegiatan dari booking: mulai di slot pertama, selesai di akhir slot terakhir.
     *
     * @return array{tanggal:string,jam:string,durasi:string}
     */
    public function sessionTime(Booking $booking): array
    {
        $hours = $booking->hours();
        $start = min($hours);

        return [
            'tanggal' => $booking->tanggal,
            'jam' => sprintf('%02d:00', $start),
            'durasi' => (max($hours) + 1 - $start).' Jam',
        ];
    }

    private function sessionClosed(SessionModel $session): bool
    {
        return in_array(strtolower((string) $session->status_session), ['finished', 'completed', 'cancelled'], true);
    }

    /** Waktu mulai slot pertama booking. */
    public function startsAt(Booking $booking): Carbon
    {
        $first = min($booking->hours() ?: [0]);

        return Carbon::parse($booking->tanggal)->setTime($first, 0);
    }

    public function userCanChange(Booking $booking): bool
    {
        return $booking->status === 'aktif'
            && $this->startsAt($booking)->gt(now()->addHours(self::BATAS_JAM_PERUBAHAN));
    }

    private function validateHours(Court $court, string $date, array $hours): array
    {
        $hours = array_values(array_unique(array_map('intval', $hours)));
        sort($hours);
        $allowed = $this->operatingHours($court->venue);

        if (! $hours) {
            throw ValidationException::withMessages(['jam' => 'Pilih minimal satu slot jam.']);
        }
        if (array_diff($hours, $allowed)) {
            throw ValidationException::withMessages(['jam' => 'Slot jam di luar jam operasional venue.']);
        }
        if (Carbon::parse($date)->setTime($hours[0], 0)->lte(now())) {
            throw ValidationException::withMessages(['jam' => 'Slot jam yang dipilih sudah lewat.']);
        }

        return $hours;
    }

    private function insertSlots(Booking $booking, string $date, array $hours, int $price): void
    {
        BookingSlot::insert(array_map(fn ($h) => [
            'booking_id' => $booking->booking_id,
            'court_id' => $booking->court_id,
            'tanggal' => $date,
            'jam_mulai' => $h,
            'harga' => $price,
            'aktif' => true,
        ], $hours));
    }

    private function guardDouble(callable $fn): Booking
    {
        try {
            return $fn();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['jam' => 'Maaf, sebagian slot yang dipilih baru saja dipesan orang lain. Silakan pilih slot lain.']);
        }
    }

    private function newCode(): string
    {
        do {
            $code = 'MTC-'.strtoupper(Str::random(6));
        } while (Booking::where('kode_booking', $code)->exists());

        return $code;
    }
}
