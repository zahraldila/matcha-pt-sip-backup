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
                            <button type="button" onclick="openKegiatan({{ $b->booking_id }}, @json(($venue?->nama_venue ?? 'Venue').' • '.$b->court?->nama_court), {{ (int) $b->court?->sport_id }})"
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
        <form method="POST" action="{{ route('games.schedule.post') }}" class="w-full max-w-lg bg-white rounded-xl p-5 space-y-3 relative">
            @csrf
            <input type="hidden" name="booking_id" id="kegiatanBookingId" value="{{ old('booking_id') }}">
            <button type="button" onclick="closeKegiatan()" class="absolute top-4 right-4 w-7 h-7 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center text-xs cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
            <div>
                <h2 class="text-base font-bold text-[#050608]">Buat Kegiatan</h2>
                <p id="kegiatanBookingLabel" class="text-xs text-slate-500 mt-0.5">Venue, lapangan, tanggal, dan jam mengikuti booking.</p>
            </div>
            @unless(auth()->user()->is_host)
                <p class="text-[11px] text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                    Aktifkan <strong>Mode Host</strong> di <a href="{{ route('player.profile') }}" class="font-bold underline">profil</a> dulu untuk membuat kegiatan.
                </p>
            @endunless

            <label class="block text-xs font-bold text-slate-700">Nama Kegiatan
                <input type="text" name="nama_session" value="{{ old('nama_session') }}" required maxlength="255" placeholder="Contoh: Mabar Padel Sabtu Pagi"
                       class="mt-1 w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold focus:border-[#063B00] focus:outline-none">
            </label>
            <div class="grid grid-cols-2 gap-3">
                <label class="block text-xs font-bold text-slate-700">Jenis Kegiatan
                    <select name="jenis_kegiatan" class="mt-1 w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                        @foreach(\App\Models\SessionModel::JENIS_KEGIATAN as $jenis)
                            <option value="{{ $jenis }}" @selected(old('jenis_kegiatan', 'Mabar') === $jenis)>{{ $jenis }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-xs font-bold text-slate-700">Olahraga
                    <select name="sport_id" id="kegiatanSport" class="mt-1 w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                        @foreach($sports as $sport)
                            <option value="{{ $sport->sport_id }}" @selected((int) old('sport_id') === (int) $sport->sport_id)>{{ $sport->nama_sport }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-xs font-bold text-slate-700">Format
                    <select name="format" class="mt-1 w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                        @foreach(['Americano', 'Team Americano'] as $format)
                            <option value="{{ $format }}" @selected(old('format', 'Americano') === $format)>{{ $format }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-xs font-bold text-slate-700">Permainan
                    <select name="jenis_permainan" class="mt-1 w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                        @foreach(['Double', 'Single'] as $jp)
                            <option value="{{ $jp }}" @selected(old('jenis_permainan', 'Double') === $jp)>{{ $jp }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-xs font-bold text-slate-700">Sistem Skor
                    <select name="scoring_system" class="mt-1 w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                        @foreach(\App\Services\Scoring\ScoringService::getAllowedNewScoringSystems() as $scoring)
                            <option value="{{ $scoring }}" @selected(old('scoring_system', 'Total of 3') === $scoring)>{{ $scoring }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-xs font-bold text-slate-700">Kuota Pemain
                    <input type="number" name="jumlah_pemain" min="2" value="{{ old('jumlah_pemain', 4) }}" required
                           class="mt-1 w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </label>
            </div>
            <fieldset class="text-xs text-slate-700 space-y-1.5">
                <legend class="font-bold mb-1">Peran kamu</legend>
                <label class="flex items-center gap-2"><input type="radio" name="include_host_as_player" value="1" class="accent-[#063B00]" @checked(old('include_host_as_player', '1') === '1')> Ikut bermain</label>
                <label class="flex items-center gap-2"><input type="radio" name="include_host_as_player" value="0" class="accent-[#063B00]" @checked(old('include_host_as_player') === '0')> Hanya penyelenggara</label>
            </fieldset>
            <button class="w-full py-2.5 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white font-bold text-xs cursor-pointer">Publikasikan Kegiatan</button>
        </form>
    </div>
    @push('scripts')
    <script>
        function openKegiatan(id, label, sportId) {
            document.getElementById('kegiatanBookingId').value = id;
            document.getElementById('kegiatanBookingLabel').textContent = label + ' — tanggal & jam mengikuti booking.';
            if (sportId) document.getElementById('kegiatanSport').value = sportId;
            document.getElementById('kegiatanModal').style.display = 'flex';
        }
        function closeKegiatan() {
            document.getElementById('kegiatanModal').style.display = 'none';
        }
        @if(old('booking_id'))
            document.getElementById('kegiatanModal').style.display = 'flex';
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
