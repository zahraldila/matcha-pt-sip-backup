@php $selectedDate = \Illuminate\Support\Carbon::parse($tanggal); @endphp
<section class="clean-card rounded-2xl p-3 sm:p-4 flex flex-col lg:flex-row lg:items-center gap-3">
    <div class="flex items-center gap-2 overflow-x-auto pb-1">
        @foreach($days as $d)
            @php $active = $d->toDateString() === $tanggal; @endphp
            <a href="{{ $url(['tanggal' => $d->toDateString()]) }}"
               class="shrink-0 w-[68px] text-center rounded-xl border py-2.5 transition-all {{ $active ? 'bg-[#063B00] border-[#063B00] text-white' : 'border-slate-200 text-slate-500 hover:border-[#063B00]/40' }}">
                <span class="block text-[11px] font-semibold">{{ $d->isToday() ? 'Hari ini' : $d->locale('id')->translatedFormat('D') }}</span>
                <span class="block text-sm font-black">{{ $d->locale('id')->translatedFormat('j M') }}</span>
            </a>
        @endforeach
        <label class="shrink-0 relative w-11 h-11 rounded-xl border border-slate-200 flex items-center justify-center text-slate-500 hover:border-[#063B00]/40 cursor-pointer" title="Pilih tanggal lain">
            <i class="fa-regular fa-calendar-days text-lg"></i>
            <input type="date" value="{{ $tanggal }}" class="absolute inset-0 opacity-0 cursor-pointer" aria-label="Pilih tanggal"
                   onchange="location.href='{{ $url(['tanggal' => '__D__']) }}'.replace('__D__', this.value)">
        </label>
    </div>
    <div class="lg:ml-auto flex flex-wrap items-center gap-3 text-[11px] font-semibold text-slate-600">
        <span class="text-sm font-black text-[#050608] mr-1">{{ $selectedDate->locale('id')->translatedFormat('l, j M Y') }}</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded bg-[#EBF8D8] border border-[#063B00]/30"></span>Tersedia</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded bg-[#063B00]"></span>Terisi</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded bg-rose-100 border border-rose-300"></span>Diblokir</span>
    </div>
</section>

@if($courts->isEmpty())
    <div class="clean-card rounded-2xl text-center py-12 text-sm text-slate-500">
        Belum ada lapangan. <a href="{{ route('venues.courts.create', $venue->venue_id) }}" class="text-[#063B00] font-bold">Tambah lapangan</a>.
    </div>
@else
    <section class="clean-card rounded-2xl p-3 sm:p-4">
        <p class="text-[11px] text-slate-500 mb-3 px-1"><i class="fa-solid fa-circle-info text-[#063B00]"></i> Klik slot terisi untuk detail. Klik slot kosong (bisa beberapa jam di satu lapangan) untuk booking manual atau blokir.</p>
        <div class="overflow-x-auto">
            <table class="w-full border-separate border-spacing-1.5 text-xs">
                <thead>
                    <tr>
                        <th class="sticky left-0 z-10 bg-white w-16"></th>
                        @foreach($courts as $c)
                            <th class="min-w-[130px] rounded-xl bg-slate-50 px-2 py-2 text-left">
                                <span class="block font-black text-slate-800 truncate">{{ $c->nama_court }}</span>
                                <span class="block text-[10px] font-semibold text-slate-400">{{ $c->sport?->nama_sport ?? '-' }} • {{ $rupiah($c->harga_per_jam) }}/jam</span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($jamList as $h)
                        <tr>
                            <td class="sticky left-0 z-10 bg-white pr-1 text-right font-bold text-slate-500 align-middle">{{ sprintf('%02d:00', $h) }}</td>
                            @foreach($courts as $c)
                                @php $s = $jadwal[$c->court_id][$h] ?? null; @endphp
                                <td class="p-0 h-12">
                                    @if(! $s)
                                        <div class="h-full rounded-lg bg-slate-50"></div>
                                    @elseif($s['booking'])
                                        @php $b = $s['booking']; @endphp
                                        <button type="button" onclick='openBookingDetail(@json($detailOf($b)))'
                                                class="w-full h-full rounded-lg px-2 text-left cursor-pointer transition-all hover:ring-2 hover:ring-[#A8E63A] {{ $s['status'] === 'blokir' ? 'bg-rose-100 border border-rose-300 text-rose-700' : 'bg-[#063B00] text-white' }}">
                                            <span class="block font-bold truncate">{{ $s['status'] === 'blokir' ? 'Diblokir' : ($b->nama_pemesan ?: ($b->user->nama ?? 'Pelanggan')) }}</span>
                                            @if($s['status'] !== 'blokir')
                                                <span class="block text-[10px] {{ $b->status_pembayaran === 'lunas' ? 'text-[#A8E63A]' : 'text-amber-300' }}">{{ $b->pembayaranLabel() }}</span>
                                            @endif
                                        </button>
                                    @elseif($s['status'] === 'lewat')
                                        <div class="h-full rounded-lg bg-slate-50 text-slate-300 flex items-center px-2">Lewat</div>
                                    @else
                                        <button type="button" data-free-slot="{{ $c->court_id }}" data-court-name="{{ $c->nama_court }}" data-jam="{{ $h }}" onclick="toggleFreeSlot(this)"
                                                class="w-full h-full rounded-lg border border-dashed border-[#063B00]/30 bg-[#EBF8D8]/60 text-[#063B00] font-semibold hover:bg-[#EBF8D8] cursor-pointer transition-all">
                                            <span data-label>Tersedia</span>
                                        </button>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <!-- Form booking manual / blokir untuk slot kosong yang dipilih -->
    <form method="POST" action="{{ route('owner.bookings.store') }}" id="manualForm" style="display:none"
          class="sticky bottom-4 z-20 clean-card rounded-2xl border border-[#063B00]/20 shadow-xl p-4 space-y-3 text-xs">
        @csrf
        <input type="hidden" name="court_id">
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
        <div data-hidden-jam></div>
        <div class="flex items-center justify-between gap-2">
            <p class="font-bold text-slate-800" data-selected-info></p>
            <button type="button" onclick="clearFreeSlots()" class="text-slate-400 hover:text-slate-600 font-bold cursor-pointer">Batal pilih</button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-2">
            <input type="text" name="nama_pemesan" maxlength="100" placeholder="Nama pelanggan" class="rounded-xl border border-slate-200 bg-white px-3 py-2 focus:border-[#063B00] focus:ring-[#063B00]">
            <input type="text" name="no_hp" maxlength="30" placeholder="No. WhatsApp (opsional)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 focus:border-[#063B00] focus:ring-[#063B00]">
            <select name="status_pembayaran" class="rounded-xl border border-slate-200 bg-white px-3 py-2 focus:border-[#063B00] focus:ring-[#063B00]">
                <option value="belum_bayar">Belum Bayar</option>
                <option value="lunas">Lunas</option>
            </select>
            <input type="text" name="catatan" maxlength="500" placeholder="Catatan (opsional)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 focus:border-[#063B00] focus:ring-[#063B00]">
        </div>
        <div class="flex flex-wrap gap-2 justify-end">
            <button type="submit" name="tipe" value="blokir" class="px-4 py-2 rounded-xl border border-rose-300 text-rose-600 font-bold hover:bg-rose-50 cursor-pointer"><i class="fa-solid fa-ban"></i> Blokir Jadwal</button>
            <button type="submit" name="tipe" value="manual" class="px-4 py-2 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white font-bold cursor-pointer"><i class="fa-solid fa-plus text-[#A8E63A]"></i> Tambah Booking Manual</button>
        </div>
    </form>

    @push('scripts')
    <script>
        function setSlotState(btn, on) {
            btn.dataset.selected = on ? '1' : '';
            btn.classList.toggle('bg-[#A8E63A]!', on);
            btn.classList.toggle('border-solid!', on);
            btn.querySelector('[data-label]').textContent = on ? 'Dipilih' : 'Tersedia';
        }

        function toggleFreeSlot(btn) {
            // Satu booking hanya untuk satu lapangan: pilihan di lapangan lain direset.
            document.querySelectorAll('[data-free-slot][data-selected="1"]').forEach(b => b.dataset.freeSlot !== btn.dataset.freeSlot && setSlotState(b, false));
            setSlotState(btn, !btn.dataset.selected);
            const picked = [...document.querySelectorAll(`[data-free-slot="${btn.dataset.freeSlot}"][data-selected="1"]`)].map(b => +b.dataset.jam).sort((a, b) => a - b);
            const form = document.getElementById('manualForm');
            form.style.display = picked.length ? '' : 'none';
            form.court_id.value = btn.dataset.freeSlot;
            form.querySelector('[data-hidden-jam]').innerHTML = picked.map(h => `<input type="hidden" name="jam[]" value="${h}">`).join('');
            form.querySelector('[data-selected-info]').textContent = `${btn.dataset.courtName} • ${picked.length} jam: ` + picked.map(h => String(h).padStart(2, '0') + ':00').join(', ');
        }

        function clearFreeSlots() {
            document.querySelectorAll('[data-free-slot][data-selected="1"]').forEach(b => setSlotState(b, false));
            document.getElementById('manualForm').style.display = 'none';
        }
    </script>
    @endpush
@endif
