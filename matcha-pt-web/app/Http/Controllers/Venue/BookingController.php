<?php

namespace App\Http\Controllers\Venue;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Sport;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Booking lapangan dari sisi user (pemain). */
class BookingController extends Controller
{
    public function __construct(private BookingService $service) {}

    /** JSON ketersediaan slot. Nama pemesan tidak dikirim demi privasi. */
    public function schedule(Request $request, $courtId)
    {
        $data = $request->validate(['tanggal' => 'required|date_format:Y-m-d']);
        $court = Court::with('venue')->findOrFail((int) $courtId);

        return response()->json([
            'harga_per_jam' => (int) $court->harga_per_jam,
            'slots' => array_map(fn ($s) => [
                'jam' => $s['jam'],
                'label' => $s['label'],
                'tersedia' => $s['status'] === 'tersedia',
                'status' => $s['status'], // tersedia|terisi|blokir|lewat, untuk label slot di UI
                // Owner yang memindah booking di venue-nya boleh memilih ulang slot booking itu sendiri.
                'milik_saya' => $s['booking'] && Auth::check() && ($s['booking']->user_id == Auth::id()
                    || ($s['booking']->booking_id == $request->query('booking') && $court->venue?->owner_user_id == Auth::id())),
            ], $this->service->schedule($court, $data['tanggal'])),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'court_id' => 'required|integer',
            'tanggal' => 'required|date_format:Y-m-d|after_or_equal:today',
            'jam' => 'required|array|min:1|max:24',
            'jam.*' => 'integer|between:0,23',
            'no_hp' => 'nullable|string|max:30',
            'catatan' => 'nullable|string|max:500',
        ]);
        $court = Court::with('venue')->findOrFail($data['court_id']);
        if (($court->status_ketersediaan ?? 'Available') !== 'Available') {
            return back()->withErrors(['jam' => 'Lapangan sedang tidak dapat dipesan.']);
        }

        $user = Auth::user();
        $booking = $this->service->create($court, $data['tanggal'], $data['jam'], [
            'user_id' => $user->user_id,
            'tipe' => 'user',
            'nama_pemesan' => $user->nama,
            'no_hp' => ($data['no_hp'] ?? null) ?: $user->no_hp,
            'catatan' => isset($data['catatan']) ? strip_tags($data['catatan']) : null,
        ]);

        return redirect()->route('bookings.index')
            ->with('success', "Booking {$booking->kode_booking} berhasil dibuat. Silakan lakukan pembayaran.");
    }

    public function index()
    {
        $bookings = Booking::with(['court.venue', 'court.sport', 'slots', 'session'])
            ->where('user_id', Auth::id())
            ->orderByDesc('tanggal')
            ->orderByDesc('booking_id')
            ->get();

        return view('bookings.index', [
            'bookings' => $bookings,
            'sports' => Sport::orderBy('nama_sport')->get(),
            'service' => $this->service,
        ]);
    }

    /** Pembayaran manual: user konfirmasi sudah bayar, owner yang menandai lunas. */
    public function pay($id)
    {
        $booking = $this->mine($id);
        if ($booking->status !== 'aktif' || $booking->status_pembayaran !== 'belum_bayar') {
            return back()->withErrors(['booking' => 'Status pembayaran booking ini tidak dapat diubah.']);
        }
        $booking->update(['status_pembayaran' => 'menunggu_konfirmasi']);

        return back()->with('success', 'Konfirmasi pembayaran terkirim. Menunggu verifikasi pemilik venue.');
    }

    public function cancel($id)
    {
        $booking = $this->mine($id);
        if (! $this->service->userCanChange($booking)) {
            return back()->withErrors(['booking' => 'Booking hanya dapat dibatalkan paling lambat '.BookingService::BATAS_JAM_PERUBAHAN.' jam sebelum jadwal bermain.']);
        }
        $this->service->cancel($booking);

        return back()->with('success', "Booking {$booking->kode_booking} dibatalkan. Slot telah dibuka kembali.");
    }

    public function reschedule(Request $request, $id)
    {
        $booking = $this->mine($id);
        if (! $this->service->userCanChange($booking)) {
            return back()->withErrors(['booking' => 'Jadwal hanya dapat diubah paling lambat '.BookingService::BATAS_JAM_PERUBAHAN.' jam sebelum jadwal bermain.']);
        }
        $data = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d|after_or_equal:today',
            'jam' => 'required|array|min:1|max:24',
            'jam.*' => 'integer|between:0,23',
        ]);
        $this->service->reschedule($booking, $data['tanggal'], $data['jam']);

        return back()->with('success', "Jadwal booking {$booking->kode_booking} berhasil diubah.");
    }

    private function mine($id): Booking
    {
        return Booking::with(['court.venue', 'slots'])
            ->where('user_id', Auth::id())
            ->findOrFail((int) $id);
    }
}
