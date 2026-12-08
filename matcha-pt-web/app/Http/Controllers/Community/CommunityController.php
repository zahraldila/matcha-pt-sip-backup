<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Models\Player;
use App\Models\Venue;
use App\Services\MatchaDummyDataService;
use App\Services\SupabaseStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * CommunityController — SMK 3
 * ----------------------------
 * Tugas   : Kelola pendaftaran dan keanggotaan Komunitas.
 * Tabel DB: tb_community, tb_player (field community_id)
 *
 * Metode yang sudah ada : index(), create()
 * Metode yang perlu diisi: store(), show(), join(), leave()
 */
class CommunityController extends Controller
{
    public function index(Request $request)
    {
        $activeTab = $request->query('tab', 'all'); // 'all', 'joined'
        $selectedSport = $request->query('sport', 'all');
        $search = trim($request->query('q', $request->query('search', '')));

        $currentUserId = Auth::check() ? Auth::id() : null;

        $dbCommunities = Cache::remember('communities.all_active', 60, fn () => Community::with(['players.user', 'creator'])->latest()->get());
        if ($dbCommunities->isNotEmpty()) {
            $allCommunities = $dbCommunities->map(function ($c) use ($currentUserId) {
                $isMember = $currentUserId !== null && Player::where('user_id', $currentUserId)
                    ->where('community_id', $c->community_id)
                    ->exists();

                return [
                    'id' => $c->community_id,
                    'name' => $c->nama_community,
                    'sport' => $c->sport,
                    'city' => $c->kota_homebase ?: (str_contains(strtolower($c->nama_community.' '.$c->deskripsi), 'bandung') ? 'Bandung' : 'Jakarta'),
                    'members_count' => $c->players->count(),
                    'admin_name' => $c->admin_name,
                    'image' => $c->logo ?: asset('images/default-community.jpg'),
                    'tagline' => $c->tagline ?: 'Komunitas Olahraga Matcha',
                    'description' => $c->deskripsi ?? ('Komunitas mabar '.$c->sport.' di Matcha Match Arena.'),
                    'schedule' => $c->jadwal_rutin ?: 'Rutin Setiap Pekan',
                    'status' => $c->status_keanggotaan ?: 'Active',
                    'is_member' => $isMember,
                ];
            });
        } else {
            $allCommunities = collect(MatchaDummyDataService::getCommunities());
        }

        // Sport filter
        if ($selectedSport !== 'all') {
            $allCommunities = $allCommunities->filter(function ($c) use ($selectedSport) {
                return str_contains(strtolower($c['sport']), strtolower($selectedSport));
            });
        }

        // Search filter (name, city, description, admin_name, tagline)
        if ($search !== '') {
            $searchLower = strtolower($search);
            $allCommunities = $allCommunities->filter(function ($c) use ($searchLower) {
                $inName = str_contains(strtolower($c['name'] ?? ''), $searchLower);
                $inCity = str_contains(strtolower($c['city'] ?? ''), $searchLower);
                $inDesc = str_contains(strtolower($c['description'] ?? ''), $searchLower);
                $inAdmin = str_contains(strtolower($c['admin_name'] ?? ''), $searchLower);
                $inTagline = str_contains(strtolower($c['tagline'] ?? ''), $searchLower);
                $inSport = str_contains(strtolower($c['sport'] ?? ''), $searchLower);

                return $inName || $inCity || $inDesc || $inAdmin || $inTagline || $inSport;
            });
        }

        // Tab counts (reflecting search results if active)
        $totalCommunitiesCount = $allCommunities->count();
        $myCommunitiesCount = $allCommunities->where('is_member', true)->count();

        // Active tab filter
        if ($activeTab === 'joined') {
            $filteredCommunities = $allCommunities->where('is_member', true)->values();
        } else {
            $filteredCommunities = $allCommunities->values();
        }

        $communities = $filteredCommunities;

        return view('communities.index', compact(
            'communities',
            'activeTab',
            'selectedSport',
            'search',
            'myCommunitiesCount',
            'totalCommunitiesCount'
        ));
    }

    public function create()
    {
        $venues = Venue::orderBy('nama_venue', 'asc')->get();

        return view('communities.create', compact('venues'));
    }

    /**
     * Upload logo komunitas ke Supabase Storage.
     * Route: POST /communities/upload-logo
     */
    public function uploadLogo(Request $request, SupabaseStorageService $storageService)
    {
        $request->validate([
            'logo' => 'required|file|mimes:jpeg,jpg,png|max:2048',
        ], [
            'logo.required' => 'File logo belum dipilih.',
            'logo.mimes' => 'Format logo tidak valid. Hanya JPG, JPEG, atau PNG yang diterima.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
        ]);

        try {
            $result = $storageService->uploadLogo($request->file('logo'));
        } catch (\Throwable $e) {
            Log::error('Logo upload error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses file logo: '.$e->getMessage(),
            ], 500);
        }

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'url' => $result['url'],
            'filename' => $result['filename'],
        ]);
    }

    /**
     * Simpan komunitas baru ke database.
     * Route: POST /communities
     */
    public function store(Request $request, SupabaseStorageService $storageService)
    {
        // Validasi request
        $validated = $request->validate([
            'nama_community' => ['required', 'string', 'max:70', 'not_regex:/<[^>]*script/i', 'not_regex:/[<>]/'],
            'sport' => 'nullable|string|in:padel,tennis,all_racquet,Padel,Tennis,Both,both',
            'sport_focus' => 'nullable|string|in:padel,tennis,all_racquet,Padel,Tennis,Both,both',
            'deskripsi' => ['required', 'string', 'not_regex:/<[^>]*script/i'],
            'jadwal_rutin' => ['nullable', 'string', 'max:255', 'not_regex:/<[^>]*script/i'],
            'tagline' => ['nullable', 'string', 'max:255', 'not_regex:/<[^>]*script/i'],
            'kota_homebase' => ['nullable', 'string', 'max:255', 'not_regex:/<[^>]*script/i'],
            'kota' => ['nullable', 'string', 'max:255', 'not_regex:/<[^>]*script/i'],
            'target_level' => 'nullable|string|max:100',
            'status_keanggotaan' => 'nullable|string|max:100',
            'membership_status' => 'nullable|string|max:100',
            'benefits' => 'nullable|array',
            'homebase_venue' => ['nullable', 'string', 'max:255', 'not_regex:/<[^>]*script/i'],
            'venue_utama' => ['nullable', 'string', 'max:255', 'not_regex:/<[^>]*script/i'],
            'logo_url' => 'nullable|string',
            'logo' => 'nullable|file|mimes:jpeg,jpg,png|max:2048',
        ], [
            'nama_community.not_regex' => 'Nama komunitas tidak boleh mengandung tag script atau karakter khusus (< >).',
            'deskripsi.not_regex' => 'Deskripsi tidak boleh mengandung tag script.',
            'logo.mimes' => 'Format logo tidak valid. Hanya JPG, JPEG, atau PNG yang diterima.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
        ]);

        // Normalisasi cabang olahraga ke nilai konsisten: padel, tennis, all_racquet
        $rawSport = $request->input('sport') ?: $request->input('sport_focus', 'padel');
        $normalizedSport = match (strtolower(trim((string) $rawSport))) {
            'tennis' => 'tennis',
            'all_racquet', 'both', 'all racquet', 'padel & tennis' => 'all_racquet',
            default => 'padel',
        };

        // Normalisasi benefit ke array key konsisten
        $rawBenefits = (array) $request->input('benefits', []);
        $benefitMap = [
            'sesi mabar mingguan' => 'weekly_mabar',
            'weekly_mabar' => 'weekly_mabar',
            'internal tournament' => 'internal_tournament',
            'internal_tournament' => 'internal_tournament',
            'coaching clinic' => 'coaching_clinic',
            'coaching_clinic' => 'coaching_clinic',
            'whatsapp group aktif' => 'whatsapp_group',
            'whatsapp_group' => 'whatsapp_group',
            'diskon sewa court' => 'court_discount',
            'court_discount' => 'court_discount',
            'jersey official club' => 'official_jersey',
            'official_jersey' => 'official_jersey',
            'tracking rating pemain' => 'rating_tracking',
            'rating_tracking' => 'rating_tracking',
            'networking profesional' => 'networking',
            'networking' => 'networking',
        ];
        $normalizedBenefits = [];
        foreach ($rawBenefits as $b) {
            $key = strtolower(trim((string) $b));
            if (isset($benefitMap[$key])) {
                $normalizedBenefits[] = $benefitMap[$key];
            } elseif (! empty($key)) {
                $normalizedBenefits[] = $key;
            }
        }
        $normalizedBenefits = array_values(array_unique($normalizedBenefits));

        $logoUrl = $validated['logo_url'] ?? null;

        // Fallback: Jika logo diunggah langsung bersamaan dengan form submit
        if (! $logoUrl && $request->hasFile('logo')) {
            try {
                $uploadResult = $storageService->uploadLogo($request->file('logo'));
                if ($uploadResult['success']) {
                    $logoUrl = $uploadResult['url'];
                } else {
                    return redirect()->back()
                        ->withInput()
                        ->withErrors(['logo' => $uploadResult['message']]);
                }
            } catch (\Throwable $e) {
                Log::error('Logo upload error during store: '.$e->getMessage());

                return redirect()->back()
                    ->withInput()
                    ->withErrors(['logo' => 'Gagal mengunggah logo: '.$e->getMessage()]);
            }
        }

        // Hanya simpan logo jika valid dari Supabase Storage atau penyimpanan publik lokal
        if ($logoUrl && ! str_contains($logoUrl, '/storage/v1/object/public/') && ! str_contains($logoUrl, 'uploads/community-logos') && ! filter_var($logoUrl, FILTER_VALIDATE_URL)) {
            $logoUrl = null;
        }

        // Simpan community dan daftarkan creator sebagai member dalam satu database transaction
        try {
            DB::beginTransaction();

            // Buat community baru dengan seluruh field yang valid di database
            $community = Community::create([
                'nama_community' => strip_tags($validated['nama_community']),
                'tagline' => $request->input('tagline') ? strip_tags($request->input('tagline')) : null,
                'kota_homebase' => strip_tags($request->input('kota_homebase') ?: ($request->input('kota') ?: 'Jakarta')),
                'sport' => $normalizedSport,
                'target_level' => $request->input('target_level') ? strip_tags($request->input('target_level')) : null,
                'status_keanggotaan' => $request->input('status_keanggotaan') ? strip_tags($request->input('status_keanggotaan')) : ($request->input('membership_status') ? strip_tags($request->input('membership_status')) : 'Open'),
                'deskripsi' => strip_tags($validated['deskripsi']),
                'jadwal_rutin' => $request->input('jadwal_rutin') ? strip_tags($request->input('jadwal_rutin')) : null,
                'homebase_venue' => strip_tags($request->input('homebase_venue') ?: ($request->input('venue_utama') ?: '')),
                'benefits' => ! empty($normalizedBenefits) ? $normalizedBenefits : null,
                'created_by' => Auth::id(),
                'logo' => $logoUrl ?: null,
            ]);

            // Daftarkan authenticated creator sebagai member komunitas (menggunakan struktur membership tb_player)
            if (Auth::check()) {
                $user = Auth::user();
                $alreadyMember = Player::where('user_id', $user->user_id)
                    ->where('community_id', $community->community_id)
                    ->exists();

                if (! $alreadyMember) {
                    $profile = Player::where('user_id', $user->user_id)
                        ->where(function ($q) {
                            $q->whereNotNull('level')->orWhereNotNull('gender');
                        })
                        ->first();

                    Player::create([
                        'user_id' => $user->user_id,
                        'community_id' => $community->community_id,
                        'nama' => $user->nama,
                        'rating' => $profile?->rating ?? 1.00,
                        'gender' => $profile?->gender,
                        'usia' => $profile?->usia,
                        'level' => $profile?->level,
                        'no_hp' => $user->no_hp,
                        'email' => $user->email,
                    ]);
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Create community error: '.$e->getMessage());

            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => 'Gagal membuat komunitas: '.$e->getMessage()]);
        }

        $this->clearCommunityCaches();

        return redirect()->route('communities.show', $community->community_id)
            ->with('success', 'Komunitas berhasil dibuat!');
    }

    /**
     * Tampilkan halaman detail/profil komunitas.
     * Route: GET /communities/{id}
     */
    public function show($id)
    {
        if (! is_numeric($id) || (int) $id <= 0) {
            abort(404, 'Komunitas tidak ditemukan.');
        }

        // Ambil data komunitas beserta daftar anggota
        $community = Community::with('players.user')->findOrFail((int) $id);

        return view('communities.show', compact('community'));
    }

    /**
     * User bergabung ke komunitas.
     * Route: POST /communities/{id}/join
     */
    public function join(Request $request, $id)
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu untuk bergabung ke komunitas.');
        }

        if (! is_numeric($id) || (int) $id <= 0) {
            abort(404, 'Komunitas tidak ditemukan.');
        }

        // Validasi keberadaan komunitas (BUG-COMM-001)
        $community = Community::findOrFail((int) $id);

        $user = Auth::user();
        $player = Player::where('user_id', $user->user_id)
            ->where('community_id', (int) $id)
            ->first();

        // Cek jika sudah menjadi anggota di komunitas yang sama (BUG-COMM-004)
        if ($player) {
            return redirect()->route('communities.show', $id)
                ->with('info', 'Anda sudah menjadi bagian dari komunitas ini.');
        }

        $profile = Player::where('user_id', $user->user_id)
            ->where(function ($q) {
                $q->whereNotNull('level')->orWhereNotNull('gender');
            })
            ->first();

        Player::create([
            'user_id' => $user->user_id,
            'community_id' => (int) $id,
            'nama' => $user->nama,
            'rating' => $profile?->rating ?? 1.00,
            'gender' => $profile?->gender,
            'usia' => $profile?->usia,
            'level' => $profile?->level,
            'no_hp' => $user->no_hp,
            'email' => $user->email,
        ]);

        $this->clearCommunityCaches();

        return redirect()->route('communities.show', $id)
            ->with('success', 'Berhasil bergabung ke komunitas!');
    }

    /**
     * User meninggalkan komunitas.
     * Route: POST /communities/{id}/leave
     */
    public function leave(Request $request, $id)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        if (! is_numeric($id) || (int) $id <= 0) {
            abort(404, 'Komunitas tidak ditemukan.');
        }

        // Validasi keberadaan komunitas (BUG-COMM-001)
        $community = Community::findOrFail((int) $id);

        // Set community_id = null pada tb_player milik Auth::user() jika saat ini tergabung
        Player::where('user_id', Auth::id())
            ->where('community_id', (int) $id)
            ->update(['community_id' => null]);

        $this->clearCommunityCaches();

        return redirect()->route('communities.index')
            ->with('success', 'Anda telah meninggalkan komunitas.');
    }

    /**
     * Tampilkan form edit komunitas.
     * Route: GET /communities/{id}/edit
     */
    public function edit($id)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $community = Community::findOrFail((int) $id);

        if (Auth::user()->role !== 'admin' && (int) $community->created_by !== (int) Auth::id()) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk mengedit komunitas ini.');
        }

        $venues = Venue::orderBy('nama_venue', 'asc')->get();

        return view('communities.edit', compact('community', 'venues'));
    }

    /**
     * Update data komunitas di database.
     * Route: PUT /communities/{id}
     */
    public function update(Request $request, $id, SupabaseStorageService $storageService)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $community = Community::findOrFail((int) $id);

        if (Auth::user()->role !== 'admin' && (int) $community->created_by !== (int) Auth::id()) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk mengedit komunitas ini.');
        }

        $validated = $request->validate([
            'nama_community' => ['required', 'string', 'max:70', 'not_regex:/<[^>]*script/i', 'not_regex:/[<>]/'],
            'sport' => 'nullable|string|in:padel,tennis,all_racquet,Padel,Tennis,Both,both',
            'sport_focus' => 'nullable|string|in:padel,tennis,all_racquet,Padel,Tennis,Both,both',
            'deskripsi' => ['required', 'string', 'not_regex:/<[^>]*script/i'],
            'jadwal_rutin' => ['nullable', 'string', 'max:255', 'not_regex:/<[^>]*script/i'],
            'tagline' => ['nullable', 'string', 'max:255', 'not_regex:/<[^>]*script/i'],
            'kota_homebase' => ['nullable', 'string', 'max:255', 'not_regex:/<[^>]*script/i'],
            'kota' => ['nullable', 'string', 'max:255', 'not_regex:/<[^>]*script/i'],
            'target_level' => 'nullable|string|max:100',
            'status_keanggotaan' => 'nullable|string|max:100',
            'membership_status' => 'nullable|string|max:100',
            'benefits' => 'nullable|array',
            'homebase_venue' => ['nullable', 'string', 'max:255', 'not_regex:/<[^>]*script/i'],
            'venue_utama' => ['nullable', 'string', 'max:255', 'not_regex:/<[^>]*script/i'],
            'logo_url' => 'nullable|string',
            'remove_logo' => 'nullable|string',
            'logo' => 'nullable|file|mimes:jpeg,jpg,png|max:2048',
        ]);

        $rawSport = $request->input('sport') ?: $request->input('sport_focus', $community->sport);
        $normalizedSport = match (strtolower(trim((string) $rawSport))) {
            'tennis' => 'tennis',
            'all_racquet', 'both', 'all racquet', 'padel & tennis' => 'all_racquet',
            default => 'padel',
        };

        $logoUrl = $community->logo;
        if ($request->input('remove_logo') == '1' || $request->input('remove_logo') === true) {
            if (! empty($community->logo)) {
                try {
                    $this->deleteCommunityLogo($community);
                } catch (\Throwable $e) {
                    Log::warning('Logo delete error during update: '.$e->getMessage());
                }
            }
            $logoUrl = null;
        } elseif (! empty($validated['logo_url'])) {
            $logoUrl = $validated['logo_url'];
        }

        if ($request->hasFile('logo') && $request->input('remove_logo') != '1') {
            try {
                $uploadResult = $storageService->uploadLogo($request->file('logo'));
                if ($uploadResult['success']) {
                    $logoUrl = $uploadResult['url'];
                }
            } catch (\Throwable $e) {
                Log::error('Logo upload error during update: '.$e->getMessage());
            }
        }

        $community->update([
            'nama_community' => strip_tags($validated['nama_community']),
            'tagline' => $request->input('tagline') ? strip_tags($request->input('tagline')) : $community->tagline,
            'kota_homebase' => strip_tags($request->input('kota_homebase') ?: ($request->input('kota') ?: $community->kota_homebase)),
            'sport' => $normalizedSport,
            'target_level' => $request->input('target_level') ? strip_tags($request->input('target_level')) : $community->target_level,
            'status_keanggotaan' => $request->input('status_keanggotaan') ? strip_tags($request->input('status_keanggotaan')) : ($request->input('membership_status') ? strip_tags($request->input('membership_status')) : $community->status_keanggotaan),
            'deskripsi' => strip_tags($validated['deskripsi']),
            'jadwal_rutin' => $request->input('jadwal_rutin') ? strip_tags($request->input('jadwal_rutin')) : $community->jadwal_rutin,
            'homebase_venue' => strip_tags($request->input('homebase_venue') ?: ($request->input('venue_utama') ?: $community->homebase_venue)),
            'benefits' => $request->has('benefits') ? (array) $request->input('benefits') : $community->benefits,
            'logo' => $logoUrl,
        ]);

        $this->clearCommunityCaches();

        return redirect()->route('communities.show', $community->community_id)
            ->with('success', 'Informasi komunitas berhasil diperbarui!');
    }

    /**
     * Hapus komunitas (Khusus Admin / Pembuat Komunitas).
     * Route: DELETE /communities/{id}
     */
    public function destroy(Request $request, $id)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        if (! is_numeric($id) || (int) $id <= 0) {
            abort(404, 'Komunitas tidak ditemukan.');
        }

        $community = Community::findOrFail((int) $id);

        if (Auth::user()->role !== 'admin' && (int) $community->created_by !== (int) Auth::id()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak: Hanya admin pembuat komunitas yang dapat menghapus komunitas ini.',
                ], 403);
            }

            return redirect()->route('communities.show', $community->community_id)
                ->with('error', 'Akses ditolak: Hanya admin pembuat komunitas yang dapat menghapus komunitas ini.');
        }

        try {
            DB::beginTransaction();

            // 1. Lepas keanggotaan seluruh pemain di komunitas ini agar tidak melanggar foreign key
            Player::where('community_id', $community->community_id)->update(['community_id' => null]);

            // 2. Hapus record komunitas
            $communityName = $community->nama_community;
            $community->delete();

            DB::commit();
            $this->clearCommunityCaches();

            // 3. Hapus file logo setelah commit, agar rollback tidak meninggalkan komunitas tanpa logo
            $this->deleteCommunityLogo($community);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Komunitas \"{$communityName}\" berhasil dihapus.",
                ]);
            }

            return redirect()->route('communities.index')
                ->with('success', "Komunitas \"{$communityName}\" berhasil dihapus.");
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error deleting community: '.$e->getMessage());

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus komunitas: '.$e->getMessage(),
                ], 500);
            }

            return redirect()->back()
                ->with('error', 'Gagal menghapus komunitas: '.$e->getMessage());
        }
    }

    /**
     * Hapus massal komunitas (Khusus Platform Admin).
     * Route: DELETE /communities/bulk-destroy
     */
    public function bulkDestroy(Request $request)
    {
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Akses ditolak: Hanya Admin yang dapat melakukan hapus massal.');
        }

        $ids = $request->input('selected_ids', []);

        if (empty($ids)) {
            return back()->with('error', 'Tidak ada komunitas yang dipilih untuk dihapus.');
        }

        try {
            DB::beginTransaction();
            $deletedCommunities = [];
            foreach ($ids as $id) {
                $community = Community::find($id);
                if ($community) {
                    Player::where('community_id', $community->community_id)->update(['community_id' => null]);
                    $community->delete();
                    $deletedCommunities[] = $community;
                }
            }
            DB::commit();
            $this->clearCommunityCaches();
            foreach ($deletedCommunities as $community) {
                $this->deleteCommunityLogo($community);
            }

            return back()->with('success', count($ids).' komunitas berhasil dihapus.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('error', 'Gagal menghapus komunitas: '.$e->getMessage());
        }
    }

    /**
     * Hapus file logo komunitas dari storage (lokal/Supabase).
     * Logo dari URL luar, atau file yang juga dipakai komunitas lain, tidak dihapus.
     */
    private function deleteCommunityLogo(Community $community): void
    {
        $logo = (string) $community->logo;
        $fileName = basename((string) parse_url($logo, PHP_URL_PATH));
        $isOwnStorage = str_contains($logo, 'uploads/community-logos/') || str_contains($logo, '/storage/v1/object/public/');

        // Hanya nama file buatan SupabaseStorageService::uploadLogo(); logo_url bisa diisi bebas oleh user.
        $isGeneratedName = preg_match('/^logo_[A-Za-z0-9]+_\d+\.(jpe?g|png|webp)$/', $fileName) === 1;

        if (! $isGeneratedName || ! $isOwnStorage) {
            return;
        }

        $usedByOtherCommunity = Community::where('community_id', '!=', $community->community_id)
            ->where('logo', 'like', '%'.$fileName)
            ->exists();

        if (! $usedByOtherCommunity) {
            app(SupabaseStorageService::class)->deleteLogo($logo);
        }
    }

    private function clearCommunityCaches(): void
    {
        Cache::forget('communities.all_active');
        Cache::forget('dashboard.default_communities');
    }
}
