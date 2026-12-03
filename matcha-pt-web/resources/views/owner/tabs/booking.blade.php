<form method="GET" action="{{ route('owner.dashboard') }}" class="clean-card rounded-2xl p-4 grid grid-cols-2 lg:grid-cols-6 gap-2 text-xs">
    <input type="hidden" name="venue" value="{{ $venue->venue_id }}">
    <input type="hidden" name="tab" value="booking">
    <label class="relative col-span-2">
        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
        <input type="search" name="q" value="{{ $filter['q'] }}" placeholder="Cari kode, nama, atau no. HP" class="w-full rounded-xl border border-slate-200 bg-white pl-8 pr-3 py-2 focus:border-[#063B00] focus:ring-[#063B00]">
    </label>
    <select name="status" class="rounded-xl border border-slate-200 bg-white px-3 py-2 focus:border-[#063B00] focus:ring-[#063B00]">
        <option value="">Semua status</option>
        <option value="aktif" @selected($filter['status'] === 'aktif')>Aktif</option>
        <option value="dibatalkan" @selected($filter['status'] === 'dibatalkan')>Dibatalkan</option>
    </select>
    <select name="bayar" class="rounded-xl border border-slate-200 bg-white px-3 py-2 focus:border-[#063B00] focus:ring-[#063B00]">
        <option value="">Semua pembayaran</option>
        @foreach(\App\Models\Booking::PEMBAYARAN_LABEL as $val => $lbl)
            <option value="{{ $val }}" @selected($filter['bayar'] === $val)>{{ $lbl }}</option>
        @endforeach
    </select>
    <input type="date" name="dari" value="{{ $filter['dari'] }}" aria-label="Dari tanggal" class="rounded-xl border border-slate-200 bg-white px-3 py-2 focus:border-[#063B00] focus:ring-[#063B00]">
    <div class="flex gap-2">
        <input type="date" name="sampai" value="{{ $filter['sampai'] }}" aria-label="Sampai tanggal" class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2 focus:border-[#063B00] focus:ring-[#063B00]">
        <button class="px-3 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white font-bold cursor-pointer" aria-label="Terapkan filter"><i class="fa-solid fa-filter"></i></button>
    </div>
</form>

<section class="clean-card rounded-2xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-slate-50 text-left text-[11px] uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3 font-bold">Kode</th>
                    <th class="px-4 py-3 font-bold">Pelanggan</th>
                    <th class="px-4 py-3 font-bold">Lapangan</th>
                    <th class="px-4 py-3 font-bold">Jadwal</th>
                    <th class="px-4 py-3 font-bold text-right">Total</th>
                    <th class="px-4 py-3 font-bold">Pembayaran</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($bookings as $b)
                    <tr class="hover:bg-[#EBF8D8]/30 {{ $b->status === 'dibatalkan' ? 'opacity-60' : '' }}">
                        <td class="px-4 py-3 font-black tracking-wide text-slate-700">{{ $b->kode_booking }}</td>
                        <td class="px-4 py-3">
                            <span class="block font-bold text-slate-800">{{ $b->nama_pemesan ?: ($b->user->nama ?? 'Pelanggan') }}</span>
                            <span class="block text-[10px] text-slate-400">{{ $b->tipe === 'manual' ? 'Booking manual' : 'Booking online' }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $b->court?->nama_court }}</td>
                        <td class="px-4 py-3">
                            <span class="block font-semibold text-slate-800">{{ $tgl($b->tanggal) }}</span>
                            <span class="block text-[10px] text-slate-500">{{ $b->hoursLabel() }}</span>
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-slate-800">{{ $rupiah($b->total_harga) }}</td>
                        <td class="px-4 py-3">
                            @if($b->status === 'dibatalkan')
                                <span class="text-[10px] px-2 py-0.5 rounded-full border font-bold bg-rose-50 text-rose-700 border-rose-200">Dibatalkan</span>
                            @else
                                <span class="text-[10px] px-2 py-0.5 rounded-full border font-bold {{ $bayarBadge($b->status_pembayaran) }}">{{ $b->pembayaranLabel() }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" onclick='openBookingDetail(@json($detailOf($b)))' class="px-3 py-1.5 rounded-lg border border-[#063B00]/30 text-[#063B00] font-bold hover:bg-[#EBF8D8] cursor-pointer">Detail</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-slate-400">Tidak ada booking yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($bookings->hasPages())
        <div class="px-4 py-3 border-t border-slate-100">{{ $bookings->links() }}</div>
    @endif
</section>
