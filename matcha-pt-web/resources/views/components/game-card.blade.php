@props(['game'])

@php
    $sportType = strtolower($game['sport']) === 'tennis' ? 'tennis' : 'padel';
    $statusType = match(true) {
        str_contains(strtolower($game['status']), 'selesai') || !empty($game['is_finished']) => 'finished',
        str_contains(strtolower($game['status']), 'in progress') || str_contains(strtolower($game['status']), 'sedang') => 'playing',
        str_contains(strtolower($game['status']), 'ready') => 'full',
        str_contains(strtolower($game['status']), 'open') => 'open',
        default => 'default',
    };
    $isFull = $game['joined_count'] >= $game['quota'];
    $isFinished = !empty($game['is_finished']) || str_contains(strtolower($game['status']), 'selesai');
@endphp

<div class="glass-card rounded-2xl p-5 flex flex-col justify-between group">
    <div>
        <!-- Card Top Bar: Badges -->
        <div class="flex items-center justify-between mb-3.5">
            <div class="flex items-center gap-1.5 flex-wrap">
                <x-badge :type="$sportType">
                    {{ $game['sport'] }}
                </x-badge>
                @if(!empty($game['is_hosted_by_me']))
                    <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 shadow-2xs inline-flex items-center gap-1">
                        <i class="fa-solid fa-crown text-amber-500 text-[9px]"></i> Host Anda
                    </span>
                @elseif(!empty($game['is_at_my_venue']))
                    <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-sky-50 text-sky-800 border border-sky-200 shadow-2xs inline-flex items-center gap-1">
                        <i class="fa-solid fa-location-dot text-sky-600 text-[9px]"></i> Venue Anda
                    </span>
                @elseif(!empty($game['is_joined_by_me']))
                    <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 shadow-2xs inline-flex items-center gap-1">
                        <i class="fa-solid fa-circle-check text-emerald-600 text-[9px]"></i> Terdaftar
                    </span>
                @else
                    <span class="text-[11px] text-slate-500 font-medium px-2 py-0.5 rounded-full bg-white/80 border border-slate-200/50 backdrop-blur-xs">
                        {{ $game['match_format'] }}
                    </span>
                @endif
            </div>
            <x-badge :type="$statusType">
                {{ $game['status'] }}
            </x-badge>
        </div>

        <!-- Title -->
        <h3 class="text-sm sm:text-base font-bold text-[#050608] group-hover:text-[#063B00] transition-colors leading-snug mb-3">
            <a href="{{ route('games.show', $game['id']) }}">{{ $game['title'] }}</a>
        </h3>

        <!-- Match Info Pill Details -->
        <div class="space-y-1.5 text-xs text-slate-600 mb-4 bg-white/60 backdrop-blur-xs p-3 rounded-xl border border-slate-200/50">
            <div class="flex items-center gap-2 min-w-0">
                <i class="fa-solid fa-location-dot text-slate-400 w-3.5 text-center text-[11px] shrink-0"></i>
                <span class="font-semibold text-[#050608] truncate min-w-0">{{ $game['venue_name'] }}</span>
                <span class="text-slate-300 shrink-0">&bull;</span>
                <span class="text-slate-500 truncate text-[11px] min-w-0">{{ $game['court_name'] }}</span>
            </div>
            <div class="flex items-center gap-2 text-[11px]">
                <i class="fa-regular fa-calendar text-slate-400 w-3.5 text-center"></i>
                <span>{{ \Carbon\Carbon::parse($game['date'])->isoFormat('dddd, D MMMM Y') }}</span>
            </div>
            <div class="flex items-center gap-2 text-[11px]">
                <i class="fa-regular fa-clock text-slate-400 w-3.5 text-center"></i>
                <span class="font-semibold text-[#050608]">{{ $game['time'] }} WIB</span>
                @if(!empty($game['duration']) && $game['duration'] !== '-')
                    <span class="text-slate-400">({{ $game['duration'] }})</span>
                @endif
            </div>
        </div>

        <!-- Quota Progress Indicator -->
        <div class="mb-4">
            <div class="flex justify-between items-center text-xs mb-1 font-medium">
                <span class="text-slate-500 text-[11px]">
                    Ketersediaan Slot
                </span>
                <span class="font-bold text-[#050608] text-xs">{{ $game['joined_count'] }} / {{ $game['quota'] }} Pemain</span>
            </div>
            <div class="w-full bg-slate-200/60 rounded-full h-1.5 overflow-hidden">
                @php
                    $percentage = min(100, ($game['joined_count'] / $game['quota']) * 100);
                @endphp
                <div class="bg-gradient-to-r from-[#063B00] to-[#A8E63A] h-1.5 rounded-full transition-all duration-300" style="width: {{ $percentage }}%"></div>
            </div>
        </div>

        <!-- Participants & Host Footer Preview -->
        <div class="flex items-center justify-between py-2 border-t border-slate-200/40 mb-3 text-xs">
            <div class="flex items-center -space-x-1.5 overflow-hidden">
                @foreach($game['participants'] as $idx => $participant)
                    @if($idx < 4)
                        @if(!empty($participant['avatar']))
                            <img src="{{ $participant['avatar'] }}" 
                                 alt="{{ $participant['name'] }}" 
                                 title="{{ $participant['name'] }} ({{ $participant['level'] }})" 
                                 loading="lazy"
                                 decoding="async"
                                 class="inline-block h-6 w-6 rounded-full ring-2 ring-white object-cover">
                        @else
                            <div title="{{ $participant['name'] }} ({{ $participant['level'] }})" 
                                 class="inline-flex items-center justify-center h-6 w-6 rounded-full ring-2 ring-white bg-[#063B00] text-white text-[9px] font-bold">
                                {{ strtoupper(substr($participant['name'] ?? 'P', 0, 1)) }}
                            </div>
                        @endif
                    @endif
                @endforeach
                @if(count($game['participants']) > 4)
                    <div class="inline-flex items-center justify-center h-6 w-6 rounded-full ring-2 ring-white bg-slate-100 text-[10px] font-bold text-slate-600">
                        +{{ count($game['participants']) - 4 }}
                    </div>
                @endif
            </div>
            <span class="text-[11px] text-slate-500">
                Host: <strong class="text-[#050608]">{{ $game['host']['name'] }}</strong>
            </span>
        </div>
    </div>

    <!-- Action Buttons with Role & Membership Checking -->
    <div class="pt-2 border-t border-slate-200/40">
        @if(Auth::check() && (Auth::user()->role === 'venue_owner' || Auth::user()->role === 'admin'))
            {{-- Khusus Admin & Venue Owner: Selalu satu tombol bersih "Detail" penuh tanpa tombol Hasil & Podium / Gabung Slot --}}
            <a href="{{ route('games.show', $game['id']) }}" class="w-full block text-center py-2 px-4 rounded-xl bg-white/90 hover:bg-white text-slate-800 text-xs font-bold transition-all border border-slate-200/80 shadow-xs hover:border-[#063B00]">
                Detail
            </a>
        @elseif($isFinished)
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('games.show', $game['id']) }}" class="text-center py-2 px-3 rounded-xl bg-white/80 hover:bg-white text-slate-700 text-xs font-semibold transition-all border border-slate-200/60 shadow-xs flex items-center justify-center">
                    Detail
                </a>
                <a href="{{ route('scoring.recap', $game['id']) }}" class="text-center py-2 px-3 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 text-xs font-bold transition-all shadow-2xs flex items-center justify-center gap-1">
                    <i class="fa-solid fa-trophy text-[10px] text-amber-600"></i> Hasil &amp; Podium
                </a>
            </div>
        @elseif(!empty($game['is_hosted_by_me']))
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('games.show', $game['id']) }}" class="text-center py-2 px-3 rounded-xl bg-white/80 hover:bg-white text-slate-700 text-xs font-semibold transition-all border border-slate-200/60 shadow-xs">
                    Detail
                </a>
                @if($isFull)
                    <a href="{{ route('games.drawing', $game['id']) }}" class="text-center py-2 px-3 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white text-xs font-bold shadow-xs transition-all hover:scale-[1.01]">
                        🎲 Drawing Tim
                    </a>
                @else
                    <a href="{{ route('games.show', $game['id']) }}" class="text-center py-2 px-3 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white text-xs font-bold shadow-xs transition-all hover:scale-[1.01]">
                        Kelola Sesi
                    </a>
                @endif
            </div>
        @elseif(!empty($game['is_joined_by_me']))
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('games.show', $game['id']) }}" class="text-center py-2 px-3 rounded-xl bg-white/80 hover:bg-white text-slate-700 text-xs font-semibold transition-all border border-slate-200/60 shadow-xs">
                    Detail
                </a>
                <a href="{{ route('games.show', $game['id']) }}" class="text-center py-2 px-3 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-xs transition-all hover:scale-[1.01] flex items-center justify-center gap-1">
                    <i class="fa-solid fa-circle-check text-[11px] text-[#A8E63A]"></i> Sesi Saya
                </a>
            </div>
        @elseif($isFull || $game['status'] === 'Dibatalkan')
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('games.show', $game['id']) }}" class="text-center py-2 px-3 rounded-xl bg-white/80 hover:bg-white text-slate-700 text-xs font-semibold transition-all border border-slate-200/60 shadow-xs">
                    Detail
                </a>
                <button type="button" disabled class="text-center py-2 px-3 rounded-xl bg-slate-100 text-slate-400 text-xs font-bold border border-slate-200/60 cursor-not-allowed">
                    {{ $game['status'] === 'Dibatalkan' ? 'Dibatalkan' : 'Slot Penuh' }}
                </button>
            </div>
        @else
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('games.show', $game['id']) }}" class="text-center py-2 px-3 rounded-xl bg-white/80 hover:bg-white text-slate-700 text-xs font-semibold transition-all border border-slate-200/60 shadow-xs">
                    Detail
                </a>
                <button onclick="showJoinModal('{{ $game['id'] }}', @js($game['title']))" class="text-center py-2 px-3 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white text-xs font-bold shadow-xs transition-all hover:scale-[1.01] cursor-pointer">
                    Gabung Slot
                </button>
            </div>
        @endif
    </div>
</div>
