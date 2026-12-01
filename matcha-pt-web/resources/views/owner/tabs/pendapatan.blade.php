@php
    $maxHarian = max(1, $harian->max('total'));
    $maxCourt = max(1, $perCourt->max('total'));
@endphp
<section class="clean-card rounded-2xl p-3 sm:p-4 flex items-center justify-between gap-3">
    <a href="{{ $url(['bulan' => $bulan->copy()->subMonth()->format('Y-m')]) }}" class="w-9 h-9 rounded-xl border border-slate-200 flex items-center justify-center text-slate-500 hover:border-[#063B00]/40" aria-label="Bulan sebelumnya"><i class="fa-solid fa-chevron-left text-xs"></i></a>
    <label class="relative text-center cursor-pointer">
        <span class="text-base font-black text-[#050608]">{{ $bulan->locale('id')->translatedFormat('F Y') }}</span>
        <input type="month" value="{{ $bulan->format('Y-m') }}" class="absolute inset-0 opacity-0 cursor-pointer" aria-label="Pilih bulan"
               onchange="location.href='{{ $url(['bulan' => '__B__']) }}'.replace('__B__', this.value)">
    </label>
    <a href="{{ $url(['bulan' => $bulan->copy()->addMonth()->format('Y-m')]) }}" class="w-9 h-9 rounded-xl border border-slate-200 flex items-center justify-center text-slate-500 hover:border-[#063B00]/40" aria-label="Bulan berikutnya"><i class="fa-solid fa-chevron-right text-xs"></i></a>
</section>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
    <div class="rounded-2xl p-5 bg-linear-to-br from-[#063B00] to-[#0d5c05] text-white">
        <p class="text-xs font-semibold text-white/70">Pendapatan lunas</p>
        <p class="text-2xl font-black mt-1">{{ $rupiah($pendapatan['lunas']) }}</p>
    </div>
    <div class="clean-card rounded-2xl p-5">
        <p class="text-xs font-semibold text-slate-500">Belum lunas</p>
        <p class="text-2xl font-black text-[#050608] mt-1">{{ $rupiah($pendapatan['belum_lunas']) }}</p>
    </div>
    <div class="clean-card rounded-2xl p-5">
        <p class="text-xs font-semibold text-slate-500">Booking aktif</p>
        <p class="text-2xl font-black text-[#050608] mt-1">{{ $pendapatan['jumlah'] }}</p>
    </div>
</div>

<section class="clean-card rounded-2xl p-5">
    <h2 class="text-base font-black text-[#050608]">Pendapatan Lunas per Hari</h2>
    <p class="text-[11px] text-slate-400 mb-4">Arahkan kursor ke batang untuk melihat nilainya.</p>
    <div class="flex items-end gap-[2px] h-44 border-b border-slate-200" role="img" aria-label="Grafik pendapatan lunas per hari">
        @foreach($harian as $d)
            <div class="group relative flex-1 h-full flex items-end">
                <div class="w-full rounded-t-[4px] {{ $d['total'] ? 'bg-[#063B00] group-hover:bg-[#0d5c05]' : 'bg-slate-100' }}" style="height: {{ $d['total'] ? max(3, $d['total'] / $maxHarian * 100) : 2 }}%"></div>
                <div class="pointer-events-none absolute bottom-full left-1/2 -translate-x-1/2 mb-1 hidden group-hover:block whitespace-nowrap rounded-lg bg-[#050608] px-2 py-1 text-[10px] font-bold text-white z-10">
                    {{ $d['tanggal']->locale('id')->translatedFormat('j M') }}: {{ $rupiah($d['total']) }}
                </div>
            </div>
        @endforeach
    </div>
    <div class="flex gap-[2px] mt-1 text-[10px] text-slate-400">
        @foreach($harian as $d)
            <span class="flex-1 text-center">{{ $d['tanggal']->day === 1 || $d['tanggal']->day % 5 === 0 ? $d['tanggal']->day : '' }}</span>
        @endforeach
    </div>
</section>

<section class="clean-card rounded-2xl p-5">
    <h2 class="text-base font-black text-[#050608] mb-4">Per Lapangan</h2>
    <div class="space-y-3">
        @forelse($perCourt as $row)
            <div class="grid grid-cols-[minmax(0,140px)_1fr_auto] items-center gap-3 text-xs">
                <span class="font-bold text-slate-700 truncate">{{ $row['court']->nama_court }}</span>
                <div class="h-3 rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full bg-[#063B00]" style="width: {{ $row['total'] / $maxCourt * 100 }}%"></div>
                </div>
                <span class="text-right font-black text-slate-800 w-32">{{ $rupiah($row['total']) }} <span class="block text-[10px] font-semibold text-slate-400">{{ $row['jumlah'] }} booking</span></span>
            </div>
        @empty
            <p class="text-sm text-slate-400">Belum ada lapangan.</p>
        @endforelse
    </div>
</section>
