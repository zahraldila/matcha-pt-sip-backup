@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    @include('bookings.partials.flash')

    <div class="border-b border-slate-200 pb-4 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-[#050608]">Booking Saya</h1>
            <p class="text-xs text-slate-500 mt-0.5">Status booking, pembayaran, dan riwayat pemesanan lapangan kamu.</p>
        </div>
        <a href="{{ route('venues.index') }}" class="inline-flex items-center gap-1.5 bg-[#063B00] hover:bg-[#042a00] text-white font-bold px-3.5 py-2 rounded-xl text-xs transition-all shadow-xs">
            <i class="fa-solid fa-plus text-[10px]"></i> Booking Lapangan
        </a>
    </div>

    @forelse($bookings as $b)
        @php
            $start = $service->startsAt($b);
            $selesai = $b->status === 'aktif' && $start->copy()->addHours(max(count($b->hours()), 1))->isPast();
            $statusLabel = $b->status === 'dibatalkan' ? 'Dibatalkan' : ($selesai ? 'Selesai' : 'Aktif');
            $statusClass = $b->status === 'dibatalkan' ? 'bg-rose-50 text-rose-700 border-rose-200' : ($selesai ? 'bg-slate-100 text-slate-600 border-slate-200' : 'bg-[#EBF8D8] text-[#063B00] border-[#063B00]/25');
            $payClass = ['lunas' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'menunggu_konfirmasi' => 'bg-amber-50 text-amber-800 border-amber-200'][$b->status_pembayaran] ?? 'bg-slate-50 text-slate-600 border-slate-200';
            $venue = $b->court?->venue;
            $wa = preg_replace('/\D/', '', (string) $venue?->no_whatsapp);
        @endphp
        <div class="clean-card rounded-xl p-5 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] font-extrabold tracking-widest text-slate-400 uppercase">{{ $b->kode_booking }}</p>
                    <h3 class="text-sm font-bold text-slate-900 truncate">{{ $venue?->nama_venue ?? 'Venue' }} • {{ $b->court?->nama_court }}</h3>
                    <p class="text-xs text-slate-600 mt-0.5">
                        <i class="fa-regular fa-calendar text-slate-400"></i>
                        {{ \Illuminate\Support\Carbon::parse($b->tanggal)->locale('id')->translatedFormat('l, j F Y') }}
                        <span class="text-slate-300">•</span>
                        <i class="fa-regular fa-clock text-slate-400"></i> {{ $b->hoursLabel() }}
                    </p>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <span class="text-[10px] px-2 py-0.5 rounded-full font-bold border {{ $statusClass }}">{{ $statusLabel }}</span>
                    @if($b->status === 'aktif')
                        <span class="text-[10px] px-2 py-0.5 rounded-full font-bold border {{ $payClass }}">{{ $b->pembayaranLabel() }}</span>
                    @endif
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-t border-slate-100 pt-3">
                <p class="text-xs text-slate-600">
                    {{ count($b->hours()) ?: $b->slots->count() }} jam • Total
                    <strong class="text-[#063B00] text-sm">Rp {{ number_format($b->total_harga, 0, ',', '.') }}</strong>
                </p>
                @if($b->status === 'aktif' && ! $selesai)
                    <div class="flex flex-wrap items-center gap-2">
                        @if($b->status_pembayaran === 'belum_bayar')
                            <form method="POST" action="{{ route('bookings.pay', $b->booking_id) }}">
                                @csrf
                                <button class="px-3 py-1.5 rounded-lg bg-[#063B00] hover:bg-[#042a00] text-white font-bold text-xs cursor-pointer">Saya Sudah Bayar</button>
                            </form>
                        @endif
                        @if($wa)
                            <a target="_blank" rel="noopener" href="https://wa.me/{{ str_starts_with($wa, '0') ? '62'.substr($wa, 1) : $wa }}?text={{ urlencode("Halo, saya ingin konfirmasi booking {$b->kode_booking}.") }}"
                               class="px-3 py-1.5 rounded-lg border border-[#063B00] text-[#063B00] font-bold text-xs hover:bg-[#EBF8D8]">WhatsApp Venue</a>
                        @endif
                        @if($b->session)
                            <a href="{{ route('games.show', $b->session->session_id) }}"
                               class="px-3 py-1.5 rounded-lg bg-[#EBF8D8] border border-[#063B00]/25 text-[#063B00] font-bold text-xs hover:bg-[#A8E63A]/40">
                                <i class="fa-solid fa-users text-[10px]"></i> Lihat Kegiatan
                            </a>
                        @elseif($start->isFuture())
                            <button type="button" onclick="openKegiatan(this)" data-booking-id="{{ $b->booking_id }}" data-sport-id="{{ (int) $b->court?->sport_id }}"
                                    data-tempat="{{ collect([$b->court?->sport?->nama_sport, $venue?->nama_venue, $b->court?->nama_court, $venue?->kota])->filter()->join(' · ') }}"
                                    data-waktu="{{ \Illuminate\Support\Carbon::parse($b->tanggal)->locale('id')->translatedFormat('j M Y') }} · {{ $b->hoursLabel() }} WIB"
                                    class="px-3 py-1.5 rounded-lg bg-[#A8E63A] hover:bg-[#97d42f] text-[#063B00] font-bold text-xs cursor-pointer">
                                <i class="fa-solid fa-plus text-[10px]"></i> Buat Kegiatan
                            </button>
                        @endif
                        @if($service->userCanChange($b))
                            <button type="button" onclick="openReschedule({{ $b->booking_id }}, {{ $b->court_id }}, '{{ $b->tanggal }}', @json($b->hours()))"
                                    class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 font-bold text-xs hover:bg-slate-50 cursor-pointer">Ubah Jadwal</button>
                            <form method="POST" action="{{ route('bookings.cancel', $b->booking_id) }}" onsubmit="return confirm('Batalkan booking {{ $b->kode_booking }}? Slot akan dibuka untuk pemain lain.')">
                                @csrf
                                <button class="px-3 py-1.5 rounded-lg border border-rose-500 text-rose-600 font-bold text-xs hover:bg-rose-50 cursor-pointer">Batalkan</button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
            @if($b->status === 'aktif' && $b->status_pembayaran === 'belum_bayar' && ! $selesai)
                <p class="text-[11px] text-slate-500 bg-slate-50 rounded-lg px-3 py-2">
                    Pembayaran dilakukan langsung ke pemilik venue (transfer atau di tempat). Setelah membayar, tekan <strong>Saya Sudah Bayar</strong>; pemilik venue akan memverifikasi menjadi <strong>Lunas</strong>.
                    Pembatalan dan ubah jadwal paling lambat {{ \App\Services\BookingService::BATAS_JAM_PERUBAHAN }} jam sebelum jadwal bermain.
                </p>
            @endif
        </div>
    @empty
        <div class="text-center py-12 text-slate-400 text-xs bg-slate-50 rounded-xl border border-dashed border-slate-200">
            Kamu belum punya booking. <a href="{{ route('venues.index') }}" class="text-[#063B00] font-bold">Cari lapangan</a>.
        </div>
    @endforelse
</div>

@if($bookings->isNotEmpty())
    <div id="rescheduleModal" class="fixed inset-0 items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto" style="display:none; z-index: 99999;" onclick="if(event.target === this) closeReschedule();">
        <div class="w-full max-w-2xl relative">
            <button type="button" onclick="closeReschedule()" class="absolute top-4 right-4 z-10 w-7 h-7 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center text-xs cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
            <div class="bg-white rounded-xl">
                @include('bookings.partials.booking-widget', [
                    'mode' => 'reschedule',
                    'widgetId' => 'rescheduleWidget',
                    'action' => '#',
                    'courts' => $bookings->pluck('court')->filter()->unique('court_id')->map(fn ($c) => ['id' => $c->court_id, 'name' => $c->nama_court, 'harga_per_jam' => (int) $c->harga_per_jam])->values(),
                ])
            </div>
        </div>
    </div>
    <div id="kegiatanModal" class="fixed inset-0 items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto" style="display:none; z-index: 99999;" onclick="if(event.target === this) closeKegiatan();">
        <form method="POST" action="{{ route('games.schedule.post') }}" class="w-full max-w-xl bg-white rounded-3xl p-6 space-y-4 relative">
            @csrf
            <input type="hidden" name="booking_id" id="kegiatanBookingId" value="{{ old('booking_id') }}">
            {{-- Dipakai hanya jika court belum punya sport; format & sistem skor memakai default server. --}}
            <input type="hidden" name="sport_id" id="kegiatanSport" value="{{ old('sport_id', $sports->first()?->sport_id) }}">
            <div class="flex items-start justify-between gap-3">
                <h2 class="text-xl font-black text-[#0B2A12]">Buat kegiatan dari booking</h2>
                <button type="button" onclick="closeKegiatan()" aria-label="Tutup" class="shrink-0 w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center text-xs cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
            </div>
            @unless(auth()->user()->is_host)
                <p class="text-[11px] text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                    Aktifkan <strong>Mode Host</strong> di <a href="{{ route('player.profile') }}" class="font-bold underline">profil</a> dulu untuk membuat kegiatan.
                </p>
            @endunless
            @if(old('booking_id') && $errors->any())
                <p class="text-[11px] text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">{{ $errors->first() }}</p>
            @endif

            <label class="block text-sm font-bold text-[#0B2A12]">Jenis kegiatan
                <select name="jenis_kegiatan" class="mt-1.5 w-full bg-[#EBF8D8]/50 border border-[#063B00]/15 rounded-xl px-3 py-2.5 text-sm font-medium focus:border-[#063B00] focus:outline-none">
                    @foreach(\App\Models\SessionModel::JENIS_KEGIATAN as $jenis)
                        <option value="{{ $jenis }}" @selected(old('jenis_kegiatan', 'Mabar') === $jenis)>{{ $jenis }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-bold text-[#0B2A12]">Nama
                <input type="text" name="nama_session" value="{{ old('nama_session') }}" required maxlength="255"
                       class="mt-1.5 w-full bg-white border border-slate-200 rounded-xl px-3 py-2.5 text-sm font-medium focus:border-[#063B00] focus:outline-none">
            </label>
            <div class="text-xs text-slate-500 leading-relaxed py-1">
                <p id="kegiatanTempat"></p>
                <p id="kegiatanWaktu"></p>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <label class="block text-sm font-bold text-[#0B2A12]">Kapasitas
                    <input type="number" name="jumlah_pemain" min="2" value="{{ old('jumlah_pemain', 8) }}" required
                           class="mt-1.5 w-full bg-white border border-slate-200 rounded-xl px-3 py-2.5 text-sm font-medium focus:border-[#063B00] focus:outline-none">
                </label>
                <label class="block text-sm font-bold text-[#0B2A12]">Penyelenggara
                    <select name="include_host_as_player" class="mt-1.5 w-full bg-[#EBF8D8]/50 border border-[#063B00]/15 rounded-xl px-3 py-2.5 text-sm font-medium focus:border-[#063B00] focus:outline-none">
                        <option value="1" @selected(old('include_host_as_player', '1') === '1')>Ikut bermain</option>
                        <option value="0" @selected(old('include_host_as_player') === '0')>Hanya penyelenggara</option>
                    </select>
                </label>
            </div>
            <button class="px-5 py-2.5 rounded-xl bg-[#0B2A12] hover:bg-[#063B00] text-white font-bold text-sm cursor-pointer">Terbitkan</button>
        </form>
    </div>
    @push('scripts')
    <script>
        function openKegiatan(btn) {
            document.getElementById('kegiatanBookingId').value = btn.dataset.bookingId;
            document.getElementById('kegiatanTempat').textContent = btn.dataset.tempat;
            document.getElementById('kegiatanWaktu').textContent = btn.dataset.waktu;
            if (btn.dataset.sportId !== '0') document.getElementById('kegiatanSport').value = btn.dataset.sportId;
            document.getElementById('kegiatanModal').style.display = 'flex';
        }
        function closeKegiatan() {
            document.getElementById('kegiatanModal').style.display = 'none';
        }
        @if(old('booking_id'))
            document.querySelector('[data-booking-id="{{ (int) old('booking_id') }}"]')?.click();
        @endif
        function openReschedule(id, courtId, date, hours) {
            document.getElementById('rescheduleModal').style.display = 'flex';
            document.getElementById('rescheduleWidget').picker.open(courtId, date, hours, `/bookings/${id}/reschedule`);
        }
        function closeReschedule() {
            document.getElementById('rescheduleModal').style.display = 'none';
        }
    </script>
    @endpush
@endif
@endsection
