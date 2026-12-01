@extends('layouts.app')

@section('content')
@php
    $jamSekarang = now()->hour;
    $sapaan = $jamSekarang < 11 ? 'Selamat Pagi' : ($jamSekarang < 15 ? 'Selamat Siang' : ($jamSekarang < 18 ? 'Selamat Sore' : 'Selamat Malam'));
    $rupiah = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $tgl = fn ($d, $format = 'D, j M Y') => \Illuminate\Support\Carbon::parse($d)->locale('id')->translatedFormat($format);
    $url = fn (array $extra = []) => route('owner.dashboard', array_merge(['venue' => $venue?->venue_id, 'tab' => $tab], $extra));
    $bookingService = app(\App\Services\BookingService::class);
    $detailOf = fn ($b) => [
        'id' => $b->booking_id,
        'kode' => $b->kode_booking,
        'nama' => $b->tipe === 'blokir' ? 'Jadwal Diblokir' : ($b->nama_pemesan ?: ($b->user->nama ?? 'Pelanggan')),
        'tipe' => $b->tipe,
        'status' => $b->status,
        'court' => $b->court?->nama_court,
        'court_id' => $b->court_id,
        'tanggal' => $b->tanggal,
        'tanggal_label' => $tgl($b->tanggal, 'l, j M Y'),
        'jam' => $b->hoursLabel(),
        'hours' => $b->hours(),
        'hp' => $b->no_hp ?: $b->user?->no_hp,
        'email' => $b->user?->email,
        'bayar' => $b->status_pembayaran,
        'bayar_label' => $b->pembayaranLabel(),
        'total' => $rupiah($b->total_harga),
        'catatan' => $b->catatan,
        'bisa_ubah' => $b->status === 'aktif' && $b->slots->isNotEmpty() && $bookingService->startsAt($b)->gt(now()),
    ];
    $bayarBadge = fn ($status) => match ($status) {
        'lunas' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'menunggu_konfirmasi' => 'bg-amber-50 text-amber-700 border-amber-200',
        default => 'bg-slate-100 text-slate-600 border-slate-200',
    };
    $tabs = [
        'ringkasan' => ['Ringkasan', 'fa-table-cells-large'],
        'kalender' => ['Kalender', 'fa-calendar-days'],
        'booking' => ['Booking', 'fa-ticket'],
        'lapangan' => ['Lapangan', 'fa-border-all'],
        'pelanggan' => ['Pelanggan', 'fa-user-group'],
        'pendapatan' => ['Pendapatan', 'fa-chart-column'],
    ];
@endphp
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    @include('bookings.partials.flash')

    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-[#063B00]/70">Dashboard Owner Venue</p>
            <h1 class="text-2xl sm:text-3xl font-black text-[#050608] tracking-tight mt-1">{{ $sapaan }}, {{ Auth::user()->nama }}!</h1>
            <p class="text-sm text-slate-500 mt-1">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($venues->count() > 1)
                <label class="relative">
                    <i class="fa-solid fa-location-dot absolute left-3 top-1/2 -translate-y-1/2 text-[11px] text-[#063B00]"></i>
                    <select onchange="location.href=this.value" class="appearance-none rounded-xl border border-slate-200 bg-white pl-8 pr-8 py-2 text-xs font-bold text-slate-800 focus:border-[#063B00] focus:ring-[#063B00]">
                        @foreach($venues as $v)
                            <option value="{{ route('owner.dashboard', ['venue' => $v->venue_id, 'tab' => $tab]) }}" @selected($venue?->venue_id == $v->venue_id)>{{ $v->nama_venue }}</option>
                        @endforeach
                    </select>
                    <i class="fa-solid fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-[9px] text-slate-400 pointer-events-none"></i>
                </label>
            @elseif($venue)
                <span class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-800">
                    <i class="fa-solid fa-location-dot text-[11px] text-[#063B00]"></i> {{ $venue->nama_venue }}
                </span>
            @endif
            <a href="{{ route('venues.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white font-bold text-xs transition-colors">
                <i class="fa-solid fa-plus text-[10px] text-[#A8E63A]"></i> Tambah Venue
            </a>
        </div>
    </div>

    @if(! $venue)
        <div class="clean-card rounded-2xl text-center py-14 px-6">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-[#EBF8D8] text-[#063B00] flex items-center justify-center text-xl"><i class="fa-solid fa-store"></i></div>
            <h2 class="mt-4 text-lg font-black text-[#050608]">Belum ada venue</h2>
            <p class="text-sm text-slate-500 mt-1">Tambahkan venue pertama untuk mulai menerima booking.</p>
            <a href="{{ route('venues.create') }}" class="inline-flex mt-5 px-5 py-2.5 rounded-xl bg-[#063B00] text-white text-sm font-bold hover:bg-[#042a00]">Tambah Venue</a>
        </div>
    @else
        <!-- Navigasi tab -->
        <nav class="grid grid-cols-3 sm:grid-cols-6 gap-2 sm:gap-3" aria-label="Menu dashboard owner">
            @foreach($tabs as $key => [$label, $icon])
                @php $active = $tab === $key; @endphp
                <a href="{{ route('owner.dashboard', ['venue' => $venue->venue_id, 'tab' => $key]) }}" @if($active) aria-current="page" @endif
                   class="relative overflow-hidden rounded-2xl border px-2 py-3.5 flex flex-col items-center gap-2 text-center transition-all
                          {{ $active ? 'bg-linear-to-br from-[#063B00] to-[#0d5c05] border-[#063B00] text-white shadow-md' : 'bg-white border-slate-200 text-slate-700 hover:border-[#063B00]/40 hover:shadow-sm' }}">
                    @if($active)
                        <span class="absolute -right-6 -bottom-6 w-16 h-16 rotate-45 border-2 border-[#A8E63A]/20 rounded-xl"></span>
                    @endif
                    <span class="w-9 h-9 rounded-xl flex items-center justify-center text-sm {{ $active ? 'bg-[#A8E63A] text-[#063B00]' : 'bg-[#EBF8D8] text-[#063B00]' }}">
                        <i class="fa-solid {{ $icon }}"></i>
                    </span>
                    <span class="text-xs font-bold">{{ $label }}</span>
                </a>
            @endforeach
        </nav>

        @include('owner.tabs.'.$tab)
    @endif
</div>

@if($venue)
    <!-- Detail booking -->
    <div id="bookingDetail" class="fixed inset-0 items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs" style="display:none; z-index: 99999;" onclick="if(event.target === this) this.style.display='none'">
        <div class="w-full max-w-md bg-white rounded-2xl shadow-xl overflow-hidden text-sm" role="dialog" aria-modal="true">
            <div class="bg-linear-to-br from-[#063B00] to-[#0d5c05] px-5 py-4 text-white flex items-start justify-between gap-3">
                <div>
                    <p class="text-[10px] font-extrabold tracking-widest text-[#A8E63A]" data-d="kode"></p>
                    <h4 class="text-lg font-black mt-0.5" data-d="nama"></h4>
                </div>
                <button type="button" onclick="document.getElementById('bookingDetail').style.display='none'" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-xs cursor-pointer" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="p-5 space-y-4">
                <div class="flex flex-wrap gap-1.5">
                    <span class="text-[11px] px-2.5 py-0.5 rounded-full border font-bold" data-d="badge"></span>
                    <span class="text-[11px] px-2.5 py-0.5 rounded-full border font-bold" data-d="bayarBadge"></span>
                </div>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-xs">
                    <div><dt class="text-slate-400 font-semibold">Lapangan</dt><dd class="font-bold text-slate-800" data-d="court"></dd></div>
                    <div><dt class="text-slate-400 font-semibold">Tanggal</dt><dd class="font-bold text-slate-800" data-d="tanggal"></dd></div>
                    <div><dt class="text-slate-400 font-semibold">Jam</dt><dd class="font-bold text-slate-800" data-d="jam"></dd></div>
                    <div data-d="totalBox"><dt class="text-slate-400 font-semibold">Total</dt><dd class="font-bold text-slate-800" data-d="total"></dd></div>
                    <div data-d="hpBox"><dt class="text-slate-400 font-semibold">No. HP</dt><dd class="font-bold text-slate-800" data-d="hp"></dd></div>
                    <div data-d="emailBox"><dt class="text-slate-400 font-semibold">Email</dt><dd class="font-bold text-slate-800 break-all" data-d="email"></dd></div>
                </dl>
                <p class="text-xs text-slate-500 bg-slate-50 rounded-xl px-3 py-2" data-d="catatan"></p>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <a target="_blank" rel="noopener" data-d="wa" class="text-center px-3 py-2 rounded-xl border border-[#063B00] text-[#063B00] font-bold hover:bg-[#EBF8D8]"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
                    <form method="POST" data-d="payForm">
                        @csrf
                        <input type="hidden" name="status_pembayaran">
                        <button class="w-full px-3 py-2 rounded-xl bg-[#063B00] text-white font-bold hover:bg-[#042a00] cursor-pointer" data-d="payBtn"></button>
                    </form>
                    <button type="button" data-d="rescheduleBtn" class="px-3 py-2 rounded-xl border border-slate-300 text-slate-700 font-bold hover:bg-slate-50 cursor-pointer"><i class="fa-regular fa-calendar"></i> Ubah Jadwal</button>
                    <form method="POST" data-d="cancelForm" onsubmit="return confirm('Yakin? Slot akan dibuka kembali untuk pemain lain.')">
                        @csrf
                        <button class="w-full px-3 py-2 rounded-xl border border-rose-300 text-rose-600 font-bold hover:bg-rose-50 cursor-pointer" data-d="cancelBtn"></button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Ubah jadwal (pakai pemilih slot yang sama dengan sisi pemain) -->
    <div id="rescheduleModal" class="fixed inset-0 items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs overflow-y-auto" style="display:none; z-index: 99999;" onclick="if(event.target === this) this.style.display='none'">
        <div class="w-full max-w-2xl relative">
            <button type="button" onclick="document.getElementById('rescheduleModal').style.display='none'" class="absolute top-4 right-4 z-10 w-7 h-7 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center text-xs cursor-pointer" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
            <div class="bg-white rounded-xl">
                @include('bookings.partials.booking-widget', [
                    'mode' => 'reschedule',
                    'widgetId' => 'rescheduleWidget',
                    'action' => '#',
                    'courts' => $courts->map(fn ($c) => ['id' => $c->court_id, 'name' => $c->nama_court, 'harga_per_jam' => (int) $c->harga_per_jam])->values(),
                ])
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        const BAYAR_BADGE = {
            lunas: 'bg-emerald-50 text-emerald-700 border-emerald-200',
            menunggu_konfirmasi: 'bg-amber-50 text-amber-700 border-amber-200',
            belum_bayar: 'bg-slate-100 text-slate-600 border-slate-200',
        };

        function openBookingDetail(b) {
            const m = document.getElementById('bookingDetail');
            const $ = k => m.querySelector(`[data-d="${k}"]`);
            const show = (k, on) => $(k).style.display = on ? '' : 'none';
            const blokir = b.tipe === 'blokir';
            const aktif = b.status === 'aktif';
            $('nama').textContent = b.nama;
            $('kode').textContent = b.kode;
            $('badge').textContent = !aktif ? 'Dibatalkan' : blokir ? 'Diblokir' : (b.tipe === 'manual' ? 'Booking Manual' : 'Booking Online');
            $('badge').className = 'text-[11px] px-2.5 py-0.5 rounded-full border font-bold ' + (!aktif || blokir ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-[#EBF8D8] text-[#063B00] border-[#063B00]/20');
            $('bayarBadge').textContent = b.bayar_label;
            $('bayarBadge').className = 'text-[11px] px-2.5 py-0.5 rounded-full border font-bold ' + (BAYAR_BADGE[b.bayar] || BAYAR_BADGE.belum_bayar);
            show('bayarBadge', !blokir);
            $('court').textContent = b.court;
            $('tanggal').textContent = b.tanggal_label;
            $('jam').textContent = b.jam;
            $('total').textContent = b.total;
            $('hp').textContent = b.hp || '-';
            $('email').textContent = b.email || '-';
            $('catatan').textContent = blokir ? 'Slot ditutup oleh pemilik venue.' + (b.catatan ? ' ' + b.catatan : '') : (b.catatan || '');
            show('catatan', blokir || b.catatan);
            ['totalBox', 'hpBox', 'emailBox'].forEach(k => show(k, !blokir));
            const wa = (b.hp || '').replace(/\D/g, '').replace(/^0/, '62');
            show('wa', !blokir && wa);
            $('wa').href = `https://wa.me/${wa}`;
            show('payForm', !blokir && aktif);
            $('payForm').action = `/owner/bookings/${b.id}/pembayaran`;
            $('payForm').querySelector('input[name=status_pembayaran]').value = b.bayar === 'lunas' ? 'belum_bayar' : 'lunas';
            $('payBtn').textContent = b.bayar === 'lunas' ? 'Tandai Belum Bayar' : 'Tandai Lunas';
            show('rescheduleBtn', b.bisa_ubah);
            $('rescheduleBtn').onclick = () => {
                m.style.display = 'none';
                document.getElementById('rescheduleModal').style.display = 'flex';
                document.getElementById('rescheduleWidget').picker.open(b.court_id, b.tanggal, b.hours, `/owner/bookings/${b.id}/reschedule`, b.id);
            };
            show('cancelForm', aktif);
            $('cancelForm').action = `/owner/bookings/${b.id}/cancel`;
            $('cancelBtn').textContent = blokir ? 'Buka Blokir' : 'Batalkan';
            m.style.display = 'flex';
        }
    </script>
    @endpush
@endif
@endsection
