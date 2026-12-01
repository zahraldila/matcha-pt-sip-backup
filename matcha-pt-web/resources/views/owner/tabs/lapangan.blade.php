<section class="clean-card rounded-2xl overflow-hidden">
    <div class="flex flex-col md:flex-row">
        <img src="{{ $venue->main_photo }}" alt="{{ $venue->nama_venue }}" class="w-full md:w-64 aspect-[16/10] md:aspect-auto object-cover">
        <div class="flex-1 p-5 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-black text-[#050608]">{{ $venue->nama_venue }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5"><i class="fa-solid fa-location-dot text-[#063B00]"></i> {{ $venue->alamat }}{{ $venue->kota ? ', '.$venue->kota : '' }}</p>
                </div>
                <div class="flex gap-2 text-xs">
                    <a href="{{ route('venues.show', $venue->venue_id) }}" class="px-3 py-2 rounded-xl border border-slate-200 text-slate-700 font-bold hover:bg-slate-50">Lihat Halaman</a>
                    <a href="{{ route('venues.edit', $venue->venue_id) }}" class="px-3 py-2 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white font-bold"><i class="fa-solid fa-pen text-[10px] text-[#A8E63A]"></i> Edit Venue</a>
                </div>
            </div>
            <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div class="rounded-xl bg-[#EBF8D8]/60 px-3 py-2"><dt class="text-slate-500 font-semibold">Jam operasional</dt><dd class="font-black text-[#063B00]">{{ $venue->jam_operasional ?: '06:00 - 23:00' }}</dd></div>
                <div class="rounded-xl bg-[#EBF8D8]/60 px-3 py-2"><dt class="text-slate-500 font-semibold">Hari buka</dt><dd class="font-black text-[#063B00]">{{ $venue->hari_buka ?: 'Setiap hari' }}</dd></div>
                <div class="rounded-xl bg-[#EBF8D8]/60 px-3 py-2"><dt class="text-slate-500 font-semibold">Jumlah lapangan</dt><dd class="font-black text-[#063B00]">{{ $courts->count() }}</dd></div>
                <div class="rounded-xl bg-[#EBF8D8]/60 px-3 py-2"><dt class="text-slate-500 font-semibold">WhatsApp</dt><dd class="font-black text-[#063B00]">{{ $venue->no_whatsapp ?: '-' }}</dd></div>
            </dl>
            @php
                $jamOps = $bookingService->operatingHours($venue);
                $jamBuka = old('jam_buka', $jamOps[0] ?? 6);
                $jamTutup = old('jam_tutup', $jamOps ? end($jamOps) + 1 : 23);
                $hariSekarang = $venue->hari_buka ?: 'Setiap Hari (Senin - Minggu)';
                $hariOptions = array_unique([$hariSekarang, 'Setiap Hari (Senin - Minggu)', 'Senin - Jumat (Weekday Only)', 'Sabtu - Minggu (Weekend Only)', 'Selasa - Minggu (Senin Libur)']);
            @endphp
            <form method="POST" action="{{ route('owner.venues.hours', $venue->venue_id) }}" class="flex flex-wrap items-end gap-2 text-xs">
                @csrf
                <label class="space-y-1"><span class="block font-semibold text-slate-500">Buka</span>
                    <select name="jam_buka" class="rounded-xl border border-slate-200 px-3 py-2 font-bold text-[#063B00]">
                        @for($h = 0; $h <= 23; $h++)<option value="{{ $h }}" @selected((int) $jamBuka === $h)>{{ sprintf('%02d:00', $h) }}</option>@endfor
                    </select>
                </label>
                <label class="space-y-1"><span class="block font-semibold text-slate-500">Tutup</span>
                    <select name="jam_tutup" class="rounded-xl border border-slate-200 px-3 py-2 font-bold text-[#063B00]">
                        @for($h = 1; $h <= 24; $h++)<option value="{{ $h }}" @selected((int) $jamTutup === $h)>{{ $h === 24 ? '24:00' : sprintf('%02d:00', $h) }}</option>@endfor
                    </select>
                </label>
                <label class="space-y-1 flex-1 min-w-40"><span class="block font-semibold text-slate-500">Hari buka</span>
                    <select name="hari_buka" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-bold text-[#063B00]">
                        @foreach($hariOptions as $opt)<option value="{{ $opt }}" @selected($opt === $hariSekarang)>{{ $opt }}</option>@endforeach
                    </select>
                </label>
                <button class="px-4 py-2 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white font-bold">Simpan Jam</button>
            </form>
            @error('jam_tutup')<p class="text-[11px] text-rose-600 font-semibold">{{ $message }}</p>@enderror
            <p class="text-[11px] text-slate-400">Jam operasional langsung menentukan slot yang bisa dipesan pemain.</p>
        </div>
    </div>
</section>

<section class="clean-card rounded-2xl p-5">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-base font-black text-[#050608]">Lapangan & Harga</h2>
        <a href="{{ route('venues.courts.create', $venue->venue_id) }}" class="px-3 py-2 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white text-xs font-bold"><i class="fa-solid fa-plus text-[10px] text-[#A8E63A]"></i> Tambah Lapangan</a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($courts as $c)
            @php
                $statusCls = match ($c->status_ketersediaan ?? 'Available') {
                    'Available' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'Maintenance' => 'bg-amber-50 text-amber-700 border-amber-200',
                    default => 'bg-slate-100 text-slate-600 border-slate-200',
                };
            @endphp
            <div class="rounded-2xl border border-slate-200 overflow-hidden flex flex-col">
                <img src="{{ $c->image_url ?: $venue->main_photo }}" alt="{{ $c->nama_court }}" class="w-full aspect-[16/9] object-cover">
                <div class="p-4 flex-1 flex flex-col gap-2">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="font-black text-[#050608]">{{ $c->nama_court }}</h3>
                        <span class="shrink-0 text-[10px] px-2 py-0.5 rounded-full border font-bold {{ $statusCls }}">{{ $c->status_ketersediaan ?? 'Available' }}</span>
                    </div>
                    <p class="text-xs text-slate-500">{{ $c->sport?->nama_sport ?? '-' }} • {{ $c->tipe_court ?: 'Tipe belum diatur' }}</p>
                    <p class="text-lg font-black text-[#063B00] mt-auto">{{ $rupiah($c->harga_per_jam) }}<span class="text-xs font-semibold text-slate-400">/jam</span></p>
                    <form method="POST" action="{{ route('owner.courts.price', $c->court_id) }}" class="flex gap-2">
                        @csrf
                        <label class="sr-only" for="harga-{{ $c->court_id }}">Harga per jam {{ $c->nama_court }}</label>
                        <input id="harga-{{ $c->court_id }}" type="number" name="harga_per_jam" min="0" step="1000" required value="{{ (int) $c->harga_per_jam }}" class="flex-1 min-w-0 rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-[#063B00]">
                        <button class="px-3 py-2 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white text-xs font-bold">Simpan</button>
                    </form>
                    <a href="{{ route('venues.show', $venue->venue_id) }}#court-{{ $c->court_id }}" class="text-center text-[11px] text-slate-500 font-semibold hover:text-[#063B00]">Ubah detail lainnya</a>
                </div>
            </div>
        @empty
            <div class="sm:col-span-2 lg:col-span-3 text-center py-10 text-sm text-slate-400 rounded-xl border border-dashed border-slate-200">Belum ada lapangan.</div>
        @endforelse
    </div>
</section>
