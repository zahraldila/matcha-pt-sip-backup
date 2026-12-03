<section class="clean-card rounded-2xl overflow-hidden">
    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100">
        <div>
            <h2 class="text-base font-black text-[#050608]">Pelanggan</h2>
            <p class="text-xs text-slate-500">{{ $pelanggan->count() }} pelanggan pernah booking di {{ $venue->nama_venue }}.</p>
        </div>
        <form method="GET" action="{{ route('owner.dashboard') }}" class="relative text-xs">
            <input type="hidden" name="venue" value="{{ $venue->venue_id }}">
            <input type="hidden" name="tab" value="pelanggan">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="search" name="q" value="{{ $filter['q'] }}" placeholder="Cari nama, HP, email" class="w-full sm:w-64 rounded-xl border border-slate-200 bg-white pl-8 pr-3 py-2 focus:border-[#063B00] focus:ring-[#063B00]">
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-slate-50 text-left text-[11px] uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3 font-bold">Nama</th>
                    <th class="px-4 py-3 font-bold">Kontak</th>
                    <th class="px-4 py-3 font-bold text-right">Booking</th>
                    <th class="px-4 py-3 font-bold text-right">Total Lunas</th>
                    <th class="px-4 py-3 font-bold">Terakhir Main</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($pelanggan as $p)
                    @php $wa = preg_replace('/^0/', '62', preg_replace('/\D/', '', (string) $p['hp'])); @endphp
                    <tr class="hover:bg-[#EBF8D8]/30">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 shrink-0 rounded-full bg-[#EBF8D8] text-[#063B00] font-black flex items-center justify-center">{{ mb_strtoupper(mb_substr($p['nama'], 0, 1)) }}</span>
                                <span>
                                    <span class="block font-bold text-slate-800">{{ $p['nama'] }}</span>
                                    <span class="block text-[10px] {{ $p['online'] ? 'text-[#063B00]' : 'text-slate-400' }}">{{ $p['online'] ? 'Akun Matcha' : 'Pelanggan manual' }}</span>
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            @if($wa)
                                <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="font-semibold text-[#063B00] hover:underline"><i class="fa-brands fa-whatsapp"></i> {{ $p['hp'] }}</a>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                            @if($p['email'])
                                <span class="block text-[10px] text-slate-400">{{ $p['email'] }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <span class="font-black text-slate-800">{{ $p['jumlah'] }}</span>
                            @if($p['batal'])
                                <span class="block text-[10px] text-rose-500">{{ $p['batal'] }} batal</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-slate-800">{{ $rupiah($p['total']) }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $tgl($p['terakhir']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-12 text-center text-sm text-slate-400">Belum ada pelanggan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
