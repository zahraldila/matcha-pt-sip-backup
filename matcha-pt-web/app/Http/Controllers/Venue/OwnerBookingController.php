<?php

namespace App\Http\Controllers\Venue;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/** Dashboard & kalender booking untuk Owner Venue. Hanya data venue milik owner yang bisa diakses. */
class OwnerBookingController extends Controller
{
    public function __construct(private BookingService $service) {}

    public function dashboard(Request $request)
    {
        $tanggal = $request->query('tanggal');
        $tanggal = $tanggal && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) ? $tanggal : today()->toDateString();
        $cabor = $request->query('cabor', 'all');

        $venues = $this->ownedVenues()->with('courts.sport')->orderBy('nama_venue')->get();
        $venue = $venues->firstWhere('venue_id', (int) $request->query('venue')) ?? $venues->first();

        $courts = collect($venue?->courts ?? [])
            ->filter(fn ($c) => $cabor === 'all' || strcasecmp((string) $c->sport?->nama_sport, $cabor) === 0)
            ->values()
            ->map(function ($court) use ($tanggal, $venue) {
                $court->setRelation('venue', $venue);

                return ['court' => $court, 'jadwal' => $this->service->schedule($court, $tanggal)];
            });

        $courtIds = $venues->flatMap->courts->pluck('court_id');
        $base = fn () => Booking::whereIn('court_id', $courtIds)->where('tipe', '!=', 'blokir');
        $monthStart = today()->startOfMonth()->toDateString();
        $monthEnd = today()->endOfMonth()->toDateString();

        $ringkasan = [
            'booking_hari_ini' => $base()->where('status', 'aktif')->where('tanggal', $tanggal)->count(),
            'menunggu_konfirmasi' => $base()->where('status', 'aktif')->where('status_pembayaran', 'menunggu_konfirmasi')->count(),
            'pendapatan_bulan_ini' => (int) $base()->where('status', 'aktif')->where('status_pembayaran', 'lunas')
                ->whereBetween('tanggal', [$monthStart, $monthEnd])->sum('total_harga'),
            'booking_bulan_ini' => $base()->where('status', 'aktif')->whereBetween('tanggal', [$monthStart, $monthEnd])->count(),
        ];

        $pendapatanPerCourt = $base()->where('status', 'aktif')->where('status_pembayaran', 'lunas')
            ->whereBetween('tanggal', [$monthStart, $monthEnd])
            ->selectRaw('court_id, SUM(total_harga) as total, COUNT(*) as jumlah')
            ->groupBy('court_id')->get()->keyBy('court_id');

        $perubahanTerbaru = $base()->with(['court', 'slots'])->orderByDesc('updated_at')->limit(6)->get();

        return view('owner.dashboard', [
            'venues' => $venues,
            'venue' => $venue,
            'courts' => $courts,
            'tanggal' => $tanggal,
            'cabor' => $cabor,
            'days' => collect(range(0, 6))->map(fn ($i) => today()->addDays($i)),
            'selectedDate' => Carbon::parse($tanggal),
            'ringkasan' => $ringkasan,
            'pendapatanPerCourt' => $pendapatanPerCourt,
            'perubahanTerbaru' => $perubahanTerbaru,
        ]);
    }

    /** Booking manual (pelanggan via telepon/datang langsung) atau blokir jadwal. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'court_id' => 'required|integer',
            'tanggal' => 'required|date_format:Y-m-d',
            'jam' => 'required|array|min:1|max:24',
            'jam.*' => 'integer|between:0,23',
            'tipe' => 'required|in:manual,blokir',
            'nama_pemesan' => 'required_if:tipe,manual|nullable|string|max:100',
            'no_hp' => 'nullable|string|max:30',
            'status_pembayaran' => 'nullable|in:belum_bayar,lunas',
            'catatan' => 'nullable|string|max:500',
        ]);
        $court = $this->ownedCourt($data['court_id']);
        $isBlock = $data['tipe'] === 'blokir';

        $booking = $this->service->create($court, $data['tanggal'], $data['jam'], [
            'tipe' => $data['tipe'],
            'nama_pemesan' => $isBlock ? 'Jadwal Diblokir' : strip_tags($data['nama_pemesan']),
            'no_hp' => $isBlock ? null : ($data['no_hp'] ?? null),
            'status_pembayaran' => $isBlock ? 'lunas' : ($data['status_pembayaran'] ?? 'belum_bayar'),
            'catatan' => isset($data['catatan']) ? strip_tags($data['catatan']) : null,
        ]);

        return back()->with('success', $isBlock ? 'Jadwal berhasil diblokir.' : "Booking manual {$booking->kode_booking} berhasil ditambahkan.");
    }

    public function cancel($id)
    {
        $booking = $this->ownedBooking($id);
        if ($booking->status !== 'aktif') {
            return back()->withErrors(['booking' => 'Booking sudah dibatalkan.']);
        }
        $this->service->cancel($booking);

        return back()->with('success', $booking->tipe === 'blokir' ? 'Blokir jadwal dibuka kembali.' : "Booking {$booking->kode_booking} dibatalkan.");
    }

    public function payment(Request $request, $id)
    {
        $data = $request->validate(['status_pembayaran' => 'required|in:belum_bayar,lunas']);
        $booking = $this->ownedBooking($id);
        $booking->update($data);

        return back()->with('success', "Status pembayaran {$booking->kode_booking}: ".$booking->pembayaranLabel().'.');
    }

    private function ownedVenues()
    {
        return Auth::user()->isAdmin() ? Venue::query() : Venue::where('owner_user_id', Auth::id());
    }

    private function ownedCourt($courtId): Court
    {
        return Court::with('venue')
            ->whereIn('venue_id', $this->ownedVenues()->select('venue_id'))
            ->findOrFail((int) $courtId);
    }

    private function ownedBooking($id): Booking
    {
        return Booking::with(['court.venue', 'slots'])
            ->whereHas('court', fn ($q) => $q->whereIn('venue_id', $this->ownedVenues()->select('venue_id')))
            ->findOrFail((int) $id);
    }
}
