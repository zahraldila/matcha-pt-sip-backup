<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
    @foreach([
        ['Booking hari ini', $stat['booking_hari_ini'], 'fa-calendar-day', 'Jadwal main hari ini'],
        ['Okupansi hari ini', $stat['okupansi'].'%', 'fa-gauge-high', 'Slot terisi dari jam operasional'],
        ['Menunggu konfirmasi', $stat['menunggu_konfirmasi'], 'fa-hourglass-half', 'Pembayaran perlu dicek'],
        ['Pendapatan bulan ini', $rupiah($stat['pendapatan_bulan_ini']), 'fa-sack-dollar', $stat['booking_bulan_ini'].' booking bulan ini'],
    ] as [$label, $value, $icon, $hint])
        <div class="clean-card rounded-2xl p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">{{ $label }}</p>
                <span class="w-8 h-8 rounded-xl bg-[#EBF8D8] text-[#063B00] flex items-center justify-center text-xs"><i class="fa-solid {{ $icon }}"></i></span>
            </div>
            <p class="text-xl sm:text-2xl font-black text-[#050608] mt-2">{{ $value }}</p>
            @if($label === 'Okupansi hari ini')
                <div class="mt-2 h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-[#063B00]" style="width: {{ min(100, $stat['okupansi']) }}%"></div></div>
            @else
                <p class="text-[11px] text-slate-400 mt-1">{{ $hint }}</p>
            @endif
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
    <!-- Jadwal hari ini -->
    <section class="clean-card rounded-2xl p-5 lg:col-span-2">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-black text-[#050608]">Jadwal Hari Ini</h2>
            <a href="{{ $url(['tab' => 'kalender']) }}" class="text-xs font-bold text-[#063B00] hover:underline">Buka kalender <i class="fa-solid fa-arrow-right text-[10px]"></i></a>
        </div>
        <div class="space-y-2">
            @forelse($jadwalHariIni as $b)
                <button type="button" onclick='openBookingDetail(@json($detailOf($b)))'
                        class="w-full flex items-center gap-3 rounded-xl border border-slate-100 hover:border-[#063B00]/30 hover:bg-[#EBF8D8]/40 px-3 py-2.5 text-left transition-colors cursor-pointer">
                    <span class="shrink-0 w-24 text-xs font-black text-[#063B00]">{{ $b->hoursLabel() }}</span>
                    <span class="flex-1 min-w-0">
                        <span class="block text-sm font-bold text-slate-800 truncate">{{ $b->nama_pemesan ?: ($b->user->nama ?? 'Pelanggan') }}</span>
                        <span class="block text-[11px] text-slate-500">{{ $b->court?->nama_court }} • {{ $b->tipe === 'manual' ? 'Manual' : 'Online' }}</span>
                    </span>
                    <span class="shrink-0 text-[10px] px-2 py-0.5 rounded-full border font-bold {{ $bayarBadge($b->status_pembayaran) }}">{{ $b->pembayaranLabel() }}</span>
                </button>
            @empty
                <div class="text-center py-10 text-sm text-slate-400">
                    <i class="fa-regular fa-calendar text-2xl text-slate-300"></i>
                    <p class="mt-2">Belum ada booking untuk hari ini.</p>
                </div>
            @endforelse
        </div>
    </section>

    <!-- Perlu konfirmasi -->
    <section class="clean-card rounded-2xl p-5">
        <h2 class="text-base font-black text-[#050608] mb-4">Perlu Konfirmasi Bayar</h2>
        <div class="space-y-2">
            @forelse($menungguKonfirmasi as $b)
                <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-3">
                    <button type="button" onclick='openBookingDetail(@json($detailOf($b)))' class="w-full text-left cursor-pointer">
                        <span class="block text-sm font-bold text-slate-800 truncate">{{ $b->nama_pemesan ?: ($b->user->nama ?? 'Pelanggan') }}</span>
                        <span class="block text-[11px] text-slate-500">{{ $tgl($b->tanggal, 'j M') }} • {{ $b->hoursLabel() }} • {{ $rupiah($b->total_harga) }}</span>
                    </button>
                    <form method="POST" action="{{ route('owner.bookings.payment', $b->booking_id) }}" class="mt-2">
                        @csrf
                        <input type="hidden" name="status_pembayaran" value="lunas">
                        <button class="w-full px-3 py-1.5 rounded-lg bg-[#063B00] hover:bg-[#042a00] text-white text-xs font-bold cursor-pointer">Tandai Lunas</button>
                    </form>
                </div>
            @empty
                <p class="text-center py-8 text-sm text-slate-400">Semua pembayaran sudah dicek.</p>
            @endforelse
        </div>
    </section>
</div>

<section class="clean-card rounded-2xl p-5">
    <div class="flex items-center justify-between mb-3">
        <h2 class="text-base font-black text-[#050608]">Aktivitas Terbaru</h2>
        <a href="{{ $url(['tab' => 'booking']) }}" class="text-xs font-bold text-[#063B00] hover:underline">Semua booking <i class="fa-solid fa-arrow-right text-[10px]"></i></a>
    </div>
    <div class="divide-y divide-slate-100">
        @forelse($aktivitas as $b)
            <button type="button" onclick='openBookingDetail(@json($detailOf($b)))' class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-1 py-2.5 text-left text-xs cursor-pointer hover:bg-slate-50 rounded-lg px-2">
                <span class="text-slate-700">
                    <i class="fa-solid {{ $b->status === 'dibatalkan' ? 'fa-circle-xmark text-rose-500' : ($b->tipe === 'blokir' ? 'fa-ban text-rose-400' : 'fa-circle-check text-[#063B00]') }} mr-1"></i>
                    <strong>{{ $b->tipe === 'blokir' ? 'Jadwal diblokir' : ($b->nama_pemesan ?: ($b->user->nama ?? 'Pelanggan')) }}</strong>
                    • {{ $b->court?->nama_court }} • {{ $tgl($b->tanggal, 'j M') }} {{ $b->hoursLabel() }}
                </span>
                <span class="text-slate-400">{{ $b->status === 'dibatalkan' ? 'Dibatalkan' : ($b->tipe === 'blokir' ? 'Diblokir' : $b->pembayaranLabel()) }} • {{ $b->updated_at?->locale('id')->diffForHumans() }}</span>
            </button>
        @empty
            <p class="text-xs text-slate-400 py-4">Belum ada aktivitas booking.</p>
        @endforelse
    </div>
</section>
