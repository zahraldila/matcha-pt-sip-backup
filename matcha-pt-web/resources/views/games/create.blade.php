@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    
    <!-- Top Step Progress Bar -->
    <div class="flex items-center justify-between pb-4 border-b border-slate-200/60">
        <div class="flex items-center gap-3">
            <button type="button" onclick="prevStep()" id="backBtn" class="w-8 h-8 rounded-full bg-white border border-slate-200 text-slate-700 flex items-center justify-center hover:bg-slate-50 transition-colors shadow-xs hidden">
                <i class="fa-solid fa-arrow-left text-xs"></i>
            </button>
            <div>
                <span class="text-[10px] font-bold tracking-wider text-[#063B00] uppercase" id="stepBadge">Langkah 1 dari 4</span>
                <h1 class="text-xl sm:text-2xl font-black text-[#050608] leading-tight" id="stepTitle">
                    Buat Game Manual
                </h1>
            </div>
        </div>

        <div class="flex items-center gap-1.5">
            <span class="w-2.5 h-2.5 rounded-full bg-[#063B00] transition-all" id="indicator1"></span>
            <span class="w-2.5 h-2.5 rounded-full bg-slate-200 transition-all" id="indicator2"></span>
            <span class="w-2.5 h-2.5 rounded-full bg-slate-200 transition-all" id="indicator3"></span>
            <span class="w-2.5 h-2.5 rounded-full bg-slate-200 transition-all" id="indicator4"></span>
        </div>
    </div>

    <!-- Multi-Step Wizard Container -->
    <div class="space-y-6">

        <!-- ==================== STEP 1: SELECT SPORT TYPE ==================== -->
        <div id="step1" class="space-y-4">
            <h2 class="text-sm font-bold text-[#050608]">
                Select sport type
            </h2>

            <div class="space-y-3">
                <!-- Padel -->
                <button type="button" onclick="selectSport('Padel')" class="w-full glass-card hover:border-[#063B00] rounded-2xl p-4 flex items-center justify-between group transition-all text-left">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-[#EBF8D8] border border-[#C4E992] flex items-center justify-center text-xl text-[#063B00] group-hover:scale-105 transition-transform">
                            <x-sport-icon sport="padel" class="w-6 h-6 text-[#063B00]" />
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-[#050608] group-hover:text-[#063B00] transition-colors">Padel</h3>
                            <p class="text-xs text-slate-500">World Padel Tour standard & Americano format</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-400 group-hover:text-[#063B00] group-hover:translate-x-1 transition-all"></i>
                </button>

                <!-- Tennis -->
                <button type="button" onclick="selectSport('Tennis')" class="w-full glass-card hover:border-[#063B00] rounded-2xl p-4 flex items-center justify-between group transition-all text-left">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-[#A8E63A]/20 border border-[#7FAF25]/30 flex items-center justify-center text-xl text-[#063B00] group-hover:scale-105 transition-transform">
                            <x-sport-icon sport="tennis" class="w-6 h-6 text-[#063B00]" />
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-[#050608] group-hover:text-[#063B00] transition-colors">Tennis</h3>
                            <p class="text-xs text-slate-500">Tennis single, double, sets & game scoring</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-400 group-hover:text-[#063B00] group-hover:translate-x-1 transition-all"></i>
                </button>
            </div>
        </div>

        <!-- ==================== STEP 2: SELECT GAME TYPE (FORMAT) ==================== -->
        <div id="step2" class="space-y-4 hidden">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-[#050608]">
                    Select game type (<span id="selectedSportLabel" class="text-[#063B00]">Padel</span>)
                </h2>
                <span class="text-xs text-slate-400">Pilih format turnamen/mabar</span>
            </div>

            <div class="space-y-3">
                <!-- 1. Americano (ACTIVE) -->
                <button type="button" onclick="selectGameType('Americano', 'All players play with everyone')" class="w-full glass-card hover:border-[#063B00] rounded-2xl p-4 flex items-center justify-between group transition-all text-left">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-[#EBF8D8] border border-[#C4E992] flex items-center justify-center text-lg text-[#063B00] group-hover:scale-105 transition-transform shrink-0">
                            <i class="fa-solid fa-arrows-rotate"></i>
                        </div>
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-extrabold text-[#050608] group-hover:text-[#063B00] transition-colors">Americano</h3>
                                <span class="text-[10px] font-bold bg-[#EBF8D8] text-[#063B00] border border-[#C4E992] px-2 py-0.5 rounded-full">POPULER</span>
                            </div>
                            <p class="text-xs text-slate-500">Semua pemain berpasangan secara bergantian (Round-Robin)</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-400 group-hover:text-[#063B00] group-hover:translate-x-1 transition-all"></i>
                </button>

                <!-- 2. Team Americano (ACTIVE) -->
                <button type="button" onclick="selectGameType('Team Americano', 'Each team plays against all other teams one time with fixed teams')" class="w-full glass-card hover:border-[#063B00] rounded-2xl p-4 flex items-center justify-between group transition-all text-left">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-lg text-indigo-700 group-hover:scale-105 transition-transform shrink-0">
                            <i class="fa-solid fa-user-group"></i>
                        </div>
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-extrabold text-[#050608] group-hover:text-[#063B00] transition-colors">Team Americano</h3>
                                <span class="text-[10px] font-bold bg-indigo-50 text-indigo-800 border border-indigo-200 px-2 py-0.5 rounded-full">FIXED TEAMS</span>
                            </div>
                            <p class="text-xs text-slate-500">Setiap pasangan tim tetap bertanding melawan seluruh tim lainnya</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-400 group-hover:text-[#063B00] group-hover:translate-x-1 transition-all"></i>
                </button>

                <!-- 3. Mexicano (ACTIVE) -->
                <button type="button" onclick="selectGameType('Mexicano', 'Pairings follow the current standings')" class="w-full glass-card hover:border-[#063B00] rounded-2xl p-4 flex items-center justify-between group transition-all text-left">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-[#EBF8D8] border border-[#C4E992] flex items-center justify-center text-lg text-[#063B00] group-hover:scale-105 transition-transform shrink-0">
                            <i class="fa-solid fa-chart-line"></i>
                        </div>
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-extrabold text-[#050608] group-hover:text-[#063B00] transition-colors">Mexicano</h3>
                                <span class="text-[10px] font-bold bg-[#EBF8D8] text-[#063B00] border border-[#C4E992] px-2 py-0.5 rounded-full">PERINGKAT</span>
                            </div>
                            <p class="text-xs text-slate-500">Rotasi berdasarkan peringkat sementara agar pertandingan selalu imbang</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-400 group-hover:text-[#063B00] group-hover:translate-x-1 transition-all"></i>
                </button>

                <!-- 4. Team Mexicano (ACTIVE) -->
                <button type="button" onclick="selectGameType('Team Mexicano', 'Fixed teams matched by current standings')" class="w-full glass-card hover:border-[#063B00] rounded-2xl p-4 flex items-center justify-between group transition-all text-left">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-[#EBF8D8] border border-[#C4E992] flex items-center justify-center text-lg text-[#063B00] group-hover:scale-105 transition-transform shrink-0">
                            <i class="fa-solid fa-users-rectangle"></i>
                        </div>
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-extrabold text-[#050608] group-hover:text-[#063B00] transition-colors">Team Mexicano</h3>
                                <span class="text-[10px] font-bold bg-[#EBF8D8] text-[#063B00] border border-[#C4E992] px-2 py-0.5 rounded-full">FIXED TEAMS</span>
                            </div>
                            <p class="text-xs text-slate-500">Format Mexicano kompetitif dengan pasangan tim yang tetap</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-400 group-hover:text-[#063B00] group-hover:translate-x-1 transition-all"></i>
                </button>

                <!-- 4b. Undian Bebas (ACTIVE) -->
                <button type="button" onclick="selectGameType('Undian Bebas', 'Random draw every round')" class="w-full glass-card hover:border-[#063B00] rounded-2xl p-4 flex items-center justify-between group transition-all text-left">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-[#EBF8D8] border border-[#C4E992] flex items-center justify-center text-lg text-[#063B00] group-hover:scale-105 transition-transform shrink-0">
                            <i class="fa-solid fa-shuffle"></i>
                        </div>
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-extrabold text-[#050608] group-hover:text-[#063B00] transition-colors">Undian Bebas</h3>
                                <span class="text-[10px] font-bold bg-[#EBF8D8] text-[#063B00] border border-[#C4E992] px-2 py-0.5 rounded-full">ACAK</span>
                            </div>
                            <p class="text-xs text-slate-500">Pasangan dan lawan diundi acak setiap ronde</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-400 group-hover:text-[#063B00] group-hover:translate-x-1 transition-all"></i>
                </button>

                <!-- 5. Mixicano (DISABLED) -->
                <button type="button" disabled class="w-full glass-card opacity-60 bg-slate-50/50 border border-slate-200/60 rounded-2xl p-4 flex items-center justify-between cursor-not-allowed text-left select-none">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 border border-slate-200/80 flex items-center justify-center text-lg text-slate-400 shrink-0">
                            <i class="fa-solid fa-venus-mars"></i>
                        </div>
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-extrabold text-slate-500">Mixicano</h3>
                                <span class="text-[9px] font-bold bg-slate-100 text-slate-500 border border-slate-200 px-2 py-0.5 rounded-full uppercase">Segera Hadir</span>
                            </div>
                            <p class="text-xs text-slate-400">Sistem selalu memasangkan 1 pria & 1 wanita dalam tiap tim secara dinamis</p>
                        </div>
                    </div>
                    <div class="w-7 h-7 rounded-xl bg-slate-100 flex items-center justify-center text-slate-400 text-xs">
                        <i class="fa-solid fa-lock text-[10px]"></i>
                    </div>
                </button>

                <!-- 6. Mix Americano (DISABLED) -->
                <button type="button" disabled class="w-full glass-card opacity-60 bg-slate-50/50 border border-slate-200/60 rounded-2xl p-4 flex items-center justify-between cursor-not-allowed text-left select-none">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 border border-slate-200/80 flex items-center justify-center text-lg text-slate-400 shrink-0">
                            <i class="fa-solid fa-heart"></i>
                        </div>
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-extrabold text-slate-500">Mix Americano</h3>
                                <span class="text-[9px] font-bold bg-slate-100 text-slate-500 border border-slate-200 px-2 py-0.5 rounded-full uppercase">Segera Hadir</span>
                            </div>
                            <p class="text-xs text-slate-400">Drawing putaran round-robin dengan komposisi pria dan wanita seimbang</p>
                        </div>
                    </div>
                    <div class="w-7 h-7 rounded-xl bg-slate-100 flex items-center justify-center text-slate-400 text-xs">
                        <i class="fa-solid fa-lock text-[10px]"></i>
                    </div>
                </button>

                <!-- 7. King of the Court (DISABLED) -->
                <button type="button" disabled class="w-full glass-card opacity-60 bg-slate-50/50 border border-slate-200/60 rounded-2xl p-4 flex items-center justify-between cursor-not-allowed text-left select-none">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 border border-slate-200/80 flex items-center justify-center text-lg text-slate-400 shrink-0">
                            <i class="fa-solid fa-crown"></i>
                        </div>
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-extrabold text-slate-500">King of the Court</h3>
                                <span class="text-[9px] font-bold bg-slate-100 text-slate-500 border border-slate-200 px-2 py-0.5 rounded-full uppercase">Segera Hadir</span>
                            </div>
                            <p class="text-xs text-slate-400">Berjuang naik ke lapangan pemenang (Court 1) dan pertahankan posisi</p>
                        </div>
                    </div>
                    <div class="w-7 h-7 rounded-xl bg-slate-100 flex items-center justify-center text-slate-400 text-xs">
                        <i class="fa-solid fa-lock text-[10px]"></i>
                    </div>
                </button>

                <!-- 8. Knockout (DISABLED) -->
                <button type="button" disabled class="w-full glass-card opacity-60 bg-slate-50/50 border border-slate-200/60 rounded-2xl p-4 flex items-center justify-between cursor-not-allowed text-left select-none">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 border border-slate-200/80 flex items-center justify-center text-lg text-slate-400 shrink-0">
                            <i class="fa-solid fa-trophy"></i>
                        </div>
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-extrabold text-slate-500">Knockout</h3>
                                <span class="text-[9px] font-bold bg-slate-100 text-slate-500 border border-slate-200 px-2 py-0.5 rounded-full uppercase">Segera Hadir</span>
                            </div>
                            <p class="text-xs text-slate-400">Turnamen sistem gugur berjenjang hingga babak final perebutan juara</p>
                        </div>
                    </div>
                    <div class="w-7 h-7 rounded-xl bg-slate-100 flex items-center justify-center text-slate-400 text-xs">
                        <i class="fa-solid fa-lock text-[10px]"></i>
                    </div>
                </button>
            </div>
        </div>

        <!-- ==================== STEP 3: MATCH & SCORING CONFIGURATION ==================== -->
        <div id="step3" class="space-y-6 hidden">
            <!-- Format Banner Header -->
            <div class="glass-card rounded-2xl p-5 text-center space-y-1 border border-[#063B00]/20 bg-gradient-to-r from-[#EBF8D8]/70 via-white/80 to-[#A8E63A]/20 shadow-xs">
                <span class="text-[10px] uppercase font-bold tracking-widest text-[#063B00]">Selected Format</span>
                <h2 class="text-xl sm:text-2xl font-black text-[#050608]" id="configFormatTitle">Americano</h2>
            </div>

            <div class="glass-card rounded-3xl p-6 sm:p-7 space-y-5 border border-white">
                <!-- Activity Name -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-slate-800">
                        Activity Name
                    </label>
                    <input type="text" id="activityName" value="" placeholder="Contoh: Padel Weekend Fun / Tenis JTK" class="w-full bg-slate-50/90 border border-slate-200/80 rounded-2xl px-4 py-3 text-xs text-slate-900 font-semibold focus:bg-white focus:border-[#063B00] focus:ring-2 focus:ring-[#A8E63A]/20 focus:outline-none transition-all shadow-2xs" required>
                </div>

                <!-- Number of Courts -->
                <div class="space-y-1.5" id="numCourtsDropdownContainer">
                    <label class="block text-xs font-bold text-slate-800">
                        Numbers of Court
                    </label>
                    <div class="relative z-30">
                        <select id="numCourts" onchange="renderPlayers()" class="sr-only">
                            <option value="1">1 Court</option>
                            <option value="2">2 Courts</option>
                            <option value="3">3 Courts</option>
                            <option value="4">4 Courts</option>
                        </select>

                        <button type="button" id="numCourtsDropdownTrigger" onclick="toggleNumCourtsDropdown()"
                            class="w-full bg-slate-50/90 border border-slate-200/80 rounded-2xl px-4 py-3 text-xs text-slate-900 font-semibold text-left focus:bg-white focus:border-[#063B00] focus:ring-2 focus:ring-[#A8E63A]/20 focus:outline-none transition-all shadow-2xs flex items-center justify-between gap-3 cursor-pointer">
                            <span id="numCourtsDropdownLabel" class="min-w-0 truncate">1 Court</span>
                            <i id="numCourtsDropdownIcon" class="fa-solid fa-chevron-down text-xs text-slate-400 shrink-0"></i>
                        </button>
                        <div id="numCourtsDropdownMenu" class="hidden absolute z-30 left-0 right-0 mt-2 max-h-56 overflow-y-auto rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl"></div>
                    </div>
                </div>

                <!-- Venue -->
                <div class="space-y-1.5" id="venueDropdownContainer">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <label class="block text-xs font-bold text-slate-800">
                                Venue
                            </label>
                            <span class="text-[10px] text-[#063B00] font-semibold bg-[#F4FBEA] px-2 py-0.5 rounded-full border border-[#063B00]/15" id="venueSportBadge">Sesuai Cabang Olahraga</span>
                        </div>
                        <button type="button" onclick="openQuickAddVenueModal()" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#063B00] bg-[#EBF8D8] hover:bg-[#d9f2b8] px-2.5 py-1 rounded-full border border-[#063B00]/20 transition-all shadow-2xs hover:scale-[1.02] active:scale-95 cursor-pointer">
                            <i class="fa-solid fa-plus text-[10px]"></i> Tambah Venue
                        </button>
                    </div>

                    <div class="relative z-20">
                        <select
                            id="venueId"
                            onchange="onVenueChanged()"
                            class="sr-only"
                            required
                        >
                            <option value="" selected disabled>Pilih venue</option>
                            @foreach ($venues as $venue)
                                <option value="{{ $venue->venue_id }}">
                                    {{ $venue->nama_venue }}
                                </option>
                            @endforeach
                        </select>

                        <button type="button" id="venueDropdownTrigger" onclick="toggleVenueDropdown()"
                            class="w-full bg-slate-50/90 border border-slate-200/80 rounded-2xl px-4 py-3 text-xs text-slate-900 font-semibold text-left focus:bg-white focus:border-[#063B00] focus:ring-2 focus:ring-[#A8E63A]/20 focus:outline-none transition-all shadow-2xs flex items-center justify-between gap-3 cursor-pointer">
                            <span id="venueDropdownLabel" class="min-w-0 truncate">Pilih venue</span>
                            <i id="venueDropdownIcon" class="fa-solid fa-chevron-down text-xs text-slate-400 shrink-0"></i>
                        </button>
                        <div id="venueDropdownMenu" class="hidden absolute z-30 left-0 right-0 mt-2 max-h-64 flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl"></div>
                    </div>
                </div>

                <!-- Scoring System (General Only) -->
                <div class="space-y-1.5" id="scoringDropdownContainer">
                    <label class="block text-xs font-bold text-slate-800">
                        Scoring System
                    </label>
                    
                    <div class="relative z-10">
                        <select id="scoringGeneralValue" onchange="renderPlayers()" class="sr-only">
                            @foreach(\App\Services\Scoring\ScoringService::getScoringOptionGroups() as $scoringGroupLabel => $scoringGroupOptions)
                                @foreach($scoringGroupOptions as $scoringValue => $scoringLabel)
                                    <option value="{{ $scoringValue }}" data-group="{{ $scoringGroupLabel }}" @selected($scoringValue === 'Standard 6')>{{ $scoringLabel }}</option>
                                @endforeach
                            @endforeach
                        </select>

                        <button type="button" id="scoringDropdownTrigger" onclick="toggleScoringDropdown()"
                            class="w-full bg-slate-50/90 border border-slate-200/80 rounded-2xl px-4 py-3 text-xs text-slate-900 font-semibold text-left focus:bg-white focus:border-[#063B00] focus:ring-2 focus:ring-[#A8E63A]/20 focus:outline-none transition-all shadow-2xs flex items-center justify-between gap-3 cursor-pointer">
                            <span id="scoringDropdownLabel" class="min-w-0 truncate">Standar · 6 Game · Tie-break</span>
                            <i id="scoringDropdownIcon" class="fa-solid fa-chevron-down text-xs text-slate-400 shrink-0"></i>
                        </button>
                        <div id="scoringDropdownMenu" class="hidden absolute z-30 left-0 right-0 mt-2 max-h-56 overflow-y-auto rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl" style="max-height: min(14rem, calc(100vh - 12rem)); overflow-y: auto;"></div>
                    </div>
                </div>

                <!-- Leaderboard Ranked by -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-slate-800">
                        Leaderboard Ranked by
                    </label>
                    <div class="grid grid-cols-2 gap-2.5 p-1 bg-slate-100/80 rounded-2xl border border-slate-200/60">
                        <button type="button" onclick="setRankBy('point')" id="btnRankPoint" class="py-2.5 rounded-xl font-bold text-xs bg-[#063B00] text-white shadow-xs transition-all flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-bullseye text-[11px] text-[#A8E63A]"></i> Point
                        </button>
                        <button type="button" onclick="setRankBy('win')" id="btnRankWin" class="py-2.5 rounded-xl font-bold text-xs bg-transparent text-slate-600 hover:text-slate-900 transition-all flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-trophy text-[11px] text-slate-400"></i> Win
                        </button>
                    </div>
                </div>

                <!-- ========= JENIS PERMAINAN (Single/Double) — hanya Americano ========= -->
                <div class="space-y-1.5" id="jenisPermainanSection" style="display:none">
                    <label class="block text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fa-solid fa-users-between-lines text-[#063B00] text-[11px]"></i>
                        Jenis Permainan
                    </label>
                    <div class="grid grid-cols-2 gap-2.5 p-1 bg-slate-100/80 rounded-2xl border border-slate-200/60">
                        <button type="button" onclick="setJenisPermainan('Double')" id="btnJenisDouble"
                            class="py-3 rounded-xl font-bold text-xs bg-[#063B00] text-white shadow-xs transition-all flex flex-col items-center justify-center gap-0.5">
                            <i class="fa-solid fa-people-group text-[11px] text-[#A8E63A]"></i>
                            <span>Double</span>
                            <span class="text-[9px] font-medium opacity-75">2 vs 2</span>
                        </button>
                        <button type="button" onclick="setJenisPermainan('Single')" id="btnJenisSingle"
                            class="py-3 rounded-xl font-bold text-xs bg-transparent text-slate-600 hover:text-slate-900 transition-all flex flex-col items-center justify-center gap-0.5">
                            <i class="fa-solid fa-person text-[11px] text-slate-400"></i>
                            <span>Single</span>
                            <span class="text-[9px] font-medium opacity-75">1 vs 1</span>
                        </button>
                    </div>
                    <p class="text-[10px] text-slate-400 font-medium" id="jenisPermainanHint">
                        Double: 4+ pemain dipasangkan 2 vs 2. Single: 2+ pemain bertanding 1 vs 1.
                    </p>
                </div>

                <div class="pt-3">
                    <button type="button" onclick="goToStep(4)" class="w-full py-3.5 rounded-2xl bg-[#063B00] hover:bg-[#042a00] text-white font-extrabold text-xs shadow-md transition-all hover:scale-[1.01] active:scale-95 flex items-center justify-center gap-2">
                        <span>Lanjut & Atur Daftar Pemain</span> <i class="fa-solid fa-arrow-right text-[10px] text-[#A8E63A]"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- ==================== STEP 4: MANUAL PLAYER LIST MANAGEMENT ==================== -->
        <div id="step4" class="space-y-6 hidden">
            
            <!-- Summary Header Card -->
            <div class="glass-card rounded-2xl p-4 sm:p-5 border border-[#063B00]/20 bg-gradient-to-r from-[#EBF8D8]/70 via-white/80 to-[#A8E63A]/20 shadow-xs flex items-start sm:items-center justify-between gap-3">
                <div class="space-y-1 min-w-0 flex-1">
                    <h2 class="text-base sm:text-lg font-extrabold text-[#050608] truncate" id="summaryGameName">Padel Weekend Mabar</h2>
                    <p class="text-xs text-slate-600 font-medium truncate whitespace-nowrap overflow-hidden" id="summaryGameFormat" title="Americano • 1 Court • 24 Points">Americano &bull; 1 Court &bull; 24 Points</p>
                </div>
                <span class="shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] sm:text-[11px] font-extrabold bg-[#EBF8D8] text-[#063B00] border border-[#063B00]/30 shadow-2xs">
                    <i class="fa-solid fa-crown text-[9px] text-[#063B00]"></i> Host Mode
                </span>
            </div>

            <!-- Add Player Action Bar -->
            <div class="glass-card rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-sm font-black text-[#050608] flex items-center gap-1.5">
                            Player List (<span id="playerCount">0</span>)
                        </h3>
                        <p class="text-[11px] text-slate-500" id="playerMinHint">*Minimal 4 pemain untuk generate drawing</p>
                    </div>
                </div>

                <!-- Add Buttons Row (Sesuai Screenshot Skor App) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <button type="button" onclick="addYourself()" class="py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs shadow-2xs transition-colors flex items-center justify-center gap-2">
                        <i class="fa-solid fa-user-check text-[#063B00]"></i> + ADD YOURSELF
                    </button>
                    <button type="button" onclick="openAddPlayerModal()" class="py-3 px-4 rounded-xl bg-[#EBF8D8] hover:bg-[#A8E63A]/30 text-[#063B00] border border-[#063B00]/30 font-bold text-xs shadow-2xs transition-colors flex items-center justify-center gap-2">
                        <i class="fa-solid fa-user-plus text-[#063B00]"></i> + ADD PLAYER / GUEST
                    </button>
                </div>

                <!-- Player List Container -->
                <div class="space-y-2 pt-2" id="playersContainer">
                    <!-- Empty State Illustration (Sesuai Screenshot) -->
                    <div id="emptyPlayersState" class="py-8 text-center space-y-3">
                        <div class="w-16 h-16 mx-auto rounded-full bg-orange-50 border border-orange-100 flex items-center justify-center text-orange-400 text-2xl shadow-xs">
                            <i class="fa-solid fa-box-open"></i>
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-xs font-bold text-slate-800">Great moments are meant to be shared.</h4>
                            <p class="text-[11px] text-slate-400">Tambahkan minimal 4 pemain untuk memulai pengacakan drawing tim.</p>
                        </div>
                    </div>
                </div>

                <!-- Generate Drawing CTA Button -->
                <div class="pt-4 border-t border-slate-100">
                    <button type="button" id="btnStartDrawing" onclick="startDrawingAction()" disabled class="w-full py-3.5 rounded-xl bg-slate-200 text-slate-400 font-black text-xs shadow-none cursor-not-allowed transition-all flex items-center justify-center gap-2">
                        <i class="fa-solid fa-shuffle"></i> 🎲 Generate Drawing & Start Game
                    </button>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Modal Add Player -->
<div id="addPlayerModal"
    class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs hidden items-center justify-center p-4">

    <div class="glass-card !bg-white max-w-md w-full rounded-3xl p-6 border border-white shadow-2xl">

        <!-- Header -->
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-user-plus text-[#063B00]"></i>
                    Tambahkan Player
                </h3>

                <p class="text-[10px] text-slate-400 mt-1">
                    Tambahkan pemain ke sesi ini
                </p>
            </div>

            <button
                type="button"
                onclick="closeAddPlayerModal()"
                class="text-slate-400 hover:text-slate-600 text-lg leading-none"
            >
                &times;
            </button>
        </div>

        <!-- Tabs -->
        <div class="grid grid-cols-2 gap-1 p-1 mt-4 bg-slate-100 rounded-xl">

            <button
                type="button"
                id="tabDatabase"
                onclick="switchPlayerMode('database')"
                class="py-2.5 rounded-lg text-[11px] font-bold bg-white text-[#063B00] shadow-sm transition-all"
            >
                <i class="fa-solid fa-database mr-1"></i>
                Dari Database
            </button>

            <button
                type="button"
                id="tabManual"
                onclick="switchPlayerMode('manual')"
                class="py-2.5 rounded-lg text-[11px] font-bold text-slate-500 hover:text-slate-700 transition-all"
            >
                <i class="fa-solid fa-pen mr-1"></i>
                Input Manual
            </button>

        </div>


        <!-- ================= DATABASE MODE ================= -->
        <div id="databasePlayerMode" class="mt-4 space-y-3">

            <!-- Search -->
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>

                <input
                    type="text"
                    id="playerSearchInput"
                    placeholder="Cari nama player..."
                    autocomplete="off"
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-3.5 py-2.5 text-xs text-slate-800 focus:bg-white focus:border-[#063B00] focus:outline-none"
                    oninput="searchPlayers()"
                >
            </div>

            <!-- Search Results -->
            <div
                id="playerSearchResults"
                class="space-y-2 max-h-72 overflow-y-auto"
            >
                <div class="py-8 text-center">
                    <i class="fa-solid fa-magnifying-glass text-slate-300 text-xl mb-2"></i>

                    <p class="text-[11px] text-slate-400">
                        Ketik nama player untuk mencari
                    </p>
                </div>
            </div>

        </div>


        <!-- ================= MANUAL MODE ================= -->
        <div id="manualPlayerMode" class="mt-4 hidden">

            <form
                onsubmit="handleManualPlayerSubmit(event)"
                novalidate
                class="space-y-4"
            >

                <!-- Name -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1.5">
                        Nama Player
                    </label>

                    <input
                        type="text"
                        id="manualPlayerName"
                        placeholder="Masukkan nama player..."
                        autocomplete="off"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs text-slate-800 focus:bg-white focus:border-[#063B00] focus:outline-none"
                    >
                </div>


                <!-- Gender + Level -->
                <div class="grid grid-cols-2 gap-3">
                    <div id="manualGenderContainer" class="space-y-1 relative">
                        <label class="block text-[11px] font-bold text-slate-700">
                            Gender
                        </label>
                        <div class="relative">
                            <select id="manualPlayerGender" class="sr-only">
                                <option value="Male" selected>Laki-laki</option>
                                <option value="Female">Perempuan</option>
                            </select>
                            <button type="button" onclick="toggleManualDropdown('manualGenderMenu', 'manualGenderArrow')"
                                class="w-full h-12 bg-slate-50 border border-slate-200 rounded-xl px-4 text-xs text-slate-800 font-semibold focus:bg-white focus:border-[#063B00] transition-colors flex items-center justify-between cursor-pointer text-left">
                                <span id="manualGenderLabel" class="truncate">Laki-laki</span>
                                <i id="manualGenderArrow" class="fa-solid fa-chevron-down text-[9px] text-slate-400"></i>
                            </button>
                            <div id="manualGenderMenu" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl p-1 text-xs space-y-0.5 ring-1 ring-black/5"></div>
                        </div>
                    </div>

                    <div id="manualLevelContainer" class="space-y-1 relative">
                        <label class="block text-[11px] font-bold text-slate-700">
                            Skill Level
                        </label>
                        <div class="relative">
                            <select id="manualPlayerLevel" class="sr-only">
                                <option value="Newbie">Newbie</option>
                                <option value="Beginner" selected>Beginner</option>
                                <option value="Intermediate">Intermediate</option>
                                <option value="Advanced">Advanced</option>
                            </select>
                            <button type="button" onclick="toggleManualDropdown('manualLevelMenu', 'manualLevelArrow')"
                                class="w-full h-12 bg-slate-50 border border-slate-200 rounded-xl px-4 text-xs text-slate-800 font-semibold focus:bg-white focus:border-[#063B00] transition-colors flex items-center justify-between cursor-pointer text-left">
                                <span id="manualLevelLabel" class="truncate">Beginner</span>
                                <i id="manualLevelArrow" class="fa-solid fa-chevron-down text-[9px] text-slate-400"></i>
                            </button>
                            <div id="manualLevelMenu" class="hidden absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl p-1 text-xs max-h-40 overflow-y-auto space-y-0.5 ring-1 ring-black/5"></div>
                        </div>
                    </div>
                </div>


                <!-- Guest Info -->
                <div class="flex items-start gap-3 p-3 rounded-xl bg-orange-50 border border-orange-100">

                    <div class="w-8 h-8 rounded-full bg-white flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-user-clock text-orange-400 text-xs"></i>
                    </div>

                    <div>
                        <p class="text-[10px] font-bold text-slate-700">
                            Guest Player
                        </p>

                        <p class="text-[10px] text-slate-400 leading-relaxed mt-0.5">
                            Player ini belum terdaftar di database dan akan ditambahkan sebagai guest.
                        </p>
                    </div>

                </div>


                <!-- Submit -->
                <button
                    type="submit"
                    class="w-full py-3 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white font-bold text-xs shadow-sm transition-all flex items-center justify-center gap-2"
                >
                    <i class="fa-solid fa-user-plus text-[11px]"></i>
                    Tambahkan Player
                </button>

            </form>

        </div>


        <!-- Cancel -->
        <button
            type="button"
            onclick="closeAddPlayerModal()"
            class="w-full mt-3 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs transition-all"
        >
            Batal
        </button>

    </div>
</div>

<!-- Quick Add Venue Modal -->
<div id="quickAddVenueModal" class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs hidden items-center justify-center p-4">
    <div class="glass-card !bg-white max-w-md w-full rounded-3xl p-5 sm:p-6 border border-white shadow-2xl">
        <!-- Header -->
        <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
            <div class="w-9 h-9 rounded-xl bg-[#EBF8D8] text-[#063B00] flex items-center justify-center text-sm shadow-xs">
                <i class="fa-solid fa-map-location-dot"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-slate-800">Tambah Venue Baru</h3>
                <p class="text-[10px] text-slate-400">Daftarkan venue &amp; court secara instan</p>
            </div>
        </div>

        <!-- Form -->
        <form id="quickAddVenueForm" onsubmit="submitQuickAddVenue(event)" class="mt-4 space-y-3">
            <!-- Nama Venue -->
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">
                    Nama Venue <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input
                        type="text"
                        id="quickVenueName"
                        required
                        placeholder="Contoh: Matcha Padel Arena Dago"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-3 py-2 text-xs text-slate-800 font-semibold focus:bg-white focus:border-[#063B00] focus:outline-none transition-colors"
                    />
                    <i class="fa-solid fa-building absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400 pointer-events-none"></i>
                </div>
            </div>

            <!-- Cabang Olahraga & Jumlah Court -->
            <div class="grid grid-cols-2 gap-2.5">
                <div id="quickSportDropdownContainer" class="relative z-30">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">
                        Cabang Olahraga <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <select
                            id="quickVenueSport"
                            required
                            class="sr-only"
                        >
                            <option value="Padel">Padel</option>
                            <option value="Tennis">Tennis</option>
                        </select>

                        <button type="button" id="quickSportDropdownTrigger" onclick="toggleQuickSportDropdown()"
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs text-slate-800 font-semibold focus:bg-white focus:border-[#063B00] focus:outline-none transition-colors flex items-center justify-between gap-2 cursor-pointer">
                            <span id="quickSportDropdownLabel" class="min-w-0 truncate">Padel</span>
                            <i id="quickSportDropdownIcon" class="fa-solid fa-chevron-down text-xs text-slate-400 shrink-0"></i>
                        </button>
                        <div id="quickSportDropdownMenu" class="hidden absolute z-30 left-0 right-0 mt-1 max-h-48 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl"></div>
                    </div>
                </div>

                <div id="quickCourtCountDropdownContainer" class="relative z-30">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">
                        Jumlah Lapangan <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <select
                            id="quickVenueCourtCount"
                            required
                            class="sr-only"
                        >
                            <option value="1">1 Court</option>
                            <option value="2" selected>2 Courts</option>
                            <option value="3">3 Courts</option>
                            <option value="4">4 Courts</option>
                            <option value="5">5 Courts</option>
                            <option value="6">6 Courts</option>
                        </select>

                        <button type="button" id="quickCourtCountDropdownTrigger" onclick="toggleQuickCourtCountDropdown()"
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs text-slate-800 font-semibold focus:bg-white focus:border-[#063B00] focus:outline-none transition-colors flex items-center justify-between gap-2 cursor-pointer">
                            <span id="quickCourtCountDropdownLabel" class="min-w-0 truncate">2 Courts</span>
                            <i id="quickCourtCountDropdownIcon" class="fa-solid fa-chevron-down text-xs text-slate-400 shrink-0"></i>
                        </button>
                        <div id="quickCourtCountDropdownMenu" class="hidden absolute z-30 left-0 right-0 mt-1 max-h-48 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl"></div>
                    </div>
                </div>
            </div>

            <!-- Kota / Wilayah & Alamat -->
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">
                        Kota / Wilayah
                    </label>
                    <input
                        type="text"
                        id="quickVenueCity"
                        placeholder="Contoh: Bandung"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs text-slate-800 focus:bg-white focus:border-[#063B00] focus:outline-none transition-colors"
                    />
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">
                        Alamat Singkat
                    </label>
                    <input
                        type="text"
                        id="quickVenueAddress"
                        placeholder="Contoh: Jl. Ir. H. Juanda No. 10"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs text-slate-800 focus:bg-white focus:border-[#063B00] focus:outline-none transition-colors"
                    />
                </div>
            </div>

            <!-- Info Box -->
            <div class="flex items-center gap-2.5 p-2.5 rounded-xl bg-[#F4FBEA] border border-[#d6f3b0]">
                <i class="fa-solid fa-circle-info text-[#063B00] text-xs shrink-0"></i>
                <p class="text-[10px] text-[#063B00] leading-snug font-medium">
                    Sistem otomatis mendaftarkan court dan memilih venue ini.
                </p>
            </div>

            <!-- Error Banner -->
            <div id="quickVenueError" class="hidden p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation shrink-0"></i>
                <span id="quickVenueErrorText"></span>
            </div>

            <!-- Actions -->
            <div class="pt-2 space-y-2">
                <button
                    type="submit"
                    id="btnSubmitQuickVenue"
                    class="w-full py-2.5 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white font-bold text-xs shadow-sm transition-all flex items-center justify-center gap-1.5 cursor-pointer"
                >
                    <i class="fa-solid fa-floppy-disk text-[11px] text-[#A8E63A]"></i>
                    <span>Simpan &amp; Pilih Venue</span>
                </button>
                <button
                    type="button"
                    onclick="closeQuickAddVenueModal()"
                    class="w-full py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs transition-colors cursor-pointer"
                >
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const allVenues = @json($venues);
    let currentStep = 1;
    let selectedSport = 'Padel';
    let selectedGameType = 'Americano';
    let scoringType = 'points'; // 'points' or 'general'
    let rankBy = 'point'; // 'point' or 'win'
    let jenisPermainan = 'Double'; // 'Single' or 'Double' — hanya berlaku untuk Americano

    let players = [
        // Pre-filled with realistic data if Host clicks Add Yourself
    ];

    function renderNumCourtsDropdown() {
        const numCourtsSelect = document.getElementById('numCourts');
        const menu = document.getElementById('numCourtsDropdownMenu');
        const label = document.getElementById('numCourtsDropdownLabel');
        if (!numCourtsSelect || !menu || !label) return;

        menu.innerHTML = '';
        Array.from(numCourtsSelect.options).forEach(option => {
            const item = document.createElement('button');
            item.type = 'button';
            const isSelected = String(numCourtsSelect.value) === String(option.value);
            item.className = `w-full px-3 py-2.5 rounded-xl text-left text-xs font-semibold transition-colors flex items-center justify-between cursor-pointer ${
                isSelected 
                    ? 'bg-[#EBF8D8] text-[#063B00] font-bold' 
                    : 'text-slate-700 hover:bg-[#F4FBEA] hover:text-[#063B00]'
            }`;
            item.innerHTML = `
                <span>${option.textContent}</span>
                ${isSelected ? '<i class="fa-solid fa-check text-[#063B00] text-xs"></i>' : ''}
            `;
            item.onclick = () => selectNumCourtsOption(option.value);
            menu.appendChild(item);
        });

        const selected = numCourtsSelect.options[numCourtsSelect.selectedIndex] || numCourtsSelect.options[0];
        label.textContent = selected ? selected.textContent : '1 Court';
    }

    function toggleNumCourtsDropdown() {
        const menu = document.getElementById('numCourtsDropdownMenu');
        const icon = document.getElementById('numCourtsDropdownIcon');
        if (!menu) return;

        // Close other dropdowns
        document.getElementById('venueDropdownMenu')?.classList.add('hidden');
        document.getElementById('venueDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');
        document.getElementById('scoringDropdownMenu')?.classList.add('hidden');
        document.getElementById('scoringDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');

        const isHidden = menu.classList.toggle('hidden');
        if (icon) {
            icon.classList.toggle('fa-chevron-down', isHidden);
            icon.classList.toggle('fa-chevron-up', !isHidden);
        }
    }

    function selectNumCourtsOption(value) {
        const numCourtsSelect = document.getElementById('numCourts');
        const menu = document.getElementById('numCourtsDropdownMenu');
        if (!numCourtsSelect) return;
        numCourtsSelect.value = value;
        renderNumCourtsDropdown();
        renderPlayers();
        menu?.classList.add('hidden');
        document.getElementById('numCourtsDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');
    }

    function renderScoringDropdown() {
        const scoringSelect = document.getElementById('scoringGeneralValue');
        const menu = document.getElementById('scoringDropdownMenu');
        const label = document.getElementById('scoringDropdownLabel');
        if (!scoringSelect || !menu || !label) return;

        menu.innerHTML = '';
        let lastGroup = null;
        Array.from(scoringSelect.options).forEach(option => {
            if (option.dataset.group && option.dataset.group !== lastGroup) {
                lastGroup = option.dataset.group;
                const header = document.createElement('div');
                header.className = 'px-2.5 py-1 mt-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 border-b border-slate-100';
                header.textContent = lastGroup;
                menu.appendChild(header);
            }
            const item = document.createElement('button');
            item.type = 'button';
            const isSelected = String(scoringSelect.value) === String(option.value);
            item.className = `w-full px-3 py-2.5 rounded-xl text-left text-xs font-semibold transition-colors flex items-center justify-between cursor-pointer ${
                isSelected 
                    ? 'bg-[#EBF8D8] text-[#063B00] font-bold' 
                    : 'text-slate-700 hover:bg-[#F4FBEA] hover:text-[#063B00]'
            }`;
            item.innerHTML = `
                <span>${option.textContent}</span>
                ${isSelected ? '<i class="fa-solid fa-check text-[#063B00] text-xs"></i>' : ''}
            `;
            item.onclick = () => selectScoringOption(option.value);
            menu.appendChild(item);
        });

        const selected = scoringSelect.options[scoringSelect.selectedIndex] || scoringSelect.options[0];
        label.textContent = selected ? selected.textContent : 'Standar · 6 Game · Tie-break';
    }

    function toggleScoringDropdown() {
        const menu = document.getElementById('scoringDropdownMenu');
        const icon = document.getElementById('scoringDropdownIcon');
        if (!menu) return;

        // Close other dropdowns
        document.getElementById('numCourtsDropdownMenu')?.classList.add('hidden');
        document.getElementById('numCourtsDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');
        document.getElementById('venueDropdownMenu')?.classList.add('hidden');
        document.getElementById('venueDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');

        const isHidden = menu.classList.toggle('hidden');
        if (icon) {
            icon.classList.toggle('fa-chevron-down', isHidden);
            icon.classList.toggle('fa-chevron-up', !isHidden);
        }
    }

    function selectScoringOption(value) {
        const scoringSelect = document.getElementById('scoringGeneralValue');
        const menu = document.getElementById('scoringDropdownMenu');
        if (!scoringSelect) return;
        scoringSelect.value = value;
        renderScoringDropdown();
        renderPlayers();
        menu?.classList.add('hidden');
        document.getElementById('scoringDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');
    }

    let venueCreateSearchQuery = '';

    function filterCreateVenueListSearch(keyword) {
        venueCreateSearchQuery = (keyword || '').toLowerCase().trim();
        const items = document.querySelectorAll('.venue-create-item-btn');
        let visibleCount = 0;
        items.forEach(item => {
            const text = (item.getAttribute('data-search') || item.textContent || '').toLowerCase();
            if (!venueCreateSearchQuery || text.includes(venueCreateSearchQuery)) {
                item.classList.remove('hidden');
                visibleCount++;
            } else {
                item.classList.add('hidden');
            }
        });

        const emptyMsg = document.getElementById('venueCreateEmptyMsg');
        if (emptyMsg) {
            if (visibleCount === 0) {
                emptyMsg.classList.remove('hidden');
            } else {
                emptyMsg.classList.add('hidden');
            }
        }
    }

    function isCreateCourtAvailable(court) {
        if (!court) return false;
        if (!court.status_ketersediaan) return true;
        return court.status_ketersediaan.toLowerCase() === 'available';
    }

    function isCourtMatchSport(court, sportName) {
        if (!court) return false;
        const courtSport = court.sport ? (court.sport.nama_sport || '') : '';
        if (courtSport && courtSport.toLowerCase() === sportName.toLowerCase()) return true;
        if (court.sport_id) {
            const expectedId = sportName.toLowerCase() === 'padel' ? 1 : 2;
            if (parseInt(court.sport_id) === expectedId) return true;
        }
        return false;
    }

    function renderVenueDropdown() {
        const venueSelect = document.getElementById('venueId');
        const menu = document.getElementById('venueDropdownMenu');
        const label = document.getElementById('venueDropdownLabel');
        if (!venueSelect || !menu || !label) return;

        menu.innerHTML = `
            <div class="p-2 border-b border-slate-100 bg-white/95 backdrop-blur-md shrink-0" onclick="event.stopPropagation()">
                <div class="relative flex items-center">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 text-slate-400 text-xs pointer-events-none z-10"></i>
                    <input
                        type="text"
                        id="venueCreateSearchInput"
                        placeholder="Cari nama venue atau kota..."
                        value="${venueCreateSearchQuery}"
                        onclick="event.stopPropagation()"
                        oninput="filterCreateVenueListSearch(this.value)"
                        style="padding-left: 2.35rem !important;"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl pr-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:border-[#063B00] focus:outline-none transition-colors"
                    >
                </div>
            </div>
            <div id="venueCreateItemsContainer" class="space-y-0.5 p-1.5 max-h-48 overflow-y-auto flex-1"></div>
            <div id="venueCreateEmptyMsg" class="hidden p-3 text-center text-xs text-slate-400 font-medium">Tidak ada venue yang sesuai pencarian</div>
        `;

        const itemsContainer = document.getElementById('venueCreateItemsContainer');

        Array.from(venueSelect.options).forEach(option => {
            if (option.disabled && option.value === '') {
                return;
            }
            const item = document.createElement('button');
            item.type = 'button';
            item.disabled = option.disabled;
            const isSelected = !option.disabled && String(venueSelect.value) === String(option.value);
            item.className = `venue-create-item-btn w-full px-3 py-2.5 rounded-xl text-left text-xs font-semibold transition-colors flex items-center justify-between cursor-pointer ${
                option.disabled
                    ? 'text-slate-400 cursor-not-allowed'
                    : isSelected
                        ? 'bg-[#EBF8D8] text-[#063B00] font-bold'
                        : 'text-slate-700 hover:bg-[#F4FBEA] hover:text-[#063B00]'
            }`;
            item.setAttribute('data-search', option.textContent || '');
            item.innerHTML = `
                <span class="truncate">${option.textContent}</span>
                ${isSelected ? '<i class="fa-solid fa-check text-[#063B00] text-xs shrink-0 ml-2"></i>' : ''}
            `;
            item.title = option.textContent;
            if (!option.disabled) {
                item.onclick = () => selectVenueOption(option.value);
            }
            if (itemsContainer) {
                itemsContainer.appendChild(item);
            }
        });

        if (venueCreateSearchQuery) {
            filterCreateVenueListSearch(venueCreateSearchQuery);
        }

        const selected = venueSelect.options[venueSelect.selectedIndex];
        label.textContent = selected?.value ? selected.textContent : (venueSelect.options[0]?.textContent || 'Pilih venue');
        label.title = label.textContent;
    }

    function toggleVenueDropdown() {
        const menu = document.getElementById('venueDropdownMenu');
        const icon = document.getElementById('venueDropdownIcon');
        if (!menu) return;

        // Close other dropdowns
        document.getElementById('numCourtsDropdownMenu')?.classList.add('hidden');
        document.getElementById('numCourtsDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');
        document.getElementById('scoringDropdownMenu')?.classList.add('hidden');
        document.getElementById('scoringDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');

        const isHidden = menu.classList.toggle('hidden');
        if (icon) {
            icon.classList.toggle('fa-chevron-down', isHidden);
            icon.classList.toggle('fa-chevron-up', !isHidden);
        }

        if (!isHidden) {
            setTimeout(() => {
                const searchInput = document.getElementById('venueCreateSearchInput');
                if (searchInput) searchInput.focus();
            }, 50);
        }
    }

    function selectVenueOption(value) {
        const venueSelect = document.getElementById('venueId');
        const menu = document.getElementById('venueDropdownMenu');
        if (!venueSelect) return;
        venueSelect.value = value;
        onVenueChanged();
        renderVenueDropdown();
        menu?.classList.add('hidden');
        document.getElementById('venueDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');
    }

    function filterVenuesBySport(preserveVenueId = null) {
        const venueSelect = document.getElementById('venueId');
        const badge = document.getElementById('venueSportBadge');
        if (!venueSelect) return;

        if (badge) {
            badge.innerText = `Khusus Lapangan ${selectedSport}`;
        }

        venueSelect.innerHTML = '';

        const matchingVenues = allVenues.filter(venue => {
            if (!venue.courts || !Array.isArray(venue.courts)) return false;
            return venue.courts.some(court => {
                return isCourtMatchSport(court, selectedSport) && isCreateCourtAvailable(court);
            });
        });

        if (matchingVenues.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.disabled = true;
            opt.selected = true;
            opt.textContent = `Tidak ada venue dengan court ${selectedSport} yang tersedia`;
            venueSelect.appendChild(opt);
            updateNumCourts(0);
            renderVenueDropdown();
            return;
        }

        const defaultOpt = document.createElement('option');
        defaultOpt.value = '';
        defaultOpt.disabled = true;
        defaultOpt.selected = true;
        defaultOpt.textContent = `-- Pilih Venue ${selectedSport} --`;
        venueSelect.appendChild(defaultOpt);

        let selectedIndexToSet = 1;
        matchingVenues.forEach((venue, idx) => {
            const availableCourts = venue.courts.filter(court => {
                return isCourtMatchSport(court, selectedSport) && isCreateCourtAvailable(court);
            });

            const opt = document.createElement('option');
            opt.value = venue.venue_id;
            opt.dataset.courtCount = availableCourts.length;
            opt.textContent = `${venue.nama_venue} (${availableCourts.length} Court ${selectedSport} Tersedia)`;
            venueSelect.appendChild(opt);

            if (preserveVenueId && String(venue.venue_id) === String(preserveVenueId)) {
                selectedIndexToSet = idx + 1; // +1 due to defaultOpt
            }
        });

        venueSelect.selectedIndex = selectedIndexToSet;
        onVenueChanged();
        renderVenueDropdown();
    }

    function renderQuickSportDropdown() {
        const sportSelect = document.getElementById('quickVenueSport');
        const menu = document.getElementById('quickSportDropdownMenu');
        const label = document.getElementById('quickSportDropdownLabel');
        if (!sportSelect || !menu || !label) return;

        menu.innerHTML = '';
        Array.from(sportSelect.options).forEach(option => {
            const item = document.createElement('button');
            item.type = 'button';
            const isSelected = String(sportSelect.value) === String(option.value);
            item.className = `w-full px-3 py-2 rounded-lg text-left text-xs font-semibold transition-colors flex items-center justify-between cursor-pointer ${
                isSelected 
                    ? 'bg-[#EBF8D8] text-[#063B00] font-bold' 
                    : 'text-slate-700 hover:bg-[#F4FBEA] hover:text-[#063B00]'
            }`;
            item.innerHTML = `
                <span>${option.textContent}</span>
                ${isSelected ? '<i class="fa-solid fa-check text-[#063B00] text-xs"></i>' : ''}
            `;
            item.onclick = () => selectQuickSportOption(option.value);
            menu.appendChild(item);
        });

        const selected = sportSelect.options[sportSelect.selectedIndex] || sportSelect.options[0];
        label.textContent = selected ? selected.textContent : 'Padel';
    }

    function toggleQuickSportDropdown() {
        const menu = document.getElementById('quickSportDropdownMenu');
        const icon = document.getElementById('quickSportDropdownIcon');
        if (!menu) return;

        document.getElementById('quickCourtCountDropdownMenu')?.classList.add('hidden');
        document.getElementById('quickCourtCountDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');

        const isHidden = menu.classList.toggle('hidden');
        if (icon) {
            icon.classList.toggle('fa-chevron-down', isHidden);
            icon.classList.toggle('fa-chevron-up', !isHidden);
        }
    }

    function selectQuickSportOption(value) {
        const sportSelect = document.getElementById('quickVenueSport');
        const menu = document.getElementById('quickSportDropdownMenu');
        if (!sportSelect) return;
        sportSelect.value = value;
        renderQuickSportDropdown();
        menu?.classList.add('hidden');
        document.getElementById('quickSportDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');
    }

    function renderQuickCourtCountDropdown() {
        const countSelect = document.getElementById('quickVenueCourtCount');
        const menu = document.getElementById('quickCourtCountDropdownMenu');
        const label = document.getElementById('quickCourtCountDropdownLabel');
        if (!countSelect || !menu || !label) return;

        menu.innerHTML = '';
        Array.from(countSelect.options).forEach(option => {
            const item = document.createElement('button');
            item.type = 'button';
            const isSelected = String(countSelect.value) === String(option.value);
            item.className = `w-full px-3 py-2 rounded-lg text-left text-xs font-semibold transition-colors flex items-center justify-between cursor-pointer ${
                isSelected 
                    ? 'bg-[#EBF8D8] text-[#063B00] font-bold' 
                    : 'text-slate-700 hover:bg-[#F4FBEA] hover:text-[#063B00]'
            }`;
            item.innerHTML = `
                <span>${option.textContent}</span>
                ${isSelected ? '<i class="fa-solid fa-check text-[#063B00] text-xs"></i>' : ''}
            `;
            item.onclick = () => selectQuickCourtCountOption(option.value);
            menu.appendChild(item);
        });

        const selected = countSelect.options[countSelect.selectedIndex] || countSelect.options[1] || countSelect.options[0];
        label.textContent = selected ? selected.textContent : '2 Courts';
    }

    function toggleQuickCourtCountDropdown() {
        const menu = document.getElementById('quickCourtCountDropdownMenu');
        const icon = document.getElementById('quickCourtCountDropdownIcon');
        if (!menu) return;

        document.getElementById('quickSportDropdownMenu')?.classList.add('hidden');
        document.getElementById('quickSportDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');

        const isHidden = menu.classList.toggle('hidden');
        if (icon) {
            icon.classList.toggle('fa-chevron-down', isHidden);
            icon.classList.toggle('fa-chevron-up', !isHidden);
        }
    }

    function selectQuickCourtCountOption(value) {
        const countSelect = document.getElementById('quickVenueCourtCount');
        const menu = document.getElementById('quickCourtCountDropdownMenu');
        if (!countSelect) return;
        countSelect.value = value;
        renderQuickCourtCountDropdown();
        menu?.classList.add('hidden');
        document.getElementById('quickCourtCountDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');
    }

    function openQuickAddVenueModal() {
        const modal = document.getElementById('quickAddVenueModal');
        const sportSelect = document.getElementById('quickVenueSport');
        const errDiv = document.getElementById('quickVenueError');
        if (errDiv) errDiv.classList.add('hidden');
        if (sportSelect) sportSelect.value = selectedSport;
        renderQuickSportDropdown();
        renderQuickCourtCountDropdown();
        const nameInput = document.getElementById('quickVenueName');
        if (nameInput) nameInput.value = '';
        const addressInput = document.getElementById('quickVenueAddress');
        if (addressInput) addressInput.value = '';
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => nameInput?.focus(), 50);
        }
    }

    function closeQuickAddVenueModal() {
        const modal = document.getElementById('quickAddVenueModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    async function submitQuickAddVenue(e) {
        e.preventDefault();
        const btn = document.getElementById('btnSubmitQuickVenue');
        const errDiv = document.getElementById('quickVenueError');
        const errText = document.getElementById('quickVenueErrorText');
        const nameInput = document.getElementById('quickVenueName');
        const sportInput = document.getElementById('quickVenueSport');
        const countInput = document.getElementById('quickVenueCourtCount');
        const cityInput = document.getElementById('quickVenueCity');
        const addressInput = document.getElementById('quickVenueAddress');

        const originalBtnHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs"></i> Menyimpan...';
        if (errDiv) errDiv.classList.add('hidden');

        try {
            const res = await fetch("{{ route('venues.quickStore') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                },
                body: JSON.stringify({
                    nama_venue: nameInput.value.trim(),
                    sport: sportInput.value,
                    jumlah_court: parseInt(countInput.value),
                    kota: cityInput.value.trim(),
                    alamat: addressInput.value.trim(),
                })
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Gagal menyimpan venue baru.');
            }

            // Tambahkan ke array allVenues
            allVenues.push(data.venue);

            // Jika sport berbeda dengan yang sedang dipilih, sesuaikan
            if (sportInput.value !== selectedSport) {
                selectedSport = sportInput.value;
                const sportBadge = document.getElementById('selectedSportLabel');
                if (sportBadge) {
                    sportBadge.innerText = selectedSport;
                }
            }

            // Refresh & pilih venue yang baru dibuat
            filterVenuesBySport(data.venue.venue_id);

            closeQuickAddVenueModal();
            if (typeof showToast === 'function') {
                showToast(`Venue "${data.venue.nama_venue}" berhasil dibuat & dipilih!`);
            }
        } catch (err) {
            if (errDiv && errText) {
                errText.textContent = err.message;
                errDiv.classList.remove('hidden');
            } else {
                alert(err.message);
            }
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalBtnHtml;
        }
    }

    function onVenueChanged() {
        const venueSelect = document.getElementById('venueId');
        if (!venueSelect) return;
        const selectedOpt = venueSelect.options[venueSelect.selectedIndex];
        const count = selectedOpt && selectedOpt.dataset.courtCount ? parseInt(selectedOpt.dataset.courtCount) : 1;
        updateNumCourts(count);
    }

    function updateNumCourts(maxAvailable) {
        const numCourtsSelect = document.getElementById('numCourts');
        if (!numCourtsSelect) return;

        numCourtsSelect.innerHTML = '';
        const limit = Math.max(1, Math.min(maxAvailable || 1, 4));

        for (let i = 1; i <= limit; i++) {
            const opt = document.createElement('option');
            opt.value = i;
            opt.textContent = `${i} Court${i > 1 ? 's' : ''}`;
            numCourtsSelect.appendChild(opt);
        }
        numCourtsSelect.value = "1";
        renderNumCourtsDropdown();
    }

    function selectSport(sport) {
        selectedSport = sport;
        // Tenis otomatis memakai skoring standar (0-15-30-40, 6 game, tie-break)
        if (sport === 'Tennis') {
            selectScoringOption('Standard 6');
        }
        document.getElementById('selectedSportLabel').innerText = sport;
        filterVenuesBySport();
        goToStep(2);
    }

    function selectGameType(format, description) {
        selectedGameType = format;
        document.getElementById('configFormatTitle').innerText = format;

        // Tampilkan selector Single/Double hanya untuk Americano (bukan Team Americano, Mexicano, dll)
        const isAmericano = format === 'Americano';
        const jenisSection = document.getElementById('jenisPermainanSection');
        if (jenisSection) {
            jenisSection.style.display = isAmericano ? '' : 'none';
        }
        // Reset ke Double saat format berubah
        if (!isAmericano) {
            jenisPermainan = 'Double';
        }
        setJenisPermainan(jenisPermainan); // sync button state

        goToStep(3);
    }

    function setJenisPermainan(mode) {
        jenisPermainan = mode;
        const btnDouble = document.getElementById('btnJenisDouble');
        const btnSingle = document.getElementById('btnJenisSingle');
        const hint      = document.getElementById('jenisPermainanHint');
        const minHint   = document.getElementById('playerMinHint');
        if (!btnDouble || !btnSingle) return;

        const activeClass   = 'py-3 rounded-xl font-bold text-xs bg-[#063B00] text-white shadow-xs transition-all flex flex-col items-center justify-center gap-0.5';
        const inactiveClass = 'py-3 rounded-xl font-bold text-xs bg-transparent text-slate-600 hover:text-slate-900 transition-all flex flex-col items-center justify-center gap-0.5';

        if (mode === 'Single') {
            btnSingle.className = activeClass;
            btnDouble.className = inactiveClass;
            // Update icon colors
            btnSingle.querySelector('i').className = 'fa-solid fa-person text-[11px] text-[#A8E63A]';
            btnDouble.querySelector('i').className = 'fa-solid fa-people-group text-[11px] text-slate-400';
            if (hint) hint.textContent = 'Single: minimal 2 pemain. Setiap pemain bertanding 1 lawan 1 secara bergantian.';
            if (minHint) minHint.textContent = '*Minimal 2 pemain untuk Americano Single';
        } else {
            jenisPermainan = 'Double';
            btnDouble.className = activeClass;
            btnSingle.className = inactiveClass;
            btnDouble.querySelector('i').className = 'fa-solid fa-people-group text-[11px] text-[#A8E63A]';
            btnSingle.querySelector('i').className = 'fa-solid fa-person text-[11px] text-slate-400';
            if (hint) hint.textContent = 'Double: 4+ pemain dipasangkan 2 vs 2. Single: 2+ pemain bertanding 1 vs 1.';
            if (minHint) minHint.textContent = '*Minimal 4 pemain untuk generate drawing';
        }
        // Re-evaluate button after mode change
        renderPlayers();
    }

    function setRankBy(type) {
        rankBy = type;
        if (type === 'point') {
            document.getElementById('btnRankPoint').className = 'py-2.5 rounded-xl font-bold text-xs bg-[#063B00] text-white shadow-xs transition-all flex items-center justify-center gap-1.5';
            document.getElementById('btnRankWin').className = 'py-2.5 rounded-xl font-bold text-xs bg-transparent text-slate-600 hover:text-slate-900 transition-all flex items-center justify-center gap-1.5';
        } else {
            document.getElementById('btnRankWin').className = 'py-2.5 rounded-xl font-bold text-xs bg-[#063B00] text-white shadow-xs transition-all flex items-center justify-center gap-1.5';
            document.getElementById('btnRankPoint').className = 'py-2.5 rounded-xl font-bold text-xs bg-transparent text-slate-600 hover:text-slate-900 transition-all flex items-center justify-center gap-1.5';
        }
    }

    function goToStep(step) {
        currentStep = step;

        // Hide all steps
        [1, 2, 3, 4].forEach(s => {
            document.getElementById(`step${s}`).classList.add('hidden');
            document.getElementById(`indicator${s}`).className = 'w-2.5 h-2.5 rounded-full bg-slate-200 transition-all';
        });

        // Show current step
        document.getElementById(`step${step}`).classList.remove('hidden');
        document.getElementById(`stepBadge`).innerText = `Langkah ${step} dari 4`;

        for (let i = 1; i <= step; i++) {
            document.getElementById(`indicator${i}`).className = 'w-2.5 h-2.5 rounded-full bg-[#063B00] transition-all';
        }

        // Show/hide back button
        if (step > 1) {
            document.getElementById('backBtn').classList.remove('hidden');
        } else {
            document.getElementById('backBtn').classList.add('hidden');
        }

        if (step === 4) {
            const actName = document.getElementById('activityName').value || `${selectedSport} Mabar`;
            const numCourt = document.getElementById('numCourts').value;
            const scoreVal = document.getElementById('scoringGeneralValue').value;

            const venueSelect = document.getElementById('venueId');
            const rawVenueName = venueSelect.options[venueSelect.selectedIndex]?.text || 'Venue belum dipilih';
            const cleanVenueName = rawVenueName.replace(/\s*\(\d+\s*Court.*?\)/i, '').trim();

            // Tampilkan badge Single/Double jika Americano
            const isAmericano = selectedGameType === 'Americano';
            const modeBadge = isAmericano ? ` • ${jenisPermainan === 'Single' ? 'Single 1v1' : 'Double 2v2'}` : '';

            document.getElementById('summaryGameName').innerText = actName;
            const summaryGameFormat = document.getElementById('summaryGameFormat');
            const summaryText = `${selectedGameType}${modeBadge} • ${numCourt} Court • ${cleanVenueName} • ${scoreVal}`;
            summaryGameFormat.innerText = summaryText;
            summaryGameFormat.title = summaryText;
        }
    }

    function prevStep() {
        if (currentStep > 1) {
            goToStep(currentStep - 1);
        }
    }

    // Player List Management
    function addYourself() {
    @if ($hostPlayer)
        const hostPlayer = {
            player_id: {{ $hostPlayer->player_id }},
            name: @json($hostPlayer->nama),
            gender: @json($hostPlayer->gender ?? 'Male'),
            level: @json($hostPlayer->level ?? 'Intermediate'),
            foto: @json($hostPlayer->foto ?? Auth::user()->foto ?? null),
            type: 'Host'
        };

        addPlayerToList(hostPlayer);
    @elseif(Auth::check())
        const hostPlayer = {
            player_id: null,
            name: @json(Auth::user()->nama ?? 'Host'),
            gender: @json(Auth::user()->gender ?? 'Male'),
            level: 'Intermediate',
            foto: @json(Auth::user()->foto ?? null),
            type: 'Host'
        };

        addPlayerToList(hostPlayer);
    @else
        showToast('Data player untuk akun host belum ditemukan.');
    @endif
    }

    function openAddPlayerModal() {
        const searchInput = document.getElementById('playerSearchInput');
        const manualName = document.getElementById('manualPlayerName');

        // Reset database search
        searchInput.value = '';

        document.getElementById('playerSearchResults').innerHTML = `
            <div class="py-8 text-center">
                <i class="fa-solid fa-magnifying-glass text-slate-300 text-xl mb-2"></i>
                <p class="text-[11px] text-slate-400">
                    Ketik nama player untuk mencari
                </p>
            </div>
        `;

        // Reset manual form
        manualName.value = '';
        document.getElementById('manualPlayerGender').value = 'Male';
        document.getElementById('manualPlayerLevel').value = 'Beginner';

        // Default buka Database
        switchPlayerMode('database');

        // Tampilkan modal
        document.getElementById('addPlayerModal').classList.remove('hidden');
        document.getElementById('addPlayerModal').classList.add('flex');

        setTimeout(() => {
            searchInput.focus();
        }, 100);
    }

    function switchPlayerMode(mode) {
        const databaseMode = document.getElementById('databasePlayerMode');
        const manualMode = document.getElementById('manualPlayerMode');

        const tabDatabase = document.getElementById('tabDatabase');
        const tabManual = document.getElementById('tabManual');

        if (mode === 'database') {

            databaseMode.classList.remove('hidden');
            manualMode.classList.add('hidden');

            tabDatabase.className =
                'py-2.5 rounded-lg text-[11px] font-bold bg-white text-[#063B00] shadow-sm transition-all';

            tabManual.className =
                'py-2.5 rounded-lg text-[11px] font-bold text-slate-500 hover:text-slate-700 transition-all';

            setTimeout(() => {
                document.getElementById('playerSearchInput').focus();
            }, 50);

        } else {

            databaseMode.classList.add('hidden');
            manualMode.classList.remove('hidden');

            tabDatabase.className =
                'py-2.5 rounded-lg text-[11px] font-bold text-slate-500 hover:text-slate-700 transition-all';

            tabManual.className =
                'py-2.5 rounded-lg text-[11px] font-bold bg-white text-[#063B00] shadow-sm transition-all';

            setTimeout(() => {
                document.getElementById('manualPlayerName').focus();
            }, 50);
        }
    }

    function handleManualPlayerSubmit(e) {
        e.preventDefault();

        const name = document.getElementById('manualPlayerName').value.trim();
        const gender = document.getElementById('manualPlayerGender').value;
        const level = document.getElementById('manualPlayerLevel').value;

        if (!name) {
            showToast('Nama player wajib diisi.');
            return;
        }

        // Cek nama yang sama
        const alreadyAdded = players.some(
            p => p.name.trim().toLowerCase() === name.toLowerCase()
        );

        if (alreadyAdded) {
            showToast(`${name} sudah berada di daftar pemain.`);
            return;
        }

        const manualPlayer = {
            player_id: null,
            name: name,
            gender: gender,
            level: level,
            foto: null,
            type: 'Guest'
        };

        players.push(manualPlayer);

        closeAddPlayerModal();
        renderPlayers();

        showToast(`${name} berhasil ditambahkan sebagai Guest!`);
    }

    function addPlayerToList(player) {
        const alreadyAdded = players.some(
            p => Number(p.player_id) === Number(player.player_id)
        );

        if (alreadyAdded) {
            showToast(`${player.name} sudah berada di daftar pemain.`);
            return;
        }

        players.push(player);

        renderPlayers();
        showToast(`${player.name} berhasil ditambahkan!`);
    }

    function closeAddPlayerModal() {
        document.getElementById('addPlayerModal').classList.add('hidden');
        document.getElementById('addPlayerModal').classList.remove('flex');
    }

    let playerSearchTimeout = null;

    function searchPlayers() {
        const searchInput = document.getElementById('playerSearchInput');
        const resultsContainer = document.getElementById('playerSearchResults');

        const search = searchInput.value.trim();

        clearTimeout(playerSearchTimeout);

        if (search.length < 2) {
            resultsContainer.innerHTML = `
                <div class="py-8 text-center">
                    <i class="fa-solid fa-magnifying-glass text-slate-300 text-xl mb-2"></i>
                    <p class="text-[11px] text-slate-400">
                        Ketik minimal 2 karakter
                    </p>
                </div>
            `;
            return;
        }

        resultsContainer.innerHTML = `
            <div class="py-8 text-center">
                <i class="fa-solid fa-spinner fa-spin text-[#063B00] text-lg"></i>
                <p class="text-[11px] text-slate-400 mt-2">
                    Mencari player...
                </p>
            </div>
        `;

        playerSearchTimeout = setTimeout(() => {
            fetch(`{{ route('games.players.search') }}?search=${encodeURIComponent(search)}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Gagal mengambil data player');
                    }

                    return response.json();
                })
                .then(data => {
                    renderPlayerSearchResults(data);
                })
                .catch(error => {
                    console.error(error);

                    resultsContainer.innerHTML = `
                        <div class="py-8 text-center">
                            <i class="fa-solid fa-circle-exclamation text-rose-400 text-lg"></i>
                            <p class="text-[11px] text-slate-400 mt-2">
                                Gagal mencari player
                            </p>
                        </div>
                    `;
                });
        }, 300);
    }

    function renderPlayerSearchResults(data) {
        const container = document.getElementById('playerSearchResults');

        if (!data.length) {
            container.innerHTML = `
                <div class="py-8 text-center">
                    <i class="fa-solid fa-user-slash text-slate-300 text-xl mb-2"></i>
                    <p class="text-[11px] text-slate-400">
                        Player tidak ditemukan
                    </p>
                </div>
            `;
            return;
        }

        container.innerHTML = data.map(player => {
            const alreadyAdded = players.some(
                p => Number(p.player_id) === Number(player.player_id)
            );
            const initial = (player.nama || 'P').charAt(0).toUpperCase();
            const avatarHtml = player.foto
                ? `<img src="${escapeHtml(player.foto)}" alt="${escapeHtml(player.nama)}" class="w-9 h-9 rounded-full object-cover border border-slate-200 shrink-0" onerror="this.outerHTML='<div class=\\'w-9 h-9 rounded-full bg-[#EBF8D8] text-[#063B00] flex items-center justify-center font-bold text-xs shrink-0\\'>${escapeHtml(initial)}</div>'">`
                : `<div class="w-9 h-9 rounded-full bg-[#EBF8D8] text-[#063B00] flex items-center justify-center font-bold text-xs shrink-0">${escapeHtml(initial)}</div>`;

            return `
                <button
                    type="button"
                    onclick="selectDatabasePlayer(${player.player_id}, ${JSON.stringify(player).replace(/"/g, '&quot;')})"
                    ${alreadyAdded ? 'disabled' : ''}
                    class="w-full p-3 rounded-xl border border-slate-200 bg-white text-left flex items-center justify-between transition-all
                        ${alreadyAdded
                            ? 'opacity-50 cursor-not-allowed'
                            : 'hover:border-[#063B00] hover:bg-[#EBF8D8]/30'
                        }"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        ${avatarHtml}

                        <div class="min-w-0">
                            <p class="font-bold text-xs text-slate-900 truncate">
                                ${escapeHtml(player.nama)}
                            </p>

                            <p class="text-[10px] text-slate-400">
                                ${escapeHtml(player.gender || '-')}
                                •
                                ${escapeHtml(player.level || 'No Level')}
                            </p>
                        </div>
                    </div>

                    <div class="shrink-0 ml-2">
                        ${
                            alreadyAdded
                            ? `<span class="text-[9px] font-bold text-slate-400">SUDAH DITAMBAHKAN</span>`
                            : `<i class="fa-solid fa-plus text-xs text-[#063B00]"></i>`
                        }
                    </div>
                </button>
            `;
        }).join('');
    }

    function selectDatabasePlayer(playerId, player) {
        addPlayerToList({
            player_id: player.player_id,
            name: player.nama,
            gender: player.gender || 'Male',
            level: player.level || 'Intermediate',
            foto: player.foto || null,
            type: 'Member'
        });

        closeAddPlayerModal();
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function removePlayer(idx) {
        players.splice(idx, 1);
        renderPlayers();
        showToast('Pemain dihapus dari daftar.');
    }

    function renderPlayers() {
        const container = document.getElementById('playersContainer');
        const countSpan = document.getElementById('playerCount');
        const startBtn = document.getElementById('btnStartDrawing');
        
        countSpan.innerText = players.length;

        if (players.length === 0) {
            container.innerHTML = `
                <div id="emptyPlayersState" class="py-8 text-center space-y-3">
                    <div class="w-16 h-16 mx-auto rounded-full bg-orange-50 border border-orange-100 flex items-center justify-center text-orange-400 text-2xl shadow-xs">
                        <i class="fa-solid fa-box-open"></i>
                    </div>
                    <div class="space-y-1">
                        <h4 class="text-xs font-bold text-slate-800">Great moments are meant to be shared.</h4>
                        <p class="text-[11px] text-slate-400" id="emptyStateHint">Tambahkan minimal 4 pemain untuk memulai pengacakan drawing tim.</p>
                    </div>
                </div>
            `;
            startBtn.disabled = true;
            startBtn.className = 'w-full py-3.5 rounded-xl bg-slate-200 text-slate-400 font-black text-xs shadow-none cursor-not-allowed transition-all flex items-center justify-center gap-2';
            return;
        }

        let html = '';
        players.forEach((p, idx) => {
            const badgeClass = p.level === 'Advanced' ? 'bg-orange-50 text-orange-800 border-orange-200' :
                               p.level === 'Intermediate' ? 'bg-indigo-50 text-indigo-800 border-indigo-200' :
                               p.level === 'Beginner' ? 'bg-[#EBF8D8] text-[#063B00] border-[#063B00]/25' :
                               'bg-sky-50 text-sky-800 border-sky-200';

            const initial = (p.name || 'P').charAt(0).toUpperCase();
            const avatarHtml = p.foto
                ? `<img src="${escapeHtml(p.foto)}" alt="${escapeHtml(p.name)}" class="w-8 h-8 rounded-full object-cover border border-slate-200 shadow-2xs shrink-0" onerror="this.outerHTML='<div class=\\'w-8 h-8 rounded-full bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-xs shrink-0\\'>${escapeHtml(initial)}</div>'">`
                : `<div class="w-8 h-8 rounded-full ${p.type === 'Host' ? 'bg-[#063B00] text-white' : (p.type === 'Member' ? 'bg-[#EBF8D8] text-[#063B00]' : 'bg-slate-100 text-slate-600')} flex items-center justify-center font-bold text-xs shrink-0 shadow-2xs">${escapeHtml(initial)}</div>`;

            html += `
                <div class="p-3 bg-white rounded-xl border border-slate-200/80 flex items-center justify-between shadow-2xs text-xs">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-6 h-6 rounded-full bg-slate-100 flex items-center justify-center text-[10px] font-bold text-slate-600 shrink-0">${idx + 1}</span>
                        ${avatarHtml}
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 truncate">${escapeHtml(p.name)}</p>
                            <p class="text-[10px] text-slate-400 truncate">${escapeHtml(p.gender)} • <span class="font-semibold text-slate-600">${escapeHtml(p.type)}</span></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border ${badgeClass}">${escapeHtml(p.level)}</span>
                        <button type="button" onclick="removePlayer(${idx})" class="text-slate-400 hover:text-rose-600 p-1 text-xs cursor-pointer transition-colors" title="Hapus Pemain">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;

        const scoringSystem = document.getElementById('scoringGeneralValue')?.value || 'Standard 6';
        const isFirstTo = scoringSystem.toLowerCase().startsWith('first to');
        const numCourts = parseInt(document.getElementById('numCourts')?.value) || 1;
        const isTeamAmericano = selectedGameType && selectedGameType.toLowerCase().includes('team');
        const isAmericanoSingle = selectedGameType === 'Americano' && jenisPermainan === 'Single';
        const minPlayers = isAmericanoSingle ? 2 : 4;
        const isOddPlayers = (players.length % 2 !== 0);

        // Update empty state hint
        const emptyHint = document.getElementById('emptyStateHint');
        if (emptyHint) {
            if (isAmericanoSingle) {
                emptyHint.textContent = 'Tambahkan minimal 2 pemain untuk Americano Single (1 vs 1).';
            } else {
                emptyHint.textContent = 'Tambahkan minimal 4 pemain untuk memulai pengacakan drawing tim.';
            }
        }

        if (players.length < minPlayers) {
            startBtn.disabled = true;
            startBtn.className = 'w-full py-3.5 rounded-xl bg-slate-200 text-slate-400 font-black text-xs shadow-none cursor-not-allowed transition-all flex items-center justify-center gap-2';
            startBtn.innerHTML = `<i class="fa-solid fa-users"></i> Tambahkan Minimal ${minPlayers} Pemain${isAmericanoSingle ? ' (Single 1v1)' : ''}`;
        } else if (isTeamAmericano && isOddPlayers) {
            startBtn.disabled = true;
            startBtn.className = 'w-full py-3.5 rounded-xl bg-amber-100 text-amber-800 border border-amber-300 font-bold text-xs shadow-none cursor-not-allowed transition-all flex items-center justify-center gap-2';
            startBtn.innerHTML = `<i class="fa-solid fa-triangle-exclamation text-amber-600"></i> Team Americano Butuh Pemain Genap (${players.length} Pemain - Tambah 1 Lagi)`;
        } else {
            startBtn.disabled = false;
            startBtn.className = 'w-full py-3.5 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white font-black text-xs shadow-md transition-all hover:scale-[1.01] active:scale-95 cursor-pointer flex items-center justify-center gap-2';
            const modeLabel = isAmericanoSingle ? ' (Single 1v1)' : (selectedGameType === 'Americano' ? ' (Double 2v2)' : '');
            startBtn.innerHTML = `<i class="fa-solid fa-shuffle"></i> 🎲 Generate Drawing &amp; Start Game${modeLabel}`;
        }
    }

    async function startDrawingAction() {
        const scoringSystem = document.getElementById('scoringGeneralValue')?.value || 'Standard 6';
        const isFirstTo = scoringSystem.toLowerCase().startsWith('first to');
        const numCourts = parseInt(document.getElementById('numCourts')?.value) || 1;
        const isAmericanoSingle = selectedGameType === 'Americano' && jenisPermainan === 'Single';
        const minPlayers = isAmericanoSingle ? 2 : 4;

        if (players.length < minPlayers) {
            showToast(`Minimal ${minPlayers} pemain untuk ${isAmericanoSingle ? 'Americano Single' : 'generate drawing'}.`);
            return;
        }

        const isTeamAmericano = selectedGameType && selectedGameType.toLowerCase().includes('team');
        if (isTeamAmericano && players.length % 2 !== 0) {
            showToast('Jumlah pemain Team Americano harus genap (4, 6, 8, dst) karena setiap tim terdiri dari 2 orang pasangan tetap.');
            return;
        }

        const venueSelect = document.getElementById('venueId');
        if (!venueSelect || !venueSelect.value) {
            showToast('Silakan pilih venue terlebih dahulu.');
            goToStep(3);
            return;
        }

        const button = document.getElementById('btnStartDrawing');

        // Cegah double / multiple click
        if (button.disabled) {
            return;
        }

        button.disabled = true;
        button.classList.remove(
            'bg-[#063B00]',
            'hover:bg-[#042a00]',
            'text-white',
            'cursor-pointer'
        );
        button.classList.add(
            'bg-slate-400',
            'text-white',
            'cursor-wait'
        );

        button.innerHTML = `
            <i class="fa-solid fa-spinner fa-spin"></i>
            Creating Game & Drawing...
        `;

        const data = {
            _token: '{{ csrf_token() }}',
            nama_session: document.getElementById('activityName').value || `${selectedSport} Mabar`,
            sport: selectedSport,
            format: selectedGameType,
            num_courts: parseInt(document.getElementById('numCourts').value) || 1,
            venue_id: parseInt(venueSelect.value),
            scoring_system: document.getElementById('scoringGeneralValue').value,
            rank_by: rankBy,
            // jenis_permainan: dikirim hanya untuk Americano; format lain tidak menggunakannya
            jenis_permainan: selectedGameType === 'Americano' ? jenisPermainan : 'Double',
            players: players
        };

        try {
            const response = await fetch('{{ route('games.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Gagal membuat game.');
            }

            if (result.redirect) {
                window.location.href = result.redirect;
            } else {
                window.location.href = '{{ route('games.index') }}';
            }
        } catch (error) {
            console.error(error);

            // Aktifkan kembali tombol kalau request gagal
            button.disabled = false;
            button.classList.remove(
                'bg-slate-400',
                'text-white',
                'cursor-wait'
            );
            button.classList.add(
                'bg-[#063B00]',
                'hover:bg-[#042a00]',
                'text-white',
                'cursor-pointer'
            );

            button.innerHTML = `
                <i class="fa-solid fa-shuffle"></i>
                🎲 Generate Drawing & Start Game
            `;

            showToast(error.message || 'Gagal membuat game. Silakan periksa kembali data venue atau pemain.');
        }
    }

    function renderManualSelectDropdown(selectId, menuId, labelId) {
        const select = document.getElementById(selectId);
        const menu = document.getElementById(menuId);
        const label = document.getElementById(labelId);
        if (!select || !menu || !label) return;

        menu.innerHTML = '';
        Array.from(select.options).forEach(opt => {
            const btn = document.createElement('button');
            btn.type = 'button';
            const isSelected = String(select.value) === String(opt.value);
            btn.className = `w-full px-2.5 py-1.5 rounded-lg text-left text-xs font-semibold transition-colors flex items-center justify-between cursor-pointer ${
                isSelected
                    ? 'bg-[#EBF8D8] text-[#063B00] font-bold'
                    : 'text-slate-700 hover:bg-[#F4FBEA] hover:text-[#063B00]'
            }`;
            btn.innerHTML = `
                <span class="truncate">${opt.textContent.trim()}</span>
                ${isSelected ? '<i class="fa-solid fa-check text-[#063B00] text-[10px] shrink-0 ml-1"></i>' : ''}
            `;
            btn.onclick = (e) => {
                e.stopPropagation();
                select.value = opt.value;
                label.textContent = opt.textContent.trim();
                renderManualSelectDropdown(selectId, menuId, labelId);
                menu.classList.add('hidden');
                const arrow = document.getElementById(menuId.replace('Menu', 'Arrow'));
                if (arrow) arrow.classList.remove('rotate-180');
            };
            menu.appendChild(btn);
        });

        const activeOpt = select.options[select.selectedIndex] || select.options[0];
        if (activeOpt) {
            label.textContent = activeOpt.textContent.trim();
        }
    }

    function toggleManualDropdown(menuId, arrowId) {
        const menu = document.getElementById(menuId);
        const arrow = document.getElementById(arrowId);
        if (!menu) return;

        const isHidden = menu.classList.toggle('hidden');
        if (arrow) {
            arrow.classList.toggle('rotate-180', !isHidden);
        }
    }

    // Inisialisasi awal custom dropdowns & outside click handler
    document.addEventListener('DOMContentLoaded', () => {
        filterVenuesBySport();
        renderNumCourtsDropdown();
        renderScoringDropdown();
        renderManualSelectDropdown('manualPlayerGender', 'manualGenderMenu', 'manualGenderLabel');
        renderManualSelectDropdown('manualPlayerLevel', 'manualLevelMenu', 'manualLevelLabel');

        document.addEventListener('click', (e) => {
            if (!e.target.closest('#numCourtsDropdownContainer')) {
                document.getElementById('numCourtsDropdownMenu')?.classList.add('hidden');
                document.getElementById('numCourtsDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');
            }
            if (!e.target.closest('#venueDropdownContainer')) {
                document.getElementById('venueDropdownMenu')?.classList.add('hidden');
                document.getElementById('venueDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');
            }
            if (!e.target.closest('#scoringDropdownContainer')) {
                document.getElementById('scoringDropdownMenu')?.classList.add('hidden');
                document.getElementById('scoringDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');
            }
            if (!e.target.closest('#quickSportDropdownContainer')) {
                document.getElementById('quickSportDropdownMenu')?.classList.add('hidden');
                document.getElementById('quickSportDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');
            }
            if (!e.target.closest('#quickCourtCountDropdownContainer')) {
                document.getElementById('quickCourtCountDropdownMenu')?.classList.add('hidden');
                document.getElementById('quickCourtCountDropdownIcon')?.classList.replace('fa-chevron-up', 'fa-chevron-down');
            }
            if (!e.target.closest('#manualGenderContainer')) {
                document.getElementById('manualGenderMenu')?.classList.add('hidden');
                document.getElementById('manualGenderArrow')?.classList.remove('rotate-180');
            }
            if (!e.target.closest('#manualLevelContainer')) {
                document.getElementById('manualLevelMenu')?.classList.add('hidden');
                document.getElementById('manualLevelArrow')?.classList.remove('rotate-180');
            }
        });
    });
</script>
@endpush
@endsection
