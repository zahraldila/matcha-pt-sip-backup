@extends('layouts.app')

@section('content')
@php
    $jam = now()->hour;
    $sapaan = $jam < 11 ? 'Selamat Pagi' : ($jam < 15 ? 'Selamat Siang' : ($jam < 18 ? 'Selamat Sore' : 'Selamat Malam'));
    $rupiah = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $query = fn (array $extra) => route('owner.dashboard', array_merge(['venue' => $venue?->venue_id, 'tanggal' => $tanggal, 'cabor' => $cabor], $extra));
@endphp
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    @include('bookings.partials.flash')

    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl sm:text-4xl font-black text-[#050608] tracking-tight">{{ $sapaan }}, {{ Auth::user()->nama }}!</h1>
            <p class="text-sm sm:text-base font-semibold text-slate-800 mt-1">Berikut ringkasan aktivitas venue kamu hari ini.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($venues->count() > 1)
                <select onchange="location.href=this.value" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-800">
                    @foreach($venues as $v)
                        <option value="{{ route('owner.dashboard', ['venue' => $v->venue_id, 'tanggal' => $tanggal]) }}" @selected($venue?->venue_id == $v->venue_id)>{{ $v->nama_venue }}</option>
                    @endforeach
                </select>
            @endif
            @if($venue)
                <a href="{{ route('venues.show', $venue->venue_id) }}" class="px-3.5 py-2 rounded-xl border border-[#063B00]/25 bg-[#EBF8D8] text-[#063B00] font-bold text-xs hover:bg-[#A8E63A]/30">
                    <i class="fa-solid fa-gear text-[10px]"></i> Kelola Venue, Court &amp; Harga
                </a>
            @endif
            <a href="{{ route('venues.create') }}" class="px-3.5 py-2 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white font-bold text-xs">
                <i class="fa-solid fa-plus text-[10px]"></i> Tambah Venue
            </a>
        </div>
    </div>

    @if(! $venue)
        <div class="text-center py-12 text-slate-500 text-sm bg-slate-50 rounded-xl border border-dashed border-slate-200">
            Kamu belum memiliki venue. <a href="{{ route('venues.create') }}" class="text-[#063B00] font-bold">Tambah venue pertama</a>.
        </div>
    @else
        <!-- Ringkasan -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach([
                ['Booking pada tanggal ini', $ringkasan['booking_hari_ini'], 'fa-calendar-day'],
                ['Menunggu konfirmasi bayar', $ringkasan['menunggu_konfirmasi'], 'fa-hourglass-half'],
                ['Booking bulan ini', $ringkasan['booking_bulan_ini'], 'fa-ticket'],
                ['Pendapatan lunas bulan ini', $rupiah($ringkasan['pendapatan_bulan_ini']), 'fa-sack-dollar'],
            ] as [$label, $value, $icon])
                <div class="clean-card rounded-xl p-4">
                    <p class="text-[11px] text-slate-500 font-semibold"><i class="fa-solid {{ $icon }} text-[#063B00] mr-1"></i>{{ $label }}</p>
                    <p class="text-xl font-black text-[#050608] mt-1">{{ $value }}</p>
                </div>
            @endforeach
        </div>

        <!-- Pilih tanggal & cabor -->
        <div class="clean-card rounded-2xl p-3 sm:p-4 shadow-sm flex flex-col lg:flex-row lg:items-center gap-3">
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                @foreach($days as $d)
                    @php $active = $d->toDateString() === $tanggal; @endphp
                    <a href="{{ $query(['tanggal' => $d->toDateString()]) }}"
                       class="shrink-0 w-[68px] text-center rounded-xl border py-2.5 transition-all {{ $active ? 'bg-[#063B00] border-[#063B00] text-white' : 'border-slate-200 text-slate-500 hover:border-[#063B00]/40' }}">
                        <span class="block text-[11px] {{ $active ? 'font-semibold' : '' }}">{{ $d->locale('id')->translatedFormat('D') }}</span>
                        <span class="block text-sm {{ $active ? 'font-black' : '' }}">{{ $d->locale('id')->translatedFormat('j M') }}</span>
                    </a>
                @endforeach
                <span class="hidden lg:block w-px self-stretch bg-slate-200 mx-1"></span>
                <label class="shrink-0 relative w-11 h-11 rounded-xl border border-slate-200 flex items-center justify-center text-slate-500 hover:border-[#063B00]/40 cursor-pointer" title="Pilih tanggal lain">
                    <i class="fa-regular fa-calendar-days text-lg"></i>
                    <input type="date" value="{{ $tanggal }}" class="absolute inset-0 opacity-0 cursor-pointer"
                           onchange="location.href='{{ $query(['tanggal' => '__D__']) }}'.replace('__D__', this.value)">
                </label>
            </div>
            <div class="lg:ml-auto flex items-center gap-2">
                @if(! $selectedDate->between(today(), today()->addDays(6)))
                    <span class="text-xs font-bold text-[#063B00]">{{ $selectedDate->locale('id')->translatedFormat('l, j M Y') }}</span>
                @endif
                <select onchange="location.href=this.value" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800">
                    @foreach(['all' => 'Semua Cabor', 'Padel' => 'Padel', 'Tennis' => 'Tenis'] as $val => $lbl)
                        <option value="{{ $query(['cabor' => $val]) }}" @selected(strcasecmp($cabor, $val) === 0)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Kartu court -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @forelse($courts as $item)
                @php $c = $item['court']; @endphp
                <div class="clean-card rounded-2xl p-5 shadow-sm flex flex-col">
                    <img src="{{ $c->image_url ?: $venue->main_photo }}" alt="{{ $c->nama_court }}" class="w-full aspect-[16/9] object-cover rounded-2xl shadow-md">
                    <div class="mt-4 space-y-1.5 text-sm text-slate-600 flex-1">
                        <h3 class="text-lg font-semibold text-[#050608]">{{ $c->nama_court }}</h3>
                        <p class="text-slate-500">{{ $c->tipe_court ?: 'Tipe court belum diatur' }} @if($venue->jenis_permukaan) • {{ $venue->jenis_permukaan }} @endif</p>
                        <p><i class="fa-solid fa-table-tennis-paddle-ball w-5 text-slate-400"></i> {{ $c->sport?->nama_sport ?? '-' }}</p>
                        <p><i class="fa-solid fa-tag w-5 text-slate-400"></i> {{ $rupiah($c->harga_per_jam ?? 0) }}/jam</p>
                        <p><i class="fa-solid fa-circle-info w-5 text-slate-400"></i> {{ $c->status_ketersediaan ?? 'Available' }}
                            @if($pendapatanPerCourt->has($c->court_id))
                                <span class="text-slate-400">•</span> Pendapatan bulan ini <strong class="text-[#063B00]">{{ $rupiah($pendapatanPerCourt[$c->court_id]->total) }}</strong>
                            @endif
                        </p>
                    </div>
                    <div class="flex justify-end mt-4">
                        <button type="button" data-toggle-schedule="{{ $c->court_id }}" onclick="toggleSchedule({{ $c->court_id }})"
                                class="inline-flex items-center gap-3 px-6 py-2.5 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white text-sm font-semibold cursor-pointer">
                            <span>Lihat Jadwal</span> <i class="fa-solid fa-chevron-down text-xs"></i>
                        </button>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 text-center py-10 text-slate-400 text-xs bg-slate-50 rounded-xl border border-dashed border-slate-200">
                    Belum ada court untuk filter ini.
                    <a href="{{ route('venues.courts.create', $venue->venue_id) }}" class="text-[#063B00] font-bold">Tambah court</a>.
                </div>
            @endforelse
        </div>

        <!-- Panel jadwal per court -->
        @foreach($courts as $item)
            @php $c = $item['court']; @endphp
            <div id="schedule-{{ $c->court_id }}" data-schedule-panel class="clean-card rounded-2xl p-5 sm:p-6 shadow-md space-y-4" style="display:none">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <h3 class="text-lg font-medium text-[#050608]">Jadwal {{ $c->nama_court }} • {{ $selectedDate->locale('id')->translatedFormat('l, j M') }}</h3>
                    <div class="flex items-center gap-4 text-sm text-slate-600">
                        <span class="inline-flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-[#B9E86F] border border-[#063B00]"></span>Tersedia</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-slate-500"></span>Terisi</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-rose-200 border border-rose-400"></span>Diblokir</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-5">
                    @foreach($item['jadwal'] as $s)
                        @php $b = $s['booking']; @endphp
                        @if($b)
                            @php
                                $detail = [
                                "id" => $b->booking_id,
                                "kode" => $b->kode_booking,
                                "nama" => $b->nama_pemesan ?: ($b->user->nama ?? "Pelanggan"),
                                "tipe" => $b->tipe,
                                "court" => $c->nama_court,
                                "jam" => $b->hoursLabel(),
                                "hp" => $b->no_hp ?: ($b->user->no_hp ?? null),
                                "bayar" => $b->status_pembayaran,
                                "bayar_label" => $b->pembayaranLabel(),
                                "total" => $rupiah($b->total_harga),
                                "catatan" => $b->catatan,
                            ];
                            @endphp
                            <button type="button" onclick='openBookingDetail(@json($detail))'
                                    class="rounded-xl px-2 py-3 text-center cursor-pointer transition-all hover:ring-4 hover:ring-[#A8E63A] {{ $s['status'] === 'blokir' ? 'bg-rose-100 border border-rose-300 text-rose-700' : 'bg-slate-300 text-slate-600' }}">
                                <span class="block text-base sm:text-lg font-medium">{{ $s['label'] }}</span>
                                <span class="block text-xs truncate">{{ $s['status'] === 'blokir' ? 'Diblokir' : ($b->nama_pemesan ?: 'Pelanggan') }}</span>
                            </button>
                        @elseif($s['status'] === 'lewat')
                            <div class="rounded-xl px-2 py-3 text-center bg-slate-100 text-slate-400">
                                <span class="block text-base sm:text-lg font-medium">{{ $s['label'] }}</span>
                                <span class="block text-xs">Lewat</span>
                            </div>
                        @else
                            <button type="button" data-free-slot="{{ $c->court_id }}" data-jam="{{ $s['jam'] }}" onclick="toggleFreeSlot(this)"
                                    class="rounded-xl px-2 py-3 text-center border border-[#063B00] bg-[#B9E86F] text-[#050608] cursor-pointer transition-all">
                                <span class="block text-base sm:text-lg font-semibold">{{ $s['label'] }}</span>
                                <span class="block text-xs font-medium" data-label>Tersedia</span>
                            </button>
                        @endif
                    @endforeach
                </div>

                <!-- Form booking manual / blokir untuk slot kosong yang dipilih -->
                <form method="POST" action="{{ route('owner.bookings.store') }}" id="manual-{{ $c->court_id }}" style="display:none"
                      class="rounded-xl border border-[#063B00]/20 bg-[#EBF8D8]/50 p-4 space-y-3 text-xs">
                    @csrf
                    <input type="hidden" name="court_id" value="{{ $c->court_id }}">
                    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                    <div data-hidden-jam></div>
                    <p class="font-bold text-slate-800" data-selected-info></p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <input type="text" name="nama_pemesan" maxlength="100" placeholder="Nama pelanggan" class="rounded-xl border border-slate-200 bg-white px-3 py-2">
                        <input type="text" name="no_hp" maxlength="30" placeholder="No. WhatsApp (opsional)" class="rounded-xl border border-slate-200 bg-white px-3 py-2">
                        <select name="status_pembayaran" class="rounded-xl border border-slate-200 bg-white px-3 py-2">
                            <option value="belum_bayar">Belum Bayar</option>
                            <option value="lunas">Lunas</option>
                        </select>
                    </div>
                    <div class="flex flex-wrap gap-2 justify-end">
                        <button type="submit" name="tipe" value="blokir" class="px-4 py-2 rounded-xl border border-rose-500 text-rose-600 font-bold hover:bg-rose-50 cursor-pointer">Blokir Jadwal</button>
                        <button type="submit" name="tipe" value="manual" class="px-4 py-2 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white font-bold cursor-pointer">Tambah Booking Manual</button>
                    </div>
                </form>
            </div>
        @endforeach

        <!-- Perubahan terbaru -->
        <div class="clean-card rounded-xl p-5 space-y-3">
            <h3 class="text-sm font-bold text-slate-900">Aktivitas Booking Terbaru</h3>
            @forelse($perubahanTerbaru as $b)
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs border-b border-slate-100 last:border-0 pb-2">
                    <span class="text-slate-700">
                        <strong>{{ $b->nama_pemesan ?: 'Pelanggan' }}</strong> • {{ $b->court?->nama_court }} •
                        {{ \Illuminate\Support\Carbon::parse($b->tanggal)->locale('id')->translatedFormat('j M') }} {{ $b->hoursLabel() }}
                    </span>
                    <span class="text-slate-500">
                        {{ $b->status === 'dibatalkan' ? 'Dibatalkan' : $b->pembayaranLabel() }} • {{ $b->updated_at?->locale('id')->diffForHumans() }}
                    </span>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada aktivitas booking.</p>
            @endforelse
        </div>
    @endif
</div>

<!-- Detail booking (popover) -->
<div id="bookingDetail" class="fixed inset-0 items-center justify-center p-4 bg-slate-900/40" style="display:none; z-index: 99999;" onclick="if(event.target === this) this.style.display='none'">
    <div class="w-full max-w-sm bg-white rounded-2xl shadow-xl p-5 space-y-3 text-sm">
        <div class="flex items-start justify-between gap-2">
            <div>
                <h4 class="text-lg font-semibold text-[#050608]" data-d="nama"></h4>
                <p class="text-[10px] font-extrabold tracking-widest text-slate-400" data-d="kode"></p>
            </div>
            <span class="text-[11px] px-2.5 py-0.5 rounded-full bg-[#EBF8D8] text-[#063B00] font-bold" data-d="badge"></span>
        </div>
        <p class="text-slate-600"><span data-d="court"></span> • <span data-d="jam"></span></p>
        <p class="text-slate-600" data-d="info"></p>
        <p class="text-slate-500 text-xs" data-d="catatan"></p>
        <div class="flex flex-wrap gap-2 pt-1">
            <a target="_blank" rel="noopener" data-d="wa" class="flex-1 text-center px-3 py-1.5 rounded-lg border border-[#063B00] text-[#063B00] font-semibold hover:bg-[#EBF8D8]">WhatsApp</a>
            <form method="POST" data-d="payForm" class="flex-1">
                @csrf
                <input type="hidden" name="status_pembayaran">
                <button class="w-full px-3 py-1.5 rounded-lg bg-[#063B00] text-white font-semibold hover:bg-[#042a00] cursor-pointer" data-d="payBtn"></button>
            </form>
            <form method="POST" data-d="cancelForm" class="flex-1" onsubmit="return confirm('Yakin membatalkan? Slot akan dibuka kembali untuk pemain lain.')">
                @csrf
                <button class="w-full px-3 py-1.5 rounded-lg border border-rose-500 text-rose-600 font-semibold hover:bg-rose-50 cursor-pointer" data-d="cancelBtn"></button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function toggleSchedule(courtId) {
        document.querySelectorAll('[data-schedule-panel]').forEach(p => {
            const show = p.id === `schedule-${courtId}` && p.style.display === 'none';
            p.style.display = show ? '' : 'none';
            const btn = document.querySelector(`[data-toggle-schedule="${p.id.replace('schedule-', '')}"]`);
            btn.querySelector('span').textContent = show ? 'Sembunyikan Jadwal' : 'Lihat Jadwal';
            btn.querySelector('i').className = `fa-solid ${show ? 'fa-chevron-up' : 'fa-chevron-down'} text-xs`;
            if (show) p.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    }

    function toggleFreeSlot(btn) {
        btn.classList.toggle('ring-4');
        btn.classList.toggle('ring-[#063B00]/40');
        btn.dataset.selected = btn.dataset.selected ? '' : '1';
        btn.querySelector('[data-label]').textContent = btn.dataset.selected ? 'Dipilih' : 'Tersedia';
        const courtId = btn.dataset.freeSlot;
        const picked = [...document.querySelectorAll(`[data-free-slot="${courtId}"][data-selected="1"]`)].map(b => +b.dataset.jam);
        const form = document.getElementById(`manual-${courtId}`);
        form.style.display = picked.length ? '' : 'none';
        form.querySelector('[data-hidden-jam]').innerHTML = picked.map(h => `<input type="hidden" name="jam[]" value="${h}">`).join('');
        form.querySelector('[data-selected-info]').textContent = `${picked.length} slot dipilih: ` + picked.map(h => String(h).padStart(2, '0') + ':00').join(', ');
    }

    function openBookingDetail(b) {
        const m = document.getElementById('bookingDetail');
        const $ = k => m.querySelector(`[data-d="${k}"]`);
        const blokir = b.tipe === 'blokir';
        $('nama').textContent = blokir ? 'Jadwal Diblokir' : b.nama;
        $('kode').textContent = b.kode;
        $('badge').textContent = blokir ? 'Diblokir' : (b.tipe === 'manual' ? 'Booking Manual' : 'Dibooking');
        $('court').textContent = b.court;
        $('jam').textContent = b.jam;
        $('info').textContent = blokir ? 'Slot ditutup oleh pemilik venue.' : `${b.hp || 'No. HP tidak ada'} • ${b.bayar_label} • ${b.total}`;
        $('catatan').textContent = b.catatan || '';
        const wa = (b.hp || '').replace(/\D/g, '').replace(/^0/, '62');
        $('wa').style.display = !blokir && wa ? '' : 'none';
        $('wa').href = `https://wa.me/${wa}`;
        $('payForm').style.display = blokir ? 'none' : '';
        $('payForm').action = `/owner/bookings/${b.id}/pembayaran`;
        $('payForm').querySelector('input[name=status_pembayaran]').value = b.bayar === 'lunas' ? 'belum_bayar' : 'lunas';
        $('payBtn').textContent = b.bayar === 'lunas' ? 'Tandai Belum Bayar' : 'Tandai Lunas';
        $('cancelForm').action = `/owner/bookings/${b.id}/cancel`;
        $('cancelBtn').textContent = blokir ? 'Buka Blokir' : 'Batalkan Booking';
        m.style.display = 'flex';
    }

    // Buka otomatis panel jadwal court pertama agar langsung terlihat.
    document.addEventListener('DOMContentLoaded', () => {
        const first = document.querySelector('[data-toggle-schedule]');
        if (first) toggleSchedule(first.dataset.toggleSchedule);
    });
</script>
@endpush
@endsection
