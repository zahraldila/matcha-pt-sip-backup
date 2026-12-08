@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

    <!-- Flash Messages -->
    {{-- Error 'jam' sudah ditampilkan di widget booking. --}}
    @unless($errors->has('jam'))
        @include('bookings.partials.flash')
    @endunless

    <div class="border-b border-slate-200 pb-4">
        <a href="{{ route('venues.index') }}" class="text-xs text-slate-500 hover:text-slate-800 inline-flex items-center gap-1.5 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Semua Venue
        </a>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="min-w-0 max-w-full">
                <h1 class="text-2xl font-bold text-[#050608] break-all break-words line-clamp-2 max-w-full" title="{{ $venue['name'] }}">
                    {{ $venue['name'] }}
                </h1>
                <p class="text-xs text-slate-500 mt-0.5 flex items-center gap-1.5 flex-wrap">
                    <i class="fa-solid fa-location-dot text-slate-400"></i> {{ $venue['address'] }}
                    @if(!empty($venue['city']))
                        <span class="text-slate-300">•</span> <span class="font-medium text-slate-600">{{ $venue['city'] }}</span>
                    @endif
                    @if(!empty($venue['google_maps_url']))
                        <a href="{{ $venue['google_maps_url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[#063B00] hover:underline font-bold ml-1">
                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> Buka Google Maps
                        </a>
                    @endif
                </p>
            </div>

            @auth
                <div class="flex items-center gap-2.5 flex-wrap">
                    @if(!empty($venue['is_mine']))
                        <a href="{{ route('venues.edit', $venue['id']) }}" class="px-4 py-2 rounded-xl bg-white border border-slate-200 hover:border-[#063B00] text-slate-800 hover:text-[#063B00] font-bold text-xs shadow-2xs transition-all inline-flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-pen-to-square text-[#063B00]"></i> Edit Venue
                        </a>
                        <button type="button" onclick="openDeleteVenueModal()" class="px-3.5 py-2 rounded-xl bg-rose-50 border border-rose-200 hover:bg-rose-100 text-rose-700 font-bold text-xs shadow-2xs transition-all inline-flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-trash-can text-rose-600"></i> Hapus / Nonaktifkan
                        </button>
                    @endif

                    @if(Auth::user()->is_host)
                        <a href="{{ route('games.create', ['venue_id' => $venue['venue_id'] ?? $venue['id'] ?? null]) }}" class="px-4 py-2 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white font-semibold text-xs shadow-xs transition-all hover:scale-[1.01] inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-plus text-[10px]"></i> Buat Game Manual di Sini
                        </a>
                    @elseif(Auth::user()->role !== 'venue_owner' && !Auth::user()->isAdmin())
                        <a href="{{ route('player.profile', ['notice' => 'host_required']) }}" class="px-4 py-2 rounded-xl bg-[#EBF8D8] border border-[#063B00]/25 hover:bg-[#A8E63A]/30 text-[#063B00] font-semibold text-xs shadow-2xs transition-all hover:scale-[1.01] inline-flex items-center gap-1.5" title="Aktifkan Mode Host untuk Membuat Mabar">
                            <i class="fa-solid fa-bolt text-[10px]"></i> Jadi Host untuk Buat Mabar
                        </a>
                    @endif
                </div>
            @endauth
        </div>
    </div>

    <!-- Venue Hero Image & Interactive Gallery -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            @php
                $galleryPhotos = !empty($venue['gallery']) ? $venue['gallery'] : (!empty($venue['image']) ? [$venue['image']] : []);
            @endphp

            <div class="space-y-3">
                <!-- Main Featured Photo View -->
                <div class="relative h-64 sm:h-84 rounded-2xl overflow-hidden border border-slate-200 shadow-sm bg-slate-900 group">
                    @if(!empty($venue['image']))
                        <img id="mainVenuePhoto" src="{{ $venue['image'] }}" alt="{{ $venue['name'] }}" class="w-full h-full object-cover transition-all duration-300" onerror="this.classList.add('hidden'); document.getElementById('venuePhotoPlaceholder')?.classList.remove('hidden');">
                    @endif

                    <div id="venuePhotoPlaceholder" class="{{ !empty($venue['image']) ? 'hidden ' : '' }}w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-slate-900 via-slate-800 to-[#063B00]/40 text-slate-400 p-6 text-center space-y-3">
                        <div class="w-16 h-16 rounded-2xl bg-white/10 backdrop-blur-md flex items-center justify-center text-[#A8E63A] text-2xl border border-white/10 shadow-inner">
                            <i class="fa-solid fa-building-flag"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-white break-all break-words line-clamp-2 max-w-md px-4 mx-auto">{{ $venue['name'] }}</h4>
                            <p class="text-xs text-slate-400 mt-1">Belum ada foto venue yang diunggah</p>
                        </div>
                    </div>
                    
                    @if(!empty($venue['sport']))
                        <div class="absolute top-4 left-4 z-10">
                            <x-badge :type="strtolower($venue['sport']) === 'tennis' ? 'tennis' : (strtolower($venue['sport']) === 'padel' ? 'padel' : 'multi')">
                                {{ $venue['sport'] }}
                            </x-badge>
                        </div>
                    @endif

                    @if(count($galleryPhotos) > 1)
                        <div class="absolute bottom-3 right-3 bg-black/60 backdrop-blur-md text-white px-3 py-1 rounded-xl text-xs font-semibold flex items-center gap-1.5 shadow-sm">
                            <i class="fa-solid fa-camera text-[#A8E63A] text-[11px]"></i>
                            <span>{{ count($galleryPhotos) }} Foto Suasana</span>
                        </div>
                    @endif

                    @if(auth()->check() && !empty($venue['is_mine']))
                        <button type="button" onclick="openPhotoModal()" class="absolute top-4 right-4 z-10 px-3 py-1.5 rounded-xl bg-black/60 hover:bg-black/80 text-white font-bold text-xs backdrop-blur-md border border-white/20 flex items-center gap-1.5 shadow-sm transition-all cursor-pointer">
                            <i class="fa-solid fa-camera-rotate text-[#A8E63A] text-[11px]"></i> Kelola Foto
                        </button>
                    @endif
                </div>

                <!-- Google Maps Style Gallery Thumbnails (if > 1 photo) -->
                @if(count($galleryPhotos) > 1)
                    <div class="flex items-center gap-2.5 overflow-x-auto pb-1 scrollbar-thin">
                        @foreach($galleryPhotos as $idx => $photoUrl)
                            <button
                                type="button"
                                onclick="document.getElementById('mainVenuePhoto').src = @js($photoUrl); document.getElementById('mainVenuePhoto')?.classList.remove('hidden'); document.getElementById('venuePhotoPlaceholder')?.classList.add('hidden'); document.querySelectorAll('.venue-thumb').forEach(el => el.classList.remove('ring-2', 'ring-[#063B00]', 'opacity-100')); this.classList.add('ring-2', 'ring-[#063B00]', 'opacity-100');"
                                class="venue-thumb relative h-16 w-24 sm:h-20 sm:w-28 shrink-0 rounded-xl overflow-hidden border border-slate-200 transition-all cursor-pointer hover:opacity-100 {{ $idx === 0 ? 'ring-2 ring-[#063B00] opacity-100' : 'opacity-70 hover:scale-105' }}"
                            >
                                <img src="{{ $photoUrl }}" alt="Foto {{ $idx + 1 }}" loading="lazy" decoding="async" class="w-full h-full object-cover" onerror="this.closest('.venue-thumb').style.display='none'">
                                @if($idx === 0)
                                    <span class="absolute bottom-1 left-1 bg-[#063B00] text-white text-[8px] font-bold px-1.5 py-0.5 rounded shadow-xs">
                                        Cover
                                    </span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Court List & Status -->
            <div class="clean-card rounded-xl p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">
                            Daftar Lapangan / Court
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Daftar court aktif dan jenis arena lapangan.</p>
                    </div>

                    @if(auth()->check() && !empty($venue['is_mine']) && !Auth::user()->isAdmin())
                        <a href="{{ route('venues.courts.create', $venue['id']) }}" class="px-3 py-1.5 rounded-lg bg-[#EBF8D8] hover:bg-[#d8f3b8] text-[#063B00] font-bold text-xs inline-flex items-center gap-1.5 border border-[#063B00]/20 transition-all">
                            <i class="fa-solid fa-plus text-[10px]"></i>
                            Tambah Court
                        </a>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @forelse($venue['courts'] as $court)
                        <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 space-y-2 hover:border-[#063B00]/40 transition-all group relative">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="font-bold text-xs text-slate-900 break-words line-clamp-1 max-w-[160px] sm:max-w-[200px]" title="{{ $court['name'] }}">{{ $court['name'] }}</span>
                                    @if(!empty($court['sport']))
                                        <span class="text-[9px] px-2 py-0.5 rounded-full font-bold {{ strtolower($court['sport']) === 'tennis' ? 'bg-[#A8E63A]/25 text-[#050608] border border-[#7FAF25]/35' : 'bg-[#7FAF25]/20 text-[#050608] border border-[#7FAF25]/35' }}">
                                            {{ $court['sport'] }}
                                        </span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[10px] px-2 py-0.5 rounded font-semibold {{ $court['status'] === 'Available' ? 'bg-[#EBF8D8] text-[#063B00] border border-[#063B00]/25' : ($court['status'] === 'Maintenance' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-rose-50 text-rose-800 border border-rose-200') }}">
                                        {{ $court['status'] }}
                                    </span>
                                    @if(auth()->check() && !empty($venue['is_mine']) && !empty($court['id']) && !Auth::user()->isAdmin())
                                        <div class="flex items-center gap-0.5">
                                            <button
                                                type="button"
                                                onclick="openEditCourtModal({{ json_encode($court) }})"
                                                class="p-1 rounded-md text-slate-400 hover:text-[#063B00] hover:bg-[#EBF8D8] transition-colors cursor-pointer"
                                                title="Edit Lapangan"
                                            >
                                                <i class="fa-solid fa-pen text-[11px]"></i>
                                            </button>

                                            <button
                                                type="button"
                                                onclick="openDeleteCourtModal('{{ $court['id'] }}', '{{ addslashes($court['name']) }}')"
                                                class="p-1 rounded-md text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                                title="Hapus Lapangan"
                                            >
                                                <i class="fa-solid fa-trash-can text-[11px]"></i>
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <div class="text-xs text-slate-500 flex items-center justify-between gap-2">
                                <span>Tipe: <strong class="text-slate-700">{{ $court['type'] }}</strong></span>
                                @if(!empty($court['harga_per_jam']))
                                    <span class="text-[#063B00] font-bold text-xs">
                                        Rp {{ number_format($court['harga_per_jam']) }}<span class="text-[10px] font-normal text-slate-500">/jam</span>
                                    </span>
                                @else
                                    <span class="text-[#063B00] text-[11px] font-semibold">Siap Pakai</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="sm:col-span-2 text-center py-6 text-slate-400 text-xs bg-slate-50 rounded-xl border border-dashed border-slate-200">
                            Belum ada court yang terdaftar untuk venue ini.
                        </div>
                    @endforelse
                </div>
            </div>

            @php $bookableCourts = collect($venue['courts'])->where('status', 'Available')->values(); @endphp
            @if($bookableCourts->isNotEmpty())
                @include('bookings.partials.booking-widget', ['courts' => $bookableCourts])
            @endif
        </div>

        <!-- Sidebar: Hours & Availability Logic -->
        <div class="space-y-6">
            <!-- Operating Hours & Unavailability Rules -->
            <div class="clean-card rounded-xl p-5 space-y-4">
                <h3 class="text-sm font-bold text-slate-900">
                    Jam Operasi & Availability
                </h3>

                <div class="space-y-2.5 text-xs">
                    <div class="bg-slate-50 p-3 rounded-lg border border-slate-200">
                        <span class="text-slate-500 block mb-0.5">Jam Operasional Reguler:</span>
                        <strong class="text-slate-900 text-sm block">{{ str_contains($venue['operating_hours'], 'WIB') ? $venue['operating_hours'] : $venue['operating_hours'] . ' WIB' }}</strong>
                    </div>

                    <div class="bg-amber-50 p-3 rounded-lg border border-amber-200 text-amber-900 space-y-1">
                        <span class="font-semibold block flex items-center gap-1.5 text-xs">
                            <i class="fa-solid fa-circle-exclamation text-amber-600"></i> Catatan Khusus & Ketentuan Operasional:
                        </span>
                        <p class="text-[11px] leading-relaxed text-amber-800">{{ $venue['catatan'] ?? $venue['unavailability_note'] ?? 'Sesuai jadwal ketersediaan lapangan reguler.' }}</p>
                    </div>
                </div>

                <!-- PIC / Contact Info -->
                <div class="pt-3 border-t border-slate-100 space-y-1 text-xs">
                    <span class="text-slate-500 block">PIC / Pengelola:</span>
                    <p class="text-slate-900 font-semibold">{{ $venue['pic_name'] }}</p>
                    <p class="text-[#063B00] font-bold">{{ $venue['pic_phone'] }}</p>
                </div>

                @if(!empty($venue['tipe_arena']) || !empty($venue['jenis_permukaan']))
                    <!-- Tipe Arena & Jenis Permukaan -->
                    <div class="pt-3 border-t border-slate-100 space-y-2 text-xs">
                        @if(!empty($venue['tipe_arena']))
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Tipe Arena:</span>
                                <span class="font-semibold text-slate-800">{{ $venue['tipe_arena'] }}</span>
                            </div>
                        @endif
                        @if(!empty($venue['jenis_permukaan']))
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Jenis Permukaan:</span>
                                <span class="font-semibold text-slate-800">{{ $venue['jenis_permukaan'] }}</span>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Facilities Structured Card -->
            <div class="clean-card rounded-xl p-5 space-y-3">
                <h3 class="text-sm font-bold text-slate-900">
                    Fasilitas Venue
                </h3>

                <ul class="space-y-1.5 text-xs text-slate-600">
                    @forelse($venue['facilities'] as $facility)
                        <li class="flex items-center gap-2">
                            <i class="fa-solid fa-check text-[#063B00] text-xs"></i>
                            <span>{{ $facility }}</span>
                        </li>
                    @empty
                        <li class="text-slate-400 text-xs italic py-1">
                            Belum ada informasi fasilitas untuk venue ini.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- MODAL KELOLA / EDIT FOTO VENUE -->
@if(auth()->check() && !empty($venue['is_mine']))
    @php
        $rawPhotosList = $venue['raw_photos'] ?? $venue['gallery'] ?? [];
    @endphp
    <div id="photoModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-2xl w-full shadow-2xl space-y-6 my-8 animate-in fade-in zoom-in duration-200 border border-slate-100">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-[#063B00] flex items-center justify-center text-base border border-emerald-100">
                        <i class="fa-solid fa-images"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-black text-slate-900">Kelola Galeri Foto Venue</h3>
                        <p class="text-xs text-slate-500">Tambah foto baru atau hapus foto lama dari galeri.</p>
                    </div>
                </div>
                <button type="button" onclick="closePhotoModal()" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center text-xs transition-colors cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form action="{{ route('venues.photos.update', $venue['id']) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <!-- Foto yang Sudah Ada -->
                <div class="space-y-2.5">
                    <label class="block font-bold text-xs text-slate-700">
                        Foto Saat Ini (<span id="existingPhotosCount">{{ count($rawPhotosList) }}</span> Foto)
                    </label>
                    <div id="existingPhotosGrid" class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach($rawPhotosList as $pIdx => $rawPhoto)
                            @php
                                $photoDisplay = str_starts_with($rawPhoto, 'http') ? $rawPhoto : asset($rawPhoto);
                            @endphp
                            <div class="existing-photo-item relative group rounded-2xl overflow-hidden border border-slate-200 aspect-video bg-slate-900 shadow-2xs">
                                <img src="{{ $photoDisplay }}" alt="Foto {{ $pIdx + 1 }}" class="w-full h-full object-cover" onerror="this.closest('.existing-photo-item').style.display='none'">
                                
                                <input type="hidden" name="existing_photos[]" value="{{ $rawPhoto }}" class="existing-photo-input">

                                @if($pIdx === 0)
                                    <span class="absolute top-2 left-2 bg-[#063B00] text-white text-[9px] font-bold px-2 py-0.5 rounded-md shadow-xs">
                                        Cover
                                    </span>
                                @endif

                                <button
                                    type="button"
                                    onclick="removeExistingPhoto(this)"
                                    class="absolute top-2 right-2 w-7 h-7 rounded-xl bg-rose-600 hover:bg-rose-700 text-white flex items-center justify-center text-xs shadow-md transition-all cursor-pointer"
                                    title="Hapus foto ini"
                                >
                                    <i class="fa-solid fa-trash-can text-[10px]"></i>
                                </button>
                            </div>
                        @endforeach
                    </div>
                    <p id="noExistingNotice" class="hidden text-xs text-slate-400 italic py-2">Semua foto lama akan dihapus.</p>
                </div>

                <!-- Upload Foto Baru -->
                <div class="space-y-2.5 pt-2 border-t border-slate-100">
                    <label class="block font-bold text-xs text-slate-700">
                        Tambah Foto Baru
                    </label>

                    <div
                        id="newDropArea"
                        onclick="document.getElementById('newPhotosInput').click()"
                        class="border-2 border-dashed border-slate-200 hover:border-[#063B00] bg-slate-50/60 hover:bg-[#EBF8D8]/20 rounded-2xl p-6 text-center cursor-pointer transition-all space-y-2 group"
                    >
                        <div class="w-10 h-10 rounded-2xl bg-white border border-slate-200 group-hover:border-[#063B00] text-[#063B00] flex items-center justify-center text-base mx-auto transition-transform group-hover:scale-110 shadow-2xs">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-700 group-hover:text-[#063B00]">Klik atau seret foto baru ke sini</p>
                            <p class="text-[10px] text-slate-400 mt-0.5">Mendukung format JPG, PNG, WEBP (Maks 5MB per foto)</p>
                        </div>
                    </div>

                    <input type="file" id="newPhotosInput" name="new_photos[]" multiple accept="image/jpeg,image/png,image/jpg,image/webp" class="hidden">

                    <!-- Preview Foto Baru -->
                    <div id="newPhotosPreviewContainer" class="hidden space-y-2 pt-2">
                        <span class="text-[11px] font-bold text-[#063B00] block">Foto Baru yang Akan Ditambahkan:</span>
                        <div id="newPhotosGrid" class="grid grid-cols-2 sm:grid-cols-3 gap-3"></div>
                    </div>
                </div>

                <!-- Modal Actions -->
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                    <button
                        type="button"
                        onclick="closePhotoModal()"
                        class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-6 py-2.5 rounded-xl bg-[#063B00] hover:bg-[#042a00] text-white font-bold text-xs shadow-md transition-all hover:scale-[1.02] cursor-pointer flex items-center gap-2"
                    >
                        <i class="fa-solid fa-floppy-disk text-[#A8E63A]"></i> Simpan Perubahan Foto
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let newUploadedFiles = [];

        function openPhotoModal() {
            document.getElementById('photoModal').classList.remove('hidden');
        }

        function closePhotoModal() {
            document.getElementById('photoModal').classList.add('hidden');
        }

        function removeExistingPhoto(btn) {
            const item = btn.closest('.existing-photo-item');
            if (item) {
                item.remove();
                updateExistingCount();
            }
        }

        function updateExistingCount() {
            const grid = document.getElementById('existingPhotosGrid');
            const items = grid.querySelectorAll('.existing-photo-item');
            const countSpan = document.getElementById('existingPhotosCount');
            const notice = document.getElementById('noExistingNotice');
            if (countSpan) countSpan.textContent = items.length;
            if (items.length === 0) {
                if (notice) notice.classList.remove('hidden');
            } else {
                if (notice) notice.classList.add('hidden');
            }
        }

        const newPhotosInput = document.getElementById('newPhotosInput');
        const newPreviewContainer = document.getElementById('newPhotosPreviewContainer');
        const newPhotosGrid = document.getElementById('newPhotosGrid');
        const newDropArea = document.getElementById('newDropArea');

        if (newPhotosInput) {
            newPhotosInput.addEventListener('change', function(e) {
                handleNewFiles(Array.from(e.target.files));
            });
        }

        if (newDropArea) {
            ['dragenter', 'dragover'].forEach(eventName => {
                newDropArea.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    newDropArea.classList.add('border-[#063B00]', 'bg-[#EBF8D8]/30');
                });
            });
            ['dragleave', 'drop'].forEach(eventName => {
                newDropArea.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    newDropArea.classList.remove('border-[#063B00]', 'bg-[#EBF8D8]/30');
                });
            });
            newDropArea.addEventListener('drop', (e) => {
                if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                    handleNewFiles(Array.from(e.dataTransfer.files));
                }
            });
        }

        // Sama dengan validasi server di VenueController::updatePhotos.
        const MAX_VENUE_PHOTOS = 12;
        const MAX_PHOTO_BYTES = 5 * 1024 * 1024;
        const ALLOWED_PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

        function handleNewFiles(files) {
            let validFiles = files.filter(file => ALLOWED_PHOTO_TYPES.includes(file.type) && file.size <= MAX_PHOTO_BYTES);
            const messages = [];
            if (validFiles.length < files.length) {
                messages.push(`${files.length - validFiles.length} file dilewati: hanya JPG, PNG, atau WEBP maksimal 5 MB.`);
            }

            const existingCount = document.querySelectorAll('#existingPhotosGrid .existing-photo-item').length;
            const freeSlots = Math.max(0, MAX_VENUE_PHOTOS - existingCount - newUploadedFiles.length);
            if (validFiles.length > freeSlots) {
                messages.push(`Maksimal ${MAX_VENUE_PHOTOS} foto per venue. ${validFiles.length - freeSlots} foto tidak ditambahkan.`);
                validFiles = validFiles.slice(0, freeSlots);
            }

            if (messages.length) showToast(messages.join(' '), 'error');
            if (!validFiles.length) return;

            newUploadedFiles.push(...validFiles);
            renderNewPreviews();
            syncNewFileInput();
        }

        function renderNewPreviews() {
            if (!newPhotosGrid) return;
            newPhotosGrid.innerHTML = '';

            if (newUploadedFiles.length === 0) {
                newPreviewContainer.classList.add('hidden');
                return;
            }

            newPreviewContainer.classList.remove('hidden');

            newUploadedFiles.forEach((file, idx) => {
                const reader = new FileReader();
                reader.onload = (e) => {
                    const card = document.createElement('div');
                    card.className = 'relative group rounded-2xl overflow-hidden border border-emerald-300 aspect-video bg-slate-900 shadow-2xs';
                    card.innerHTML = `
                        <img src="${e.target.result}" alt="${file.name}" class="w-full h-full object-cover">
                        <span class="absolute top-2 left-2 bg-emerald-600 text-white text-[9px] font-bold px-2 py-0.5 rounded-md shadow-xs">
                            Baru
                        </span>
                        <button
                            type="button"
                            onclick="removeNewFile(${idx})"
                            class="absolute top-2 right-2 w-7 h-7 rounded-xl bg-rose-600 hover:bg-rose-700 text-white flex items-center justify-center text-xs shadow-md transition-all cursor-pointer"
                            title="Batal tambah foto ini"
                        >
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    `;
                    newPhotosGrid.appendChild(card);
                };
                reader.readAsDataURL(file);
            });
        }

        function removeNewFile(index) {
            newUploadedFiles.splice(index, 1);
            renderNewPreviews();
            syncNewFileInput();
        }

        function syncNewFileInput() {
            const dt = new DataTransfer();
            newUploadedFiles.forEach(f => dt.items.add(f));
            newPhotosInput.files = dt.files;
        }

        function openEditCourtModal(court) {
            const modal = document.getElementById('editCourtModal');
            const form = document.getElementById('editCourtForm');
            const venueId = "{{ $venue['id'] }}";
            form.action = `/venues/${venueId}/courts/${court.id}`;

            document.getElementById('editCourtName').value = court.name || '';
            document.getElementById('editCourtSport').value = court.sport && court.sport.toLowerCase() === 'tennis' ? 'Tennis' : 'Padel';
            
            let courtType = court.type || 'Indoor';
            if (!['Indoor', 'Outdoor', 'Semi-Indoor'].includes(courtType)) courtType = 'Indoor';
            document.getElementById('editCourtType').value = courtType;
            
            document.getElementById('editCourtPrice').value = court.harga_per_jam || 0;
            document.getElementById('editCourtStatus').value = court.status || 'Available';

            if (modal) {
                modal.style.display = 'flex';
            }
        }

        function closeEditCourtModal() {
            const modal = document.getElementById('editCourtModal');
            if (modal) {
                modal.style.display = 'none';
            }
        }

        function openDeleteCourtModal(courtId, courtName) {
            const modal = document.getElementById('deleteCourtModal');
            const form = document.getElementById('deleteCourtForm');
            const nameDisplay = document.getElementById('deleteCourtNameDisplay');
            const venueId = "{{ $venue['id'] }}";
            
            form.action = `/venues/${venueId}/courts/${courtId}`;
            if (nameDisplay) {
                nameDisplay.textContent = courtName || 'ini';
            }
            
            if (modal) {
                modal.style.display = 'flex';
            }
        }

        function closeDeleteCourtModal() {
            const modal = document.getElementById('deleteCourtModal');
            if (modal) {
                modal.style.display = 'none';
            }
        }
    </script>

    <!-- MODAL EDIT COURT -->
    <div id="editCourtModal" class="fixed inset-0 items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto animate-in fade-in duration-150" style="display: none; z-index: 99999;" onclick="if(event.target === this) closeEditCourtModal();">
        <div class="bg-white rounded-3xl p-6 sm:p-7 shadow-2xl space-y-5 my-8 border border-slate-100 flex flex-col" style="max-width: 480px; width: 100%; box-sizing: border-box;" onclick="event.stopPropagation();">
            <div class="flex items-center justify-between pb-3.5 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-[#063B00] flex items-center justify-center text-sm border border-emerald-100/80 shadow-2xs">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-slate-900">Edit Data Court / Lapangan</h3>
                        <p class="text-[11px] text-slate-500">Perbarui rincian tipe, harga, dan ketersediaan court.</p>
                    </div>
                </div>
                <button type="button" onclick="closeEditCourtModal()" class="w-7 h-7 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center text-xs transition-colors cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="editCourtForm" action="" method="POST" class="space-y-4 text-xs">
                @csrf
                @method('PUT')

                <!-- Nama Court -->
                <div class="space-y-1.5">
                    <label class="block font-bold text-slate-800">
                        Nama Court / Lapangan <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="editCourtName"
                        name="nama_court"
                        required
                        maxlength="100"
                        placeholder="Contoh: Court 1 / Center Court"
                        class="w-full bg-slate-50/70 border border-slate-200/80 rounded-xl px-3.5 py-2.5 text-slate-900 font-semibold focus:bg-white focus:border-[#063B00] focus:ring-2 focus:ring-[#A8E63A]/25 focus:outline-none transition-all shadow-2xs text-xs"
                    >
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <!-- Cabang Olahraga -->
                    <div class="space-y-1.5">
                        <label class="block font-bold text-slate-800">
                            Cabang Olahraga <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <select
                                id="editCourtSport"
                                name="sport_name"
                                class="w-full appearance-none bg-slate-50/70 border border-slate-200/80 rounded-xl px-3.5 py-2.5 pr-8 text-slate-900 font-semibold focus:bg-white focus:border-[#063B00] focus:ring-2 focus:ring-[#A8E63A]/25 focus:outline-none transition-all shadow-2xs text-xs"
                            >
                                <option value="Padel">Padel</option>
                                <option value="Tennis">Tennis</option>
                            </select>
                            <i class="fa-solid fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-400 pointer-events-none"></i>
                        </div>
                    </div>

                    <!-- Tipe Court -->
                    <div class="space-y-1.5">
                        <label class="block font-bold text-slate-800">
                            Tipe Arena <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <select
                                id="editCourtType"
                                name="tipe_court"
                                class="w-full appearance-none bg-slate-50/70 border border-slate-200/80 rounded-xl px-3.5 py-2.5 pr-8 text-slate-900 font-semibold focus:bg-white focus:border-[#063B00] focus:ring-2 focus:ring-[#A8E63A]/25 focus:outline-none transition-all shadow-2xs text-xs"
                            >
                                <option value="Indoor">Indoor</option>
                                <option value="Outdoor">Outdoor</option>
                                <option value="Semi-Indoor">Semi-Indoor</option>
                            </select>
                            <i class="fa-solid fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-400 pointer-events-none"></i>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <!-- Harga per Jam -->
                    <div class="space-y-1.5">
                        <label class="block font-bold text-slate-800">
                            Harga Sewa / Jam (Rp) <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400">Rp</span>
                            <input
                                type="number"
                                id="editCourtPrice"
                                name="harga_per_jam"
                                required
                                min="0"
                                step="1000"
                                placeholder="150000"
                                class="w-full bg-slate-50/70 border border-slate-200/80 rounded-xl pl-9 pr-3.5 py-2.5 text-slate-900 font-bold focus:bg-white focus:border-[#063B00] focus:ring-2 focus:ring-[#A8E63A]/25 focus:outline-none transition-all shadow-2xs text-xs"
                            >
                        </div>
                    </div>

                    <!-- Status Ketersediaan -->
                    <div class="space-y-1.5">
                        <label class="block font-bold text-slate-800">
                            Status Ketersediaan <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <select
                                id="editCourtStatus"
                                name="status_ketersediaan"
                                class="w-full appearance-none bg-slate-50/70 border border-slate-200/80 rounded-xl px-3.5 py-2.5 pr-8 text-slate-900 font-semibold focus:bg-white focus:border-[#063B00] focus:ring-2 focus:ring-[#A8E63A]/25 focus:outline-none transition-all shadow-2xs text-xs"
                            >
                                <option value="Available">Available (Siap Pakai)</option>
                                <option value="Maintenance">Maintenance (Perbaikan)</option>
                                <option value="Inactive">Inactive (Tidak Aktif)</option>
                            </select>
                            <i class="fa-solid fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-400 pointer-events-none"></i>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                    <button
                        type="button"
                        onclick="closeEditCourtModal()"
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2 rounded-xl bg-gradient-to-r from-[#063B00] to-emerald-900 hover:opacity-95 text-white font-extrabold text-xs shadow-md flex items-center gap-1.5 transition-all cursor-pointer hover:scale-[1.01]"
                    >
                        <i class="fa-solid fa-check text-[#A8E63A]"></i> Simpan Court
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL DELETE COURT CONFIRMATION -->
    <div id="deleteCourtModal" class="fixed inset-0 items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto animate-in fade-in duration-150" style="display: none; z-index: 99999;" onclick="if(event.target === this) closeDeleteCourtModal();">
        <div class="bg-white rounded-3xl p-6 shadow-2xl space-y-4 my-8 border border-slate-100 flex flex-col" style="max-width: 420px; width: 100%; box-sizing: border-box;" onclick="event.stopPropagation();">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-base border border-rose-100/80 shadow-2xs shrink-0 mt-0.5">
                    <i class="fa-solid fa-trash-can"></i>
                </div>
                <div class="space-y-1">
                    <h3 class="text-sm font-black text-slate-900">Hapus Court / Lapangan</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Apakah Anda yakin ingin menghapus court <strong id="deleteCourtNameDisplay" class="text-slate-800 font-extrabold"></strong>? Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>
            </div>

            <form id="deleteCourtForm" action="" method="POST" class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button
                    type="button"
                    onclick="closeDeleteCourtModal()"
                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs shadow-md shadow-rose-600/20 flex items-center gap-1.5 transition-all cursor-pointer hover:scale-[1.01]"
                >
                    <i class="fa-solid fa-trash-can text-xs"></i> Hapus Court
                </button>
            </form>
        </div>
    </div>

    <!-- MODAL DELETE VENUE CONFIRMATION -->
    <div id="deleteVenueModal" class="fixed inset-0 items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto animate-in fade-in duration-150" style="display: none; z-index: 99999;" onclick="if(event.target === this) closeDeleteVenueModal();">
        <div class="bg-white rounded-3xl p-6 shadow-2xl space-y-4 my-8 border border-slate-100 flex flex-col" style="max-width: 440px; width: 100%; box-sizing: border-box;" onclick="event.stopPropagation();">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-base border border-rose-100/80 shadow-2xs shrink-0 mt-0.5">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div class="space-y-1">
                    <h3 class="text-sm font-black text-slate-900">Hapus / Nonaktifkan Venue</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Apakah Anda yakin ingin menghapus atau menonaktifkan venue <strong class="text-slate-800 font-extrabold">{{ $venue['name'] }}</strong>? Jika venue memiliki riwayat sesi mabar, seluruh lapangan akan dinonaktifkan secara aman untuk melindungi riwayat pertandingan.
                    </p>
                </div>
            </div>

            <form id="deleteVenueForm" action="{{ route('venues.destroy', $venue['id']) }}" method="POST" class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button
                    type="button"
                    onclick="closeDeleteVenueModal()"
                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs shadow-md shadow-rose-600/20 flex items-center gap-1.5 transition-all cursor-pointer hover:scale-[1.01]"
                >
                    <i class="fa-solid fa-trash-can text-xs"></i> Ya, Hapus Venue
                </button>
            </form>
        </div>
    </div>

    <script>
        function openDeleteVenueModal() {
            const m = document.getElementById('deleteVenueModal');
            if (m) m.style.display = 'flex';
        }
        function closeDeleteVenueModal() {
            const m = document.getElementById('deleteVenueModal');
            if (m) m.style.display = 'none';
        }
    </script>
@endif
@endsection

