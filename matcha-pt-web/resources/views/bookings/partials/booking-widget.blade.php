{{--
    Pemilih slot booking (multi-jam). Dipakai di detail venue (booking baru) dan Booking Saya (ubah jadwal).
    Param: $courts (koleksi ['id','name','harga_per_jam']), $mode ('book'|'reschedule'), $action (opsional), $widgetId (opsional)
--}}
@php $mode = $mode ?? 'book'; @endphp
@php $widgetId = $widgetId ?? 'bookingWidget'; @endphp
<div id="{{ $widgetId }}" data-slot-picker data-mode="{{ $mode }}" class="clean-card rounded-xl p-5 sm:p-6 space-y-4">
    <div>
        <h3 class="text-sm font-bold text-slate-900">
            <i class="fa-solid fa-calendar-check text-[#063B00] mr-1"></i>
            {{ $mode === 'reschedule' ? 'Pilih Jadwal Baru' : 'Booking Lapangan' }}
        </h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Pilih satu atau beberapa jam sekaligus. Jam tidak harus berurutan.</p>
    </div>

    @if($errors->has('jam') && $mode === 'book')
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-700">{{ $errors->first('jam') }}</div>
    @endif

    <form method="POST" action="{{ $action ?? route('bookings.store') }}" data-form class="space-y-4 text-xs">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <label class="space-y-1 {{ $mode === 'reschedule' ? 'hidden' : '' }}">
                <span class="font-bold text-slate-700">Lapangan</span>
                <select name="court_id" data-court class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 font-semibold text-slate-800 focus:border-[#063B00] focus:ring-[#063B00]">
                    @foreach($courts as $c)
                        <option value="{{ $c['id'] }}" @selected(old('court_id') == $c['id'])>{{ $c['name'] }} — Rp {{ number_format($c['harga_per_jam'], 0, ',', '.') }}/jam</option>
                    @endforeach
                </select>
            </label>
            <label class="space-y-1">
                <span class="font-bold text-slate-700">Tanggal</span>
                <input type="date" name="tanggal" data-date min="{{ today()->toDateString() }}" value="{{ old('tanggal', today()->toDateString()) }}"
                       class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 font-semibold text-slate-800 focus:border-[#063B00] focus:ring-[#063B00]">
            </label>
        </div>

        <div class="flex items-center gap-4 text-[11px] text-slate-600">
            <span class="inline-flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded bg-[#B9E86F] border border-[#063B00]"></span>Tersedia</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded bg-[#063B00]"></span>Dipilih</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded bg-slate-300"></span>Terisi / Diblokir / Lewat</span>
        </div>

        <div data-grid class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-5 gap-2 min-h-[56px]">
            <p class="col-span-full text-slate-400 text-center py-4">Memuat jadwal…</p>
        </div>

        <div data-hidden></div>

        @if($mode === 'book')
            <label class="block space-y-1">
                <span class="font-bold text-slate-700">No. WhatsApp <span class="font-normal text-slate-400">(opsional)</span></span>
                <input type="text" name="no_hp" maxlength="30" value="{{ old('no_hp', Auth::user()->no_hp ?? '') }}" placeholder="08xxxxxxxxxx"
                       class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-slate-800 focus:border-[#063B00] focus:ring-[#063B00]">
            </label>
        @endif

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl bg-[#EBF8D8]/60 border border-[#063B00]/15 px-4 py-3">
            <div>
                <p class="text-[11px] text-slate-600" data-summary-hours>Belum ada slot dipilih.</p>
                <p class="text-base font-black text-[#063B00]" data-summary-total>Rp 0</p>
            </div>
            @auth
                <button type="submit" data-submit disabled
                        class="px-5 py-2.5 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white font-bold text-xs disabled:opacity-40 disabled:cursor-not-allowed transition-all cursor-pointer">
                    {{ $mode === 'reschedule' ? 'Simpan Jadwal Baru' : 'Konfirmasi Booking' }}
                </button>
            @else
                <a href="{{ route('login') }}" class="px-5 py-2.5 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white font-bold text-xs text-center">Masuk untuk Booking</a>
            @endauth
        </div>
    </form>
</div>

@once
@push('scripts')
<script>
window.MatchaSlotPicker = function (root) {
    const courtSel = root.querySelector('[data-court]');
    const dateIn = root.querySelector('[data-date]');
    const grid = root.querySelector('[data-grid]');
    const hidden = root.querySelector('[data-hidden]');
    const submit = root.querySelector('[data-submit]');
    const sumHours = root.querySelector('[data-summary-hours]');
    const sumTotal = root.querySelector('[data-summary-total]');
    const allowOwn = root.dataset.mode === 'reschedule';
    const rupiah = n => 'Rp ' + Number(n).toLocaleString('id-ID');
    let price = 0, slots = [], selected = new Set(), preselect = [], bookingId = '';

    function render() {
        if (!slots.length) {
            grid.innerHTML = '<p class="col-span-full text-slate-400 text-center py-4">Tidak ada jam operasional pada tanggal ini.</p>';
        } else {
            grid.innerHTML = '';
            slots.forEach(s => {
                const free = s.tersedia || (allowOwn && s.milik_saya);
                const on = selected.has(s.jam);
                const b = document.createElement('button');
                b.type = 'button';
                b.disabled = !free;
                b.className = 'rounded-xl border px-2 py-2.5 text-center transition-all ' + (on
                    ? 'bg-[#063B00] border-[#063B00] text-white shadow-sm'
                    : free ? 'bg-[#B9E86F] border-[#063B00] text-[#050608] hover:brightness-95 cursor-pointer'
                           : 'bg-slate-200 border-slate-200 text-slate-400 cursor-not-allowed');
                b.innerHTML = `<span class="block text-xs font-black">${s.label}</span><span class="block text-[10px] font-semibold">${on ? 'Dipilih' : free ? 'Tersedia' : (s.milik_saya ? 'Booking Kamu' : ({ lewat: 'Lewat', blokir: 'Diblokir' }[s.status] || 'Terisi'))}</span>`;
                b.onclick = () => { on ? selected.delete(s.jam) : selected.add(s.jam); render(); };
                grid.appendChild(b);
            });
        }
        const hours = [...selected].sort((a, b) => a - b);
        hidden.innerHTML = hours.map(h => `<input type="hidden" name="jam[]" value="${h}">`).join('');
        sumHours.textContent = hours.length
            ? `${hours.length} jam dipilih: ` + hours.map(h => String(h).padStart(2, '0') + ':00').join(', ')
            : 'Belum ada slot dipilih.';
        sumTotal.textContent = rupiah(price * hours.length);
        if (submit) submit.disabled = !hours.length;
    }

    async function load(keepSelection = false) {
        if (!courtSel.value || !dateIn.value) return;
        try {
            const res = await fetch(`/courts/${courtSel.value}/jadwal?tanggal=${dateIn.value}${bookingId ? '&booking=' + bookingId : ''}`, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error();
            const data = await res.json();
            price = data.harga_per_jam;
            slots = data.slots;
            const usable = new Set(slots.filter(s => s.tersedia || (allowOwn && s.milik_saya)).map(s => s.jam));
            selected = new Set((keepSelection ? [...selected] : preselect).filter(h => usable.has(h)));
            preselect = [];
            render();
        } catch (e) {
            grid.innerHTML = '<p class="col-span-full text-rose-500 text-center py-4">Gagal memuat jadwal. Coba muat ulang halaman.</p>';
        }
    }

    courtSel.addEventListener('change', () => load());
    dateIn.addEventListener('change', () => load());
    // Segarkan ketersediaan berkala agar slot yang baru dipesan orang lain ikut terkunci.
    setInterval(() => document.visibilityState === 'visible' && root.offsetParent && load(true), 30000);

    root.picker = {
        open(courtId, date, hours, action, ownBookingId = '') {
            bookingId = ownBookingId;
            courtSel.value = courtId;
            dateIn.value = date;
            preselect = hours;
            if (action) root.querySelector('[data-form]').action = action;
            load();
        },
    };
    if (root.dataset.mode === 'book') {
        preselect = @json(array_map('intval', (array) old('jam', [])));
        load();
    }
};
document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('[data-slot-picker]').forEach(el => window.MatchaSlotPicker(el)));
</script>
@endpush
@endonce
