<?php

namespace App\Http\Controllers\Venue;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Dashboard & kalender booking untuk Owner Venue. Hanya data venue milik owner yang bisa diakses. */
class OwnerBookingController extends Controller
{
    public const TABS = ['ringkasan', 'kalender', 'booking', 'lapangan', 'pelanggan', 'pendapatan'];

    public function __construct(private BookingService $service) {}

    public function dashboard(Request $request): View
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'ringkasan';
        $tanggal = $this->dateParam($request->query('tanggal')) ?? today()->toDateString();

        $venues = $this->ownedVenues()->with('courts.sport')->orderBy('nama_venue')->get();
        $venue = $venues->firstWhere('venue_id', (int) $request->query('venue')) ?? $venues->first();
        $courts = collect($venue?->courts ?? [])->sortBy('nama_court')->values()
            ->each(fn ($c) => $c->setRelation('venue', $venue));
        $courtIds = $courts->pluck('court_id');

        $data = compact('tab', 'tanggal', 'venues', 'venue', 'courts');
        if ($venue) {
            $data += match ($tab) {
                'ringkasan' => $this->ringkasan($courtIds, $courts),
                'kalender' => $this->kalender($courts, $tanggal),
                'booking' => $this->bookingList($request, $courtIds),
                'pelanggan' => $this->pelanggan($request, $courtIds),
                'pendapatan' => $this->pendapatan($request, $courtIds, $courts),
                default => [],
            };
        }

        return view('owner.dashboard', $data);
    }

    /** Booking manual (pelanggan via telepon/datang langsung) atau blokir jadwal. */
    public function store(Request $request): RedirectResponse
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

    /** Owner boleh memindah booking aktif selama jadwal lamanya belum dimulai. */
    public function reschedule(Request $request, $id): RedirectResponse
    {
        $booking = $this->ownedBooking($id);
        if ($booking->status !== 'aktif' || $this->service->startsAt($booking)->lte(now())) {
            return back()->withErrors(['booking' => 'Hanya booking aktif yang belum dimulai yang dapat diubah.']);
        }
        $data = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d|after_or_equal:today',
            'jam' => 'required|array|min:1|max:24',
            'jam.*' => 'integer|between:0,23',
        ]);
        $this->service->reschedule($booking, $data['tanggal'], $data['jam']);

        return back()->with('success', "Jadwal booking {$booking->kode_booking} berhasil diubah.");
    }

    public function cancel($id): RedirectResponse
    {
        $booking = $this->ownedBooking($id);
        if ($booking->status !== 'aktif') {
            return back()->withErrors(['booking' => 'Booking sudah dibatalkan.']);
        }
        $this->service->cancel($booking);

        return back()->with('success', $booking->tipe === 'blokir' ? 'Blokir jadwal dibuka kembali.' : "Booking {$booking->kode_booking} dibatalkan.");
    }

    public function payment(Request $request, $id): RedirectResponse
    {
        $data = $request->validate(['status_pembayaran' => 'required|in:belum_bayar,lunas']);
        $booking = $this->ownedBooking($id);
        $booking->update($data);

        return back()->with('success', "Status pembayaran {$booking->kode_booking}: ".$booking->pembayaranLabel().'.');
    }

    public function updatePrice(Request $request, $courtId): RedirectResponse
    {
        $data = $request->validate(['harga_per_jam' => 'required|integer|min:0']);
        $court = $this->ownedCourt($courtId);
        $court->update($data);

        return back()->with('success', "Harga {$court->nama_court} berhasil diperbarui.");
    }

    public function updateHours(Request $request, $venueId): RedirectResponse
    {
        $data = $request->validate([
            'jam_buka' => 'required|integer|between:0,23',
            'jam_tutup' => 'required|integer|between:1,24|gt:jam_buka',
            'hari_buka' => 'nullable|string|max:100',
        ]);
        $venue = $this->ownedVenues()->findOrFail((int) $venueId);
        // Format ini dibaca BookingService::operatingHours(); tutup 24 disimpan sebagai 00.
        $venue->update([
            'jam_operasional' => sprintf('%02d:00 - %02d:00 WIB', $data['jam_buka'], $data['jam_tutup'] % 24),
            'hari_buka' => ! empty($data['hari_buka']) ? strip_tags($data['hari_buka']) : $venue->hari_buka,
        ]);

        return back()->with('success', 'Jam operasional berhasil diperbarui.');
    }

    private function ringkasan($courtIds, $courts): array
    {
        $today = today()->toDateString();
        $base = fn () => Booking::whereIn('court_id', $courtIds)->where('tipe', '!=', 'blokir')->where('status', 'aktif');
        $month = [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()];

        $slotHariIni = BookingSlot::whereIn('court_id', $courtIds)->where('tanggal', $today)->where('aktif', true)->count();
        $kapasitas = $courts->sum(fn ($c) => count($this->service->operatingHours($c->venue)));

        return [
            'stat' => [
                'booking_hari_ini' => $base()->where('tanggal', $today)->count(),
                'okupansi' => $kapasitas ? (int) round($slotHariIni / $kapasitas * 100) : 0,
                'menunggu_konfirmasi' => $base()->where('status_pembayaran', 'menunggu_konfirmasi')->count(),
                'pendapatan_bulan_ini' => (int) $base()->where('status_pembayaran', 'lunas')->whereBetween('tanggal', $month)->sum('total_harga'),
                'booking_bulan_ini' => $base()->whereBetween('tanggal', $month)->count(),
            ],
            'jadwalHariIni' => $base()->with(['court', 'user', 'slots'])->where('tanggal', $today)->get()
                ->sortBy(fn ($b) => min($b->hours() ?: [0]))->values(),
            'menungguKonfirmasi' => $base()->with(['court', 'user', 'slots'])->where('status_pembayaran', 'menunggu_konfirmasi')
                ->orderBy('tanggal')->limit(5)->get(),
            'aktivitas' => Booking::whereIn('court_id', $courtIds)->with(['court', 'user', 'slots'])
                ->orderByDesc('updated_at')->limit(6)->get(),
        ];
    }

    private function kalender($courts, string $tanggal): array
    {
        $jadwal = $courts->mapWithKeys(fn ($c) => [$c->court_id => collect($this->service->schedule($c, $tanggal))->keyBy('jam')]);

        return [
            'jadwal' => $jadwal,
            'jamList' => $jadwal->flatMap(fn ($s) => $s->keys())->unique()->sort()->values(),
            'days' => collect(range(0, 6))->map(fn ($i) => today()->addDays($i)),
        ];
    }

    private function bookingList(Request $request, $courtIds): array
    {
        $filter = [
            'q' => trim((string) $request->query('q')),
            'status' => in_array($request->query('status'), ['aktif', 'dibatalkan'], true) ? $request->query('status') : '',
            'bayar' => array_key_exists((string) $request->query('bayar'), Booking::PEMBAYARAN_LABEL) ? $request->query('bayar') : '',
            'dari' => $this->dateParam($request->query('dari')),
            'sampai' => $this->dateParam($request->query('sampai')),
        ];

        $bookings = Booking::whereIn('court_id', $courtIds)->where('tipe', '!=', 'blokir')->with(['court', 'user', 'slots'])
            ->when($filter['q'] !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('kode_booking', 'like', '%'.$filter['q'].'%')
                ->orWhere('nama_pemesan', 'like', '%'.$filter['q'].'%')
                ->orWhere('no_hp', 'like', '%'.$filter['q'].'%')))
            ->when($filter['status'], fn ($q, $v) => $q->where('status', $v))
            ->when($filter['bayar'], fn ($q, $v) => $q->where('status_pembayaran', $v))
            ->when($filter['dari'], fn ($q, $v) => $q->where('tanggal', '>=', $v))
            ->when($filter['sampai'], fn ($q, $v) => $q->where('tanggal', '<=', $v))
            ->orderByDesc('tanggal')->orderByDesc('booking_id')
            ->paginate(15)->withQueryString();

        return compact('bookings', 'filter');
    }

    private function pelanggan(Request $request, $courtIds): array
    {
        $q = mb_strtolower(trim((string) $request->query('q')));

        // shortcut: dikelompokkan di PHP dari semua booking venue; pindah ke GROUP BY SQL kalau booking per venue sudah puluhan ribu.
        $pelanggan = Booking::whereIn('court_id', $courtIds)->where('tipe', '!=', 'blokir')->with('user')->get()
            ->groupBy(fn ($b) => $b->user_id ? 'u'.$b->user_id : 'm'.preg_replace('/\D/', '', (string) $b->no_hp).'|'.mb_strtolower((string) $b->nama_pemesan))
            ->map(function ($items) {
                $aktif = $items->where('status', 'aktif');
                $first = $items->sortByDesc('tanggal')->first();

                return [
                    'nama' => $first->user->nama ?? $first->nama_pemesan ?: 'Pelanggan',
                    'hp' => $first->no_hp ?: $first->user?->no_hp,
                    'email' => $first->user?->email,
                    'online' => (bool) $first->user_id,
                    'jumlah' => $aktif->count(),
                    'batal' => $items->count() - $aktif->count(),
                    'total' => (int) $aktif->where('status_pembayaran', 'lunas')->sum('total_harga'),
                    'terakhir' => $first->tanggal,
                ];
            })
            ->filter(fn ($p) => $q === '' || str_contains(mb_strtolower($p['nama'].' '.$p['hp'].' '.$p['email']), $q))
            ->sortByDesc('jumlah')->values();

        return ['pelanggan' => $pelanggan, 'filter' => ['q' => $request->query('q', '')]];
    }

    private function pendapatan(Request $request, $courtIds, $courts): array
    {
        $bulan = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan')) ? Carbon::parse($request->query('bulan').'-01') : today()->startOfMonth();
        $rows = Booking::whereIn('court_id', $courtIds)->where('tipe', '!=', 'blokir')->where('status', 'aktif')
            ->whereBetween('tanggal', [$bulan->toDateString(), $bulan->copy()->endOfMonth()->toDateString()])
            ->get(['court_id', 'tanggal', 'total_harga', 'status_pembayaran']);
        $lunas = $rows->where('status_pembayaran', 'lunas');

        $perHari = $lunas->groupBy('tanggal')->map->sum('total_harga');
        $harian = collect(range(1, $bulan->daysInMonth))->map(fn ($d) => [
            'tanggal' => $bulan->copy()->day($d),
            'total' => (int) ($perHari[$bulan->copy()->day($d)->toDateString()] ?? 0),
        ]);

        $perCourt = $courts->map(fn ($c) => [
            'court' => $c,
            'total' => (int) $lunas->where('court_id', $c->court_id)->sum('total_harga'),
            'jumlah' => $rows->where('court_id', $c->court_id)->count(),
        ])->sortByDesc('total')->values();

        return [
            'bulan' => $bulan,
            'pendapatan' => [
                'lunas' => (int) $lunas->sum('total_harga'),
                'belum_lunas' => (int) $rows->where('status_pembayaran', '!=', 'lunas')->sum('total_harga'),
                'jumlah' => $rows->count(),
            ],
            'harian' => $harian,
            'perCourt' => $perCourt,
        ];
    }

    private function dateParam($value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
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
