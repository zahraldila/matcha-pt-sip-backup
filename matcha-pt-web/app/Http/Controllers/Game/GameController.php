<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Drawing;
use App\Models\GameMatch;
use App\Models\Kudos;
use App\Models\MatchFormat;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Models\SessionModel;
use App\Models\Sport;
use App\Models\Venue;
use App\Services\BookingService;
use App\Services\Drawing\AmericanoService;
use App\Services\Drawing\TeamAmericanoService;
use App\Services\MatchaDummyDataService;
use App\Services\SchemaCache;
use App\Services\Scoring\ScoringService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class GameController extends Controller
{
    public static function resolveSessionDisplayTime(SessionModel $session): string
    {
        $raw = trim((string) ($session->waktu_session ?? ''));
        if ($raw === '') {
            return '18:30';
        }

        $normalized = preg_replace('/\s*\([^)]*\)\s*$/', '', $raw);
        $normalized = preg_replace('/\s*WIB\s*$/i', '', $normalized ?? $raw);

        return trim($normalized !== null && $normalized !== '' ? $normalized : $raw);
    }

    public static function resolveSessionStatus(SessionModel $session, int $slotLeft = 0): string
    {
        $status = strtolower(trim((string) ($session->status_session ?? '')));

        if (in_array($status, ['finished', 'completed'], true)) {
            return 'Selesai Mabar';
        }

        if ($status === 'cancelled') {
            return 'Dibatalkan';
        }

        // Jika kuota pemain masih tersisa, sesi harus berstatus Open agar pemain lain dapat mendaftar
        if ($slotLeft > 0) {
            return "Open ({$slotLeft} Slot Left)";
        }

        if (in_array($status, ['in_progress', 'in progress'], true)) {
            return 'Sedang Berlangsung';
        }

        return 'Ready for Drawing';
    }

    public static function resolveSessionDuration(SessionModel $session): string
    {
        $status = strtolower(trim((string) ($session->status_session ?? '')));
        if (! in_array($status, ['finished', 'completed'], true)) {
            return '-';
        }

        $startedAt = null;
        $finishedAt = null;

        $drawings = $session->relationLoaded('drawings')
            ? $session->drawings
            : Drawing::where('session_id', $session->session_id)->get();

        foreach ($drawings as $drw) {
            $matches = $drw->relationLoaded('matches')
                ? $drw->matches->filter(fn ($m) => in_array($m->status_match, ['Completed', 'Finished']))
                : GameMatch::where('drawing_id', $drw->drawing_id)->whereIn('status_match', ['Completed', 'Finished'])->get();

            foreach ($matches as $match) {
                if (empty($match->waktu_mulai) || empty($match->waktu_selesai)) {
                    continue;
                }

                $matchStartedAt = Carbon::parse($match->waktu_mulai);
                $matchFinishedAt = Carbon::parse($match->waktu_selesai);

                if ($matchFinishedAt->lessThanOrEqualTo($matchStartedAt)) {
                    continue;
                }

                if ($startedAt === null || $matchStartedAt->lessThan($startedAt)) {
                    $startedAt = $matchStartedAt;
                }

                if ($finishedAt === null || $matchFinishedAt->greaterThan($finishedAt)) {
                    $finishedAt = $matchFinishedAt;
                }
            }
        }

        if ($startedAt && $finishedAt) {
            $totalMinutes = (int) $startedAt->diffInMinutes($finishedAt, false);
            if ($totalMinutes > 0) {
                return self::formatDurationMinutes($totalMinutes);
            }
        }

        $scheduledValue = trim((string) ($session->waktu_session ?? ''));
        if ($scheduledValue !== '') {
            if (preg_match('/\(([^)]+)\)/', $scheduledValue, $match)) {
                $parsed = trim($match[1]);
                if ($parsed !== '') {
                    return $parsed;
                }
            }
        }

        return '-';
    }

    private static function formatDurationMinutes(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        if ($hours > 0 && $remainingMinutes > 0) {
            return $hours.' Jam '.$remainingMinutes.' Menit';
        }

        if ($hours > 0) {
            return $hours.' Jam';
        }

        return $remainingMinutes.' Menit';
    }

    public static function resolveSessionCourtDisplay($courts): string
    {
        if (empty($courts)) {
            return 'Court 1';
        }

        $names = [];
        if (is_iterable($courts)) {
            foreach ($courts as $court) {
                $name = is_string($court)
                    ? $court
                    : ($court->nama_court ?? ($court['nama_court'] ?? ($court->court_name ?? ($court['court_name'] ?? null))));
                if (! empty($name) && ! in_array(trim($name), $names, true)) {
                    $names[] = trim($name);
                }
            }
        }

        if (empty($names)) {
            return 'Court 1';
        }

        if (count($names) === 1) {
            return $names[0];
        }

        if (count($names) === 2) {
            return $names[0].' & '.$names[1];
        }

        return implode(', ', array_slice($names, 0, -1)).' & '.end($names);
    }

    public function index(Request $request)
    {
        $selectedSport = $request->query('sport', 'all');
        $selectedStatus = $request->query('status', 'all'); // 'all', 'upcoming', 'live', 'finished'
        $selectedSlots = $request->query('slots', 'all'); // 'all', 'available'
        $selectedTime = $request->query('time', 'all'); // 'all', 'today', 'tomorrow', 'this_week'
        $activeTab = $request->query('tab', 'all'); // 'all', 'joined', 'hosted', 'venue'
        $search = trim($request->query('q', $request->query('search', '')));

        $user = Auth::user();
        $userId = $user ? $user->user_id : null;
        $userEmail = $user ? strtolower(trim($user->email ?? '')) : null;
        $userName = $user ? strtolower(trim($user->nama ?? '')) : null;
        $isAdmin = $user?->role === 'admin';

        $ownedVenueIds = [];
        if ($user) {
            $ownedVenueIds = Venue::where('owner_user_id', $userId)->pluck('venue_id')->toArray();
        }

        $startOfToday = now()->startOfDay()->toDateTimeString();

        // Optimized SQL query: eager load drawings and matches to eliminate N+1 queries
        $sessionQuery = SessionModel::with([
            'sport',
            'venue',
            'courts',
            'players.user',
            'host',
            'drawings.matchFormat',
            'drawings.matches',
        ]);

        // Push sport filter to SQL
        if ($selectedSport !== 'all') {
            $sessionQuery->whereHas('sport', function ($q) use ($selectedSport) {
                $q->whereRaw('LOWER(nama_sport) = ?', [strtolower($selectedSport)]);
            });
        }

        // Push search filter directly to SQL (nama_session, venue, host, court, sport)
        if ($search !== '') {
            $searchLower = '%'.strtolower($search).'%';
            $sessionQuery->where(function ($q) use ($searchLower) {
                $q->whereRaw('LOWER(nama_session) LIKE ?', [$searchLower])
                    ->orWhereHas('venue', function ($vq) use ($searchLower) {
                        $vq->whereRaw('LOWER(nama_venue) LIKE ?', [$searchLower]);
                    })
                    ->orWhereHas('host', function ($hq) use ($searchLower) {
                        $hq->whereRaw('LOWER(nama) LIKE ?', [$searchLower]);
                    })
                    ->orWhereHas('courts', function ($cq) use ($searchLower) {
                        $cq->whereRaw('LOWER(nama_court) LIKE ?', [$searchLower]);
                    })
                    ->orWhereHas('sport', function ($sq) use ($searchLower) {
                        $sq->whereRaw('LOWER(nama_sport) LIKE ?', [$searchLower]);
                    });
            });
        }

        // Push status filter directly to SQL
        if ($selectedStatus === 'upcoming') {
            $sessionQuery->whereNotIn(DB::raw('LOWER(status_session)'), ['finished', 'completed', 'selesai', 'in_progress', 'in progress', 'live']);
        } elseif ($selectedStatus === 'live') {
            $sessionQuery->whereIn(DB::raw('LOWER(status_session)'), ['in_progress', 'in progress', 'live']);
        } elseif ($selectedStatus === 'finished') {
            $sessionQuery->whereIn(DB::raw('LOWER(status_session)'), ['finished', 'completed', 'selesai']);
        }

        // Push date/time filter directly to SQL
        if ($selectedTime === 'today') {
            $sessionQuery->whereDate('datetime', Carbon::today());
        } elseif ($selectedTime === 'tomorrow') {
            $sessionQuery->whereDate('datetime', Carbon::tomorrow());
        } elseif ($selectedTime === 'this_week') {
            $sessionQuery->whereBetween('datetime', [
                Carbon::today()->startOfDay(),
                Carbon::today()->addDays(7)->endOfDay(),
            ]);
        }

        $sessionQuery->orderByRaw("CASE WHEN status_session NOT IN ('Finished', 'Completed') AND datetime >= ? THEN 0 ELSE 1 END", [$startOfToday])
            ->orderByRaw("CASE WHEN status_session NOT IN ('Finished', 'Completed') AND datetime >= ? THEN datetime END ASC", [$startOfToday])
            ->orderBy('datetime', 'desc');

        if ($search === '') {
            $cacheVersion = (int) Cache::get('games.list_version', 1);
            $cacheKey = 'games.list_'.$cacheVersion.'_'.md5("{$selectedSport}_{$selectedStatus}_{$selectedTime}");
            $allDbSessions = Cache::remember($cacheKey, 20, fn () => $sessionQuery->get());
        } else {
            $allDbSessions = $sessionQuery->get();
        }

        $allMappedGames = $allDbSessions->map(function ($s) use ($userId, $userEmail, $userName, $ownedVenueIds, $isAdmin) {
            $joinedCount = $s->players->count();
            $quota = (int) ($s->jumlah_pemain ?? 6);
            $slotLeft = max(0, $quota - $joinedCount);
            $statusLower = strtolower(trim((string) ($s->status_session ?? '')));
            $isFinished = in_array($statusLower, ['finished', 'completed', 'selesai'], true);
            $isLive = ! $isFinished && in_array($statusLower, ['in_progress', 'in progress', 'live'], true);
            $isUpcoming = ! $isFinished && ! $isLive;
            $isAvailable = ! $isFinished && $slotLeft > 0;
            $status = self::resolveSessionStatus($s, $slotLeft);

            // Check if hosted by logged-in user
            $isHostedByMe = false;
            if ($userId && $s->host_user_id == $userId) {
                $isHostedByMe = true;
            } elseif ($userName && $s->host && strtolower(trim($s->host->nama ?? '')) === $userName) {
                $isHostedByMe = true;
            }

            // Check if joined by logged-in user
            $isJoinedByMe = false;
            if ($userId || $userEmail || $userName) {
                $isJoinedByMe = $s->players->contains(function ($p) use ($userId, $userEmail, $userName) {
                    if ($userId && $p->user_id && $p->user_id == $userId) {
                        return true;
                    }
                    if ($userEmail && $p->email && strtolower(trim($p->email)) === $userEmail) {
                        return true;
                    }
                    if ($userName && $p->nama && strtolower(trim($p->nama)) === $userName) {
                        return true;
                    }

                    return false;
                });
            }

            // Check if match session takes place in a venue owned by this user
            $isAtMyVenue = in_array($s->venue_id, $ownedVenueIds);

            $formatString = 'Americano';
            $dbDrawing = $s->relationLoaded('drawings') ? $s->drawings->first() : Drawing::where('session_id', $s->session_id)->with('matchFormat')->first();
            if ($dbDrawing && $dbDrawing->matchFormat) {
                $formatString = $dbDrawing->matchFormat->nama_format;
            }
            if (! str_contains(strtolower($formatString), 'team')) {
                $jenis = $s->jenis_permainan ?? 'Double';
                $formatString .= ' / '.$jenis;
            }

            return [
                'id' => $s->session_id,
                'title' => $s->nama_session,
                'sport' => $s->sport->nama_sport ?? 'Padel',
                'venue_id' => $s->venue_id,
                'venue_name' => $s->venue->nama_venue ?? 'Arena Olahraga',
                'court_name' => self::resolveSessionCourtDisplay($s->courts),
                'date' => $s->datetime ? $s->datetime->format('Y-m-d') : date('Y-m-d'),
                'time' => self::resolveSessionDisplayTime($s),
                'duration' => self::resolveSessionDuration($s),
                'quota' => $quota,
                'joined_count' => $joinedCount,
                'status' => $status,
                'is_finished' => $isFinished,
                'is_live' => $isLive,
                'is_upcoming' => $isUpcoming,
                'is_available' => $isAvailable,
                'can_delete' => $isAdmin,
                'level_recommendation' => 'All Level Welcome',
                'match_format' => $formatString,
                'scoring_system' => $s->scoring_system ?? 'Total of 3',
                'is_hosted_by_me' => $isHostedByMe,
                'is_joined_by_me' => $isJoinedByMe,
                'is_at_my_venue' => $isAtMyVenue,
                'host' => [
                    'name' => $s->host->nama ?? 'Host Matcha',
                    'role' => 'Host Game',
                    'level' => 'Intermediate',
                    'phone' => $s->host->no_hp ?? '-',
                    'avatar' => $s->host->foto ?? null,
                ],
                'participants' => $s->players->map(function ($p) {
                    return [
                        'name' => $p->nama,
                        'gender' => $p->gender ?? 'Male',
                        'age' => $p->usia,
                        'level' => $p->level ?? 'Intermediate',
                        'is_member' => ! empty($p->user_id),
                        'phone' => $p->no_hp,
                        'avatar' => $p->user->foto ?? ($p->foto ?? null),
                    ];
                })->toArray(),
                'drawing' => null,
            ];
        });

        // Search filtering across title, venue, court, and host name
        if ($search !== '') {
            $searchLower = strtolower($search);
            $allMappedGames = $allMappedGames->filter(function ($g) use ($searchLower) {
                $inTitle = str_contains(strtolower($g['title'] ?? ''), $searchLower);
                $inVenue = str_contains(strtolower($g['venue_name'] ?? ''), $searchLower);
                $inCourt = str_contains(strtolower($g['court_name'] ?? ''), $searchLower);
                $inHost = str_contains(strtolower($g['host']['name'] ?? ''), $searchLower);
                $inSport = str_contains(strtolower($g['sport'] ?? ''), $searchLower);

                return $inTitle || $inVenue || $inCourt || $inHost || $inSport;
            });
        }

        // Filter Status
        if ($selectedStatus !== 'all') {
            $allMappedGames = $allMappedGames->filter(function ($g) use ($selectedStatus) {
                if ($selectedStatus === 'upcoming') {
                    return $g['is_upcoming'] ?? false;
                }
                if ($selectedStatus === 'live') {
                    return $g['is_live'] ?? false;
                }
                if ($selectedStatus === 'finished') {
                    return $g['is_finished'] ?? false;
                }

                return true;
            });
        }

        // Filter Available Slots
        if ($selectedSlots === 'available') {
            $allMappedGames = $allMappedGames->filter(function ($g) {
                return $g['is_available'] ?? false;
            });
        }

        // Filter Time / Date
        if ($selectedTime !== 'all') {
            $today = Carbon::today()->format('Y-m-d');
            $tomorrow = Carbon::tomorrow()->format('Y-m-d');
            $next7Days = Carbon::today()->addDays(7)->format('Y-m-d');

            $allMappedGames = $allMappedGames->filter(function ($g) use ($selectedTime, $today, $tomorrow, $next7Days) {
                $gameDate = $g['date'] ?? null;
                if (! $gameDate) {
                    return false;
                }
                if ($selectedTime === 'today') {
                    return $gameDate === $today;
                }
                if ($selectedTime === 'tomorrow') {
                    return $gameDate === $tomorrow;
                }
                if ($selectedTime === 'this_week') {
                    return $gameDate >= $today && $gameDate <= $next7Days;
                }

                return true;
            });
        }

        // Tab counts (reflecting search & filter results)
        $countAll = $allMappedGames->count();
        $countJoined = $allMappedGames->where('is_joined_by_me', true)->count();
        $countHosted = $allMappedGames->where('is_hosted_by_me', true)->count();
        $countVenue = $allMappedGames->where('is_at_my_venue', true)->count();

        // Apply active tab filter
        if ($activeTab === 'joined') {
            $filteredGames = $allMappedGames->where('is_joined_by_me', true)->values();
        } elseif ($activeTab === 'hosted') {
            $filteredGames = $allMappedGames->where('is_hosted_by_me', true)->values();
        } elseif ($activeTab === 'venue') {
            $filteredGames = $allMappedGames->where('is_at_my_venue', true)->values();
        } else {
            $filteredGames = $allMappedGames->values();
        }

        $games = $filteredGames;

        $hasActiveFilter = ($selectedStatus !== 'all') || ($selectedSlots === 'available') || ($selectedTime !== 'all');

        return view('games.index', compact(
            'games',
            'search',
            'selectedSport',
            'selectedStatus',
            'selectedSlots',
            'selectedTime',
            'hasActiveFilter',
            'activeTab',
            'countAll',
            'countJoined',
            'countHosted',
            'countVenue',
            'ownedVenueIds'
        ));
    }

    public function create()
    {
        // PENYESUAIAN: Cek flag is_host
        if (! Auth::user()->is_host) {
            return redirect()->route('player.profile', ['notice' => 'host_required'])
                ->with('info', 'Silakan aktifkan Mode Host pada kartu di bawah ini untuk mulai membuat sesi mabar.');
        }

        $venues = Venue::with('courts.sport')->get();

        if ($venues->isEmpty()) {
            $venues = MatchaDummyDataService::getVenues();
        }

        $hostPlayer = Player::where('user_id', Auth::id())->first();

        return view('games.create', compact('venues', 'hostPlayer'));
    }

    public function searchPlayers(Request $request)
    {
        $search = $request->query('search', '');

        $players = Player::query()
            ->with('user:user_id,foto')
            ->where(function ($query) use ($search) {
                $query->whereRaw('LOWER(nama) LIKE ?', ['%'.mb_strtolower($search).'%']);
            })
            ->orderBy('nama')
            ->orderBy('player_id')
            ->get([
                'player_id',
                'user_id',
                'nama',
                'gender',
                'level',
                'foto',
            ])
            ->groupBy(function (Player $player): string {
                if ($player->user_id !== null) {
                    return 'user:'.$player->user_id;
                }

                $normalizedName = preg_replace('/\s+/u', ' ', mb_strtolower(trim((string) $player->nama)));

                return 'guest:'.($normalizedName ?? '');
            })
            ->map(function ($group): Player {
                return $group->first(fn (Player $player): bool => ! empty($player->foto))
                    ?? $group->first();
            })
            ->take(20)
            ->values()
            ->map(fn (Player $player): array => $player->only([
                'player_id',
                'nama',
                'gender',
                'level',
                'foto',
            ]));

        return response()->json($players);
    }

    public function store(Request $request)
    {
        // PENYESUAIAN: Cek flag is_host
        if (! Auth::user()->is_host) {
            return redirect()->route('player.profile')
                ->with('error', 'Akses ditolak: Silakan aktifkan Mode Host di halaman profil Anda terlebih dahulu.');
        }

        // Tentukan mode Single/Double untuk Americano
        $jenisPermainan = $request->input('jenis_permainan', 'Double');
        $isSingleMode = strtolower($jenisPermainan) === 'single'
                          && str_contains(strtolower($request->input('format', '')), 'americano');
        $minPlayers = $isSingleMode ? 2 : 4;

        $request->validate([
            'nama_session' => 'required|string|max:255',
            'sport' => 'required|in:Padel,Tennis',
            'format' => 'required|string',
            'num_courts' => 'required|integer|min:1|max:4',
            'venue_id' => 'required|integer|exists:tb_venue,venue_id',
            'scoring_system' => ['required', 'string', Rule::in(ScoringService::getAllowedNewScoringSystems())],
            'rank_by' => 'required|in:point,win',
            'jenis_permainan' => 'nullable|in:Single,Double',

            'players' => "required|array|min:{$minPlayers}",

            'players.*.player_id' => 'nullable|integer|exists:tb_player,player_id',
            'players.*.name' => 'required|string|max:255',
            'players.*.gender' => 'required|in:Male,Female',
            'players.*.level' => 'required|string|max:50',
            'players.*.type' => 'required|in:Host,Member,Guest',
        ], [
            'scoring_system.in' => 'Sistem skor yang dipilih tidak valid. Pilih skoring standar (2–12 game), total poin tetap, atau target poin selisih dua.',
        ]);

        // Validasi format Team Americano: Wajib Genap (2 pemain per tim)
        if (str_contains(strtolower($request->format), 'team') && count($request->players) % 2 !== 0) {
            $msg = 'Jumlah pemain Team Americano harus genap (4, 6, 8, dst) karena setiap tim terdiri dari 2 orang pasangan tetap.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->withInput()->withErrors(['players' => $msg]);
        }

        try {
            DB::beginTransaction();

            // 1. Cari sport berdasarkan nama
            $sport = Sport::where('nama_sport', $request->sport)->first();

            if (! $sport) {
                throw new \Exception("Sport {$request->sport} tidak ditemukan.");
            }

            // 2. Cari court yang tersedia sesuai venue + sport
            $courts = Court::where('venue_id', $request->venue_id)
                ->where('sport_id', $sport->sport_id)
                ->where('status_ketersediaan', 'Available')
                ->take((int) $request->num_courts)
                ->get();

            if ($courts->count() < (int) $request->num_courts) {
                throw new \Exception(
                    'Court yang tersedia tidak mencukupi. '.
                    "Dibutuhkan {$request->num_courts} court, ".
                    "tetapi hanya tersedia {$courts->count()}."
                );
            }

            $scheduledDate = $request->input('tanggal') ?: now()->toDateString();
            $scheduledTime = $request->input('jam') ?: now()->format('H:i');

            // 3. Buat session
            $session = SessionModel::create([
                'host_user_id' => Auth::id(),
                'sport_id' => $sport->sport_id,
                'venue_id' => $request->venue_id,
                'nama_session' => $request->nama_session,
                'scoring_system' => $request->scoring_system ?? 'Standard 6',
                'waktu_session' => $scheduledTime.' WIB',
                'datetime' => $scheduledDate.' '.$scheduledTime.':00',
                'status_session' => 'Ready for Drawing',
                'jumlah_pemain' => (string) count($request->players),
                'jenis_permainan' => $jenisPermainan,
            ]);
            if (SchemaCache::hasColumn('tb_session', 'rank_by')) {
                $session->update(['rank_by' => $request->input('rank_by', 'point')]);
            }

            // 4. Hubungkan court ke session
            $session->courts()->sync($courts->pluck('court_id'));

            // 5. Hubungkan players ke session
            $playerIds = [];

            foreach ($request->players as $playerData) {

                // HOST
                if ($playerData['type'] === 'Host') {

                    // Host harus menggunakan player milik akun yang sedang login
                    $player = Player::where('user_id', Auth::id())->first();

                    if (! $player) {
                        throw new \Exception(
                            'Data player untuk akun host belum ditemukan.'
                        );
                    }
                }

                // MEMBER
                elseif ($playerData['type'] === 'Member') {

                    // Ambil player yang dipilih dari database
                    $player = Player::find($playerData['player_id']);

                    if (! $player) {
                        throw new \Exception(
                            "Player {$playerData['name']} tidak ditemukan di database."
                        );
                    }
                }

                // GUEST
                else {
                    $player = Player::create([
                        'user_id' => null,
                        'nama' => $playerData['name'],
                        'gender' => $playerData['gender'],
                        'level' => $playerData['level'],
                    ]);
                }

                // Hindari player yang sama masuk dua kali
                if (in_array($player->player_id, $playerIds)) {
                    throw new \Exception(
                        "Player {$player->nama} tidak boleh ditambahkan lebih dari satu kali."
                    );
                }

                $playerIds[] = $player->player_id;
            }

            // 6. Hubungkan semua player ke session
            $session->players()->sync($playerIds);

            // 7. Simpan drawing awal ke tb_drawing dengan match_format_id yang sesuai
            $formatId = MatchFormat::resolveIdForFormat($request->format);
            Drawing::create([
                'session_id' => $session->session_id,
                'match_format_id' => $formatId,
                'tanggal_drawing' => now()->toDateString(),
                'jam_drawing' => now()->format('H:i:s'),
            ]);

            DB::commit();

            // 8. Redirect ke drawing (support JSON untuk form wizard AJAX)
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Game berhasil dibuat. Drawing siap dilakukan!',
                    'redirect' => route('games.drawing', [
                        'id' => $session->session_id,
                        'format' => $request->format,
                    ]),
                ]);
            }

            return redirect()
                ->route('games.drawing', [
                    'id' => $session->session_id,
                    'format' => $request->format,
                ])
                ->with('success', 'Game berhasil dibuat. Drawing siap dilakukan!');

        } catch (\Exception $e) {

            DB::rollBack();

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal membuat game: '.$e->getMessage(),
                ], 422);
            }

            return back()
                ->withInput()
                ->withErrors([
                    'error' => 'Gagal membuat game: '.$e->getMessage(),
                ]);
        }
    }

    public function createSchedule()
    {
        // PENYESUAIAN: Cek flag is_host
        if (! Auth::user()->is_host) {
            return redirect()->route('player.profile', ['notice' => 'host_required'])
                ->with('info', 'Silakan aktifkan Mode Host pada kartu di bawah ini untuk mulai membuat sesi mabar.');
        }

        $venues = Venue::with(['courts.sport', 'availabilities'])->get();
        $sports = Sport::all();

        return view('games.schedule', compact('venues', 'sports'));
    }

    public function storeSchedule(Request $request)
    {
        // PENYESUAIAN: Cek flag is_host
        if (! Auth::user()->is_host) {
            return redirect()->route('player.profile')
                ->with('error', 'Akses ditolak: Silakan aktifkan Mode Host di halaman profil Anda terlebih dahulu.');
        }

        // Kegiatan dari booking: venue, court, tanggal, jam & durasi diambil dari booking (bukan dari input form).
        $booking = null;
        if ($request->filled('booking_id')) {
            $booking = Booking::with(['court', 'slots', 'session'])->find((int) $request->booking_id);
            if (! $booking || (int) $booking->user_id !== (int) Auth::id() || $booking->status !== 'aktif') {
                return back()->withInput()->withErrors(['booking_id' => 'Booking tidak ditemukan atau sudah dibatalkan.']);
            }
            if ($booking->session) {
                return back()->withInput()->withErrors(['booking_id' => 'Booking ini sudah punya kegiatan.']);
            }
            if (app(BookingService::class)->startsAt($booking)->lte(now())) {
                return back()->withInput()->withErrors(['booking_id' => 'Jadwal booking ini sudah lewat.']);
            }

            $time = app(BookingService::class)->sessionTime($booking);
            $request->merge([
                'venue_id' => $booking->court->venue_id,
                'court_ids' => [$booking->court_id],
                'court_id' => null,
                'sport_id' => $booking->court->sport_id ?? $request->input('sport_id'),
                'tanggal' => $time['tanggal'],
                'jam' => $time['jam'],
                'durasi' => $time['durasi'],
            ]);
        }

        $request->validate([
            'booking_id' => 'nullable|integer',
            'jenis_kegiatan' => ['nullable', Rule::in(SessionModel::JENIS_KEGIATAN)],
            'nama_session' => 'required|string|max:255',
            'sport_id' => 'required|integer|exists:tb_sport,sport_id',
            'format' => ['nullable', Rule::in(['Americano', 'Team Americano', 'Mexicano', 'Team Mexicano', 'Undian Bebas'])],
            'scoring_system' => ['nullable', 'string', Rule::in(ScoringService::getAllowedNewScoringSystems())],
            'venue_id' => 'required|integer|exists:tb_venue,venue_id',
            'court_id' => 'nullable|integer|exists:tb_court,court_id',
            'court_ids' => 'nullable|array|min:1',
            'court_ids.*' => 'integer|exists:tb_court,court_id',
            'tanggal' => 'required|date|after_or_equal:today',
            'jam' => 'required|string',
            'durasi' => 'required|string',
            'jumlah_pemain' => 'required|integer|min:2',
            'jenis_permainan' => 'nullable|in:Single,Double',
            'level_rekomendasi' => 'nullable|string',
            'deskripsi' => 'nullable|string',
        ], [
            'scoring_system.in' => 'Sistem skor yang dipilih tidak valid. Pilih skoring standar (2–12 game), total poin tetap, atau target poin selisih dua.',
        ]);

        $format = $request->input('format', 'Americano');
        $isTeamFormat = str_contains(strtolower($format), 'team');
        $scoringSystem = $request->input('scoring_system', 'Standard 6');
        // Single (1v1) hanya untuk Americano, sama seperti wizard Game Manual
        $jenisPermainan = $format === 'Americano' ? $request->input('jenis_permainan', 'Double') : 'Double';
        $isSingle = strtolower($jenisPermainan) === 'single';
        $jumlahPemain = (int) $request->input('jumlah_pemain');

        // Constraint Validations:
        // 1. Format tim (Team Americano / Team Mexicano): Wajib Genap dan minimal 4
        if ($isTeamFormat && ($jumlahPemain % 2 !== 0 || $jumlahPemain < 4)) {
            return back()->withInput()->withErrors([
                'jumlah_pemain' => "Kuota pemain {$format} harus berjumlah genap (minimal 4 pemain) karena setiap tim terdiri dari 2 orang pasangan tetap.",
            ]);
        }

        // 2. Americano Single: Minimal 2
        if ($isSingle && $jumlahPemain < 2) {
            return back()->withInput()->withErrors([
                'jumlah_pemain' => 'Kuota pemain Americano Single minimal 2 orang.',
            ]);
        }

        // 3. Format Double lain: Minimal 4
        if (! $isSingle && ! $isTeamFormat && $jumlahPemain < 4) {
            return back()->withInput()->withErrors([
                'jumlah_pemain' => "Kuota pemain {$format} Double minimal 4 orang.",
            ]);
        }

        // 3. Validasi Jam Operasional & Hari Buka Venue
        $venue = Venue::find($request->venue_id);
        if ($venue) {
            if (! empty($venue->jam_operasional) && preg_match('/(\d{1,2}:\d{2})\s*-\s*(\d{1,2}:\d{2})/', $venue->jam_operasional, $matches)) {
                $pad = function ($t) {
                    $parts = explode(':', trim($t));

                    return sprintf('%02d:%02d', (int) ($parts[0] ?? 0), (int) ($parts[1] ?? 0));
                };
                $jamBuka = $pad($matches[1]);
                $jamTutup = $pad($matches[2]);
                $jamInput = $pad($request->jam);

                if ($jamBuka <= $jamTutup) {
                    if ($jamInput < $jamBuka || $jamInput > $jamTutup) {
                        return back()->withInput()->withErrors([
                            'jam' => "Jam mulai ({$jamInput}) harus berada dalam jam operasional venue ({$jamBuka} - {$jamTutup} WIB).",
                        ]);
                    }
                }
            }

            if (! empty($venue->hari_buka)) {
                $hariBuka = strtolower($venue->hari_buka);
                $dayOfWeek = Carbon::parse($request->tanggal)->dayOfWeek;

                if (str_contains($hariBuka, 'senin - jumat') && ($dayOfWeek === 0 || $dayOfWeek === 6)) {
                    return back()->withInput()->withErrors([
                        'tanggal' => "Venue {$venue->nama_venue} hanya beroperasi pada hari kerja ({$venue->hari_buka}). Tanggal yang Anda pilih adalah akhir pekan.",
                    ]);
                }

                if (str_contains($hariBuka, 'senin - sabtu') && $dayOfWeek === 0) {
                    return back()->withInput()->withErrors([
                        'tanggal' => "Venue {$venue->nama_venue} libur pada hari Minggu ({$venue->hari_buka}).",
                    ]);
                }

                if (str_contains($hariBuka, 'sabtu & minggu') && ($dayOfWeek >= 1 && $dayOfWeek <= 5)) {
                    return back()->withInput()->withErrors([
                        'tanggal' => "Venue {$venue->nama_venue} hanya beroperasi pada akhir pekan ({$venue->hari_buka}).",
                    ]);
                }
            }
        }

        try {
            DB::beginTransaction();

            $waktuSession = "{$request->jam} WIB ({$request->durasi})";
            $dateTime = "{$request->tanggal} {$request->jam}:00";

            $session = SessionModel::create([
                'host_user_id' => Auth::id(),
                'sport_id' => $request->sport_id,
                'venue_id' => $request->venue_id,
                'nama_session' => $request->nama_session,
                'scoring_system' => $scoringSystem,
                'waktu_session' => $waktuSession,
                'datetime' => $dateTime,
                'status_session' => 'Open',
                'jumlah_pemain' => (string) $jumlahPemain,
                'jenis_permainan' => $jenisPermainan,
            ] + ($booking ? [
                'booking_id' => $booking->booking_id,
                'jenis_kegiatan' => $request->input('jenis_kegiatan', 'Mabar'),
            ] : []));

            // 2. Attach courts (mendukung multi-court atau single-court)
            $courtIds = [];
            if ($request->has('court_ids') && is_array($request->court_ids) && count($request->court_ids) > 0) {
                $courtIds = array_values(array_filter(array_map('intval', $request->court_ids)));
            } elseif ($request->filled('court_id')) {
                $courtIds = [(int) $request->court_id];
            }

            if (empty($courtIds)) {
                return back()->withInput()->withErrors([
                    'court_id' => 'Pilih minimal satu court / lapangan untuk sesi mabar ini.',
                ]);
            }

            $session->courts()->sync($courtIds);

            // 3. Attach host ke session players jika opsi (+ Add Yourself) dicentang
            if ($request->boolean('include_host_as_player')) {
                $player = Player::where('user_id', Auth::id())
                    ->orWhere('email', Auth::user()->email)
                    ->first();

                if (! $player) {
                    $player = Player::create([
                        'user_id' => Auth::id(),
                        'nama' => Auth::user()->nama,
                        'gender' => 'Male',
                        'level' => 'Intermediate',
                        'rating' => 3.0,
                        'no_hp' => Auth::user()->no_hp ?? null,
                        'email' => Auth::user()->email,
                    ]);
                }

                $session->players()->attach($player->player_id);
            }

            // 4. Inisialisasi tb_drawing dengan match_format_id sesuai format yang dipilih
            Drawing::create([
                'session_id' => $session->session_id,
                'match_format_id' => MatchFormat::resolveIdForFormat($format),
                'tanggal_drawing' => now()->toDateString(),
                'jam_drawing' => now()->format('H:i:s'),
            ]);

            DB::commit();
            $this->invalidateSessionListCache();

            if ($booking) {
                return redirect()->route('games.show', $session->session_id)->with('toast', 'Kegiatan berhasil dibuat dari booking kamu! 🎉');
            }

            return redirect()->route('games.index')->with('toast', 'Sesi mabar baru berhasil dibuat dan dipublikasikan! 🎉');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->withErrors([
                'error' => 'Gagal membuat sesi mabar: '.$e->getMessage(),
            ]);
        }
    }

    public function show($id)
    {
        $dbSession = SessionModel::with(['sport', 'venue', 'courts', 'players.user', 'host'])->findOrFail((int) $id);

        $payload = $this->buildGameDetailPayload($dbSession);

        return view('games.show', array_merge($payload, [
            'shareUrl' => $payload['game']['share_url'],
        ]));
    }

    /**
     * Tampilkan detail jadwal mabar dari link share publik yang aman.
     */
    public function sharePublicView($token)
    {
        $dbSession = SessionModel::with(['sport', 'venue', 'courts', 'players.user', 'host'])
            ->where('share_token', $token)
            ->first();

        if (! $dbSession) {
            abort(404, 'Jadwal mabar tidak ditemukan atau link sudah tidak berlaku.');
        }

        $payload = $this->buildGameDetailPayload($dbSession);

        return view('games.share', array_merge($payload, [
            'shareUrl' => $payload['game']['share_url'],
            'isPublicShare' => true,
        ]));
    }

    /**
     * Helper untuk memetakan payload detail sesi mabar secara konsisten antara halaman show dan share.
     */
    private function buildGameDetailPayload(SessionModel $dbSession): array
    {
        $quota = (int) ($dbSession->jumlah_pemain ?? 6);
        $joinedCount = $dbSession->players->count();
        $slotLeft = max(0, $quota - $joinedCount);
        $status = self::resolveSessionStatus($dbSession, $slotLeft);

        $formatString = 'Americano';
        $dbDrawing = Drawing::where('session_id', $dbSession->session_id)->with('matchFormat')->first();
        if ($dbDrawing && $dbDrawing->matchFormat) {
            $formatString = $dbDrawing->matchFormat->nama_format;
        }
        if (! str_contains(strtolower($formatString), 'team')) {
            $jenis = $dbSession->jenis_permainan ?? 'Double';
            $formatString .= ' / '.$jenis;
        }

        $isFinished = ($dbSession->status_session === 'Finished') || str_contains(strtolower($status), 'selesai');

        $isHost = false;
        $isJoinedByMe = false;
        if (Auth::check()) {
            $user = Auth::user();
            $isHost = ((int) $user->user_id === (int) $dbSession->host_user_id);
            $userId = $user->user_id;
            $userEmail = strtolower(trim($user->email ?? ''));
            $userName = strtolower(trim($user->nama ?? ''));

            $isJoinedByMe = $dbSession->players->contains(function ($p) use ($userId, $userEmail, $userName) {
                if ($userId && $p->user_id && $p->user_id == $userId) {
                    return true;
                }
                if ($userEmail && $p->email && strtolower(trim($p->email)) === $userEmail) {
                    return true;
                }
                if ($userName && $p->nama && strtolower(trim($p->nama)) === $userName) {
                    return true;
                }

                return false;
            });
        }

        $hasDrawingStarted = in_array(strtolower($dbSession->status_session ?? ''), ['in progress', 'in_progress', 'live', 'playing', 'finished', 'completed', 'selesai']);
        if (! $hasDrawingStarted && SchemaCache::hasTable('tb_match') && SchemaCache::hasTable('tb_drawing')) {
            try {
                $hasDrawingStarted = GameMatch::whereHas('drawing', function ($q) use ($dbSession) {
                    $q->where('session_id', $dbSession->session_id);
                })->exists();
            } catch (\Throwable $e) {
                $hasDrawingStarted = false;
            }
        }

        $shareToken = $dbSession->ensureShareToken();
        $shareUrl = route('games.share', ['token' => $shareToken]);

        $game = [
            'id' => $dbSession->session_id,
            'title' => $dbSession->nama_session,
            'sport' => $dbSession->sport->nama_sport ?? 'Padel',
            'venue_id' => $dbSession->venue_id,
            'venue_name' => $dbSession->venue->nama_venue ?? 'Arena Olahraga',
            'court_name' => self::resolveSessionCourtDisplay($dbSession->courts),
            'date' => $dbSession->datetime ? $dbSession->datetime->format('Y-m-d') : date('Y-m-d'),
            'time' => self::resolveSessionDisplayTime($dbSession),
            'duration' => self::resolveSessionDuration($dbSession),
            'quota' => $quota,
            'joined_count' => $joinedCount,
            'status' => $status,
            'is_finished' => $isFinished,
            'is_host' => $isHost,
            'has_drawing_started' => $hasDrawingStarted,
            'level_recommendation' => 'All Level Welcome',
            'match_format' => $formatString,
            'scoring_system' => $dbSession->scoring_system ?? 'Total of 3',
            'share_token' => $shareToken,
            'share_url' => $shareUrl,
            'host' => [
                'name' => $dbSession->host->nama ?? 'Host Matcha',
                'role' => 'Host Game',
                'level' => 'Intermediate',
                'phone' => $dbSession->host->no_hp ?? '-',
                'avatar' => $dbSession->host->foto ?? null,
            ],
            'participants' => $dbSession->players->map(function ($p) {
                return [
                    'name' => $p->nama,
                    'gender' => $p->gender ?? 'Male',
                    'age' => $p->usia,
                    'level' => $p->level ?? 'Intermediate',
                    'is_member' => ! empty($p->user_id),
                    'phone' => $p->no_hp,
                    'avatar' => $p->user->foto ?? ($p->foto ?? null),
                ];
            })->toArray(),
            'drawing' => null,
            'is_joined_by_me' => $isJoinedByMe,
        ];

        return [
            'game' => $game,
            'isFinished' => $isFinished,
            'isHost' => $isHost,
            'hasDrawingStarted' => $hasDrawingStarted,
            'isJoinedByMe' => $isJoinedByMe,
        ];
    }

    /**
     * Handle link share sesi mabar (/games/share/{token}).
     * Jika token valid, arahkan ke detail sesi. Jika token tidak valid / expired, tampilkan halaman khusus yang ramah.
     */
    public function share($token)
    {
        $cleanToken = trim((string) $token);
        if ($cleanToken === '') {
            return response()->view('games.share_invalid', [], 404);
        }

        try {
            $session = SessionModel::where('share_token', $cleanToken)->first();
            if (! $session) {
                return response()->view('games.share_invalid', [], 404);
            }

            $statusLower = strtolower(trim((string) ($session->status_session ?? '')));
            if (in_array($statusLower, ['finished', 'completed', 'selesai'], true)) {
                return redirect()->route('scoring.recap', $session->session_id);
            }

            return redirect()->route('games.show', $session->session_id);
        } catch (\Throwable $e) {
            return response()->view('games.share_invalid', [], 404);
        }
    }

    /**
     * Gabung ke sesi mabar dan hubungkan pemain ke tb_session_player di database Supabase.
     */
    public function joinSession($id, Request $request)
    {
        $session = null;
        try {
            $session = SessionModel::with('players')->find((int) $id);
        } catch (\Throwable $e) {
            $session = null;
        }

        if (! $session) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi mabar tidak ditemukan atau ID sesi tidak valid.',
                ], 404);
            }

            return redirect()->route('games.index')->with('error', 'Sesi mabar tidak ditemukan atau ID sesi tidak valid.');
        }

        $statusLower = strtolower($session->status_session ?? '');
        $quota = (int) ($session->jumlah_pemain ?? 6);
        $currentJoined = $session->players->count();
        $slotLeft = max(0, $quota - $currentJoined);

        // Tutup pendaftaran jika sesi sudah selesai atau pertandingan sudah berlangsung dan kuota sudah penuh
        if (in_array($statusLower, ['completed', 'finished', 'cancelled']) || ($slotLeft === 0 && in_array($statusLower, ['in progress', 'in_progress']))) {
            $statusMsg = $statusLower === 'cancelled'
                ? 'Pendaftaran ditutup: Sesi mabar ini telah dibatalkan oleh Host.'
                : 'Pendaftaran ditutup: Sesi mabar ini sudah berlangsung atau telah selesai.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $statusMsg,
                ], 422);
            }

            return back()->with('error', $statusMsg);
        }

        if ($currentJoined >= $quota) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Slot untuk sesi mabar ini sudah penuh!',
                ], 422);
            }

            return back()->with('error', 'Slot untuk sesi mabar ini sudah penuh!');
        }

        $request->validate([
            'nama' => Auth::check() ? 'nullable|string|max:255' : 'required|string|max:255',
            'gender' => 'nullable|in:Male,Female',
            'usia' => 'nullable|integer|min:10|max:90',
            'level' => 'nullable|string|max:50',
        ], [
            'nama.required' => 'Nama pemain wajib diisi untuk bergabung ke sesi mabar.',
            'usia.integer' => 'Usia harus berupa angka.',
            'usia.min' => 'Usia minimal adalah 10 tahun.',
            'usia.max' => 'Usia maksimal adalah 90 tahun.',
        ]);

        try {
            DB::beginTransaction();

            if (Auth::check()) {
                $user = Auth::user();
                $player = Player::where('user_id', $user->user_id)
                    ->orWhere('email', $user->email)
                    ->first();

                if (! $player) {
                    $player = Player::create([
                        'user_id' => $user->user_id,
                        'nama' => $request->nama ?: $user->nama,
                        'gender' => $request->gender ?: 'Male',
                        'usia' => $request->filled('usia') ? (int) $request->usia : null,
                        'level' => $request->level ?: 'Intermediate',
                        'rating' => 3.0,
                        'no_hp' => $user->no_hp ?? null,
                        'email' => $user->email,
                    ]);
                }
            } else {
                // Guest Player Mode (Tamu) - tanpa nomor WA unik
                $player = Player::create([
                    'user_id' => null,
                    'nama' => trim($request->nama),
                    'gender' => $request->gender ?: 'Male',
                    'usia' => $request->filled('usia') ? (int) $request->usia : null,
                    'level' => $request->level ?: 'Intermediate',
                    'rating' => 3.0,
                    'no_hp' => null,
                    'email' => null,
                ]);
            }

            // Periksa apakah sudah bergabung
            if ($session->players()->where('tb_session_player.player_id', $player->player_id)->exists()) {
                DB::rollBack();
                $msg = "Pemain {$player->nama} sudah terdaftar di sesi mabar ini.";
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }

                return back()->with('error', $msg);
            }

            // Hubungkan ke session
            $session->players()->attach($player->player_id);

            // Update status sesi jika sudah penuh
            if ($session->players()->reorder()->count() >= $quota) {
                $session->update(['status_session' => 'Ready for Drawing']);
            }

            DB::commit();

            $successMsg = Auth::check()
                ? "Berhasil bergabung ke sesi mabar: {$session->nama_session}!"
                : "Berhasil bergabung sebagai Guest Player ke sesi mabar: {$session->nama_session}!";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $successMsg,
                    'joined_count' => $session->players()->reorder()->count(),
                    'quota' => $quota,
                ]);
            }

            return back()->with('success', $successMsg);
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Gagal bergabung ke sesi mabar: '.$e->getMessage()], 500);
            }

            return back()->with('error', 'Gagal bergabung ke sesi mabar: '.$e->getMessage());
        }
    }

    public function drawing($id, Request $request)
    {
        $dbSession = SessionModel::with(['sport', 'venue', 'courts', 'players.user', 'host'])->findOrFail((int) $id);

        // Jika sesi sudah berstatus Finished, arahkan langsung ke halaman recap & podium
        if ($dbSession->status_session === 'Finished') {
            if ($request->wantsJson() || $request->ajax() || $request->has('json')) {
                return response()->json([
                    'success' => true,
                    'isFinished' => true,
                    'isLocked' => true,
                    'recap_url' => route('scoring.recap', $dbSession->session_id),
                    'message' => 'Pertandingan ini telah selesai. Menampilkan hasil akhir dan podium.',
                ]);
            }

            return redirect()->route('scoring.recap', $dbSession->session_id)
                ->with('info', 'Pertandingan ini telah selesai. Menampilkan hasil akhir dan podium juara.');
        }

        // PENYESUAIAN: Cek flag is_host dan kepemilikan host_user_id
        $isHost = Auth::check() && ((int) Auth::user()->user_id === (int) $dbSession->host_user_id);

        $hasDrawingStarted = in_array(strtolower($dbSession->status_session ?? ''), ['in progress', 'in_progress', 'live', 'playing', 'finished', 'completed', 'selesai']);
        if (! $hasDrawingStarted && SchemaCache::hasTable('tb_match') && SchemaCache::hasTable('tb_drawing')) {
            try {
                $hasDrawingStarted = GameMatch::whereHas('drawing', function ($q) use ($dbSession) {
                    $q->where('session_id', $dbSession->session_id);
                })->exists();
            } catch (\Throwable $e) {
                $hasDrawingStarted = false;
            }
        }

        // Non-host tidak boleh membuka drawing jika Host belum memulainya
        if (! $isHost && ! $hasDrawingStarted) {
            if ($request->wantsJson() || $request->ajax() || $request->has('json')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi drawing belum dimulai oleh Host.',
                ], 403);
            }

            return redirect()->route('games.show', $dbSession->session_id)
                ->with('error', 'Sesi drawing belum dimulai oleh Host.');
        }

        if (($request->has('shuffle') || $request->has('seed')) && ! $isHost) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Hanya Host sesi ini yang dapat mengacak drawing.',
            ], Auth::check() ? 403 : 401);
        }

        if ($dbSession) {
            $quota = (int) ($dbSession->jumlah_pemain ?? 6);
            $joinedCount = $dbSession->players->count();
            $slotLeft = max(0, $quota - $joinedCount);
            $status = $slotLeft === 0 ? 'Ready for Drawing' : "Open ({$slotLeft} Slot Left)";

            $participants = $dbSession->players->map(function ($p) {
                return [
                    'id' => $p->player_id,
                    'name' => $p->nama,
                    'gender' => $p->gender ?? 'Male',
                    'age' => $p->usia,
                    'level' => $p->level ?? 'Intermediate',
                    'is_member' => true,
                    'avatar' => $p->user->foto ?? ($p->foto ?? null),
                ];
            })->toArray();

            // Ambil jenis_permainan (Single/Double) dari session
            $jenisPermainan = $dbSession->jenis_permainan ?? 'Double';
            $isSingleMode = strtolower($jenisPermainan) === 'single';

            $formatQuery = $isHost ? $request->query('format') : null;
            if (! $formatQuery) {
                $dbDrawing = Drawing::where('session_id', $dbSession->session_id)->with('matchFormat')->first();
                if ($dbDrawing && $dbDrawing->matchFormat) {
                    $formatQuery = $dbDrawing->matchFormat->nama_format;
                }
            }

            $game = [
                'id' => $dbSession->session_id,
                'title' => $dbSession->nama_session,
                'nama_session' => $dbSession->nama_session,
                'sport' => $dbSession->sport->nama_sport ?? 'Padel',
                'venue_id' => $dbSession->venue_id,
                'venue_name' => $dbSession->venue->nama_venue ?? 'Arena Olahraga',
                'court_name' => self::resolveSessionCourtDisplay($dbSession->courts),
                'date' => $dbSession->datetime ? $dbSession->datetime->format('Y-m-d') : date('Y-m-d'),
                'time' => self::resolveSessionDisplayTime($dbSession),
                'duration' => self::resolveSessionDuration($dbSession),
                'quota' => $quota,
                'joined_count' => count($participants),
                'status' => $status,
                'level_recommendation' => 'All Level Welcome',
                'match_format' => $formatQuery ?: 'Americano',
                'jenis_permainan' => $jenisPermainan,
                'scoring_system' => $dbSession->scoring_system ?? 'Total of 3',
                'host' => [
                    'name' => $dbSession->host->nama ?? 'Host Matcha',
                    'role' => 'Host Game',
                    'level' => 'Intermediate',
                    'avatar' => $dbSession->host->foto ?? null,
                ],
                'participants' => $participants,
            ];

            $courtCount = max(1, $dbSession->courts->count());
        } else {
            abort(404);
        }

        $participantsMap = [];
        foreach ($participants as $p) {
            $pName = is_array($p) ? ($p['name'] ?? $p['nama'] ?? '') : (is_object($p) ? ($p->nama ?? $p->name ?? '') : (string) $p);
            $pGender = is_array($p) ? ($p['gender'] ?? 'Male') : (is_object($p) ? ($p->gender ?? 'Male') : 'Male');
            if ($pName) {
                $participantData = [
                    'name' => $pName,
                    'gender' => $pGender,
                ];
                $participantsMap[$pName] = $participantData;
                $participantsMap[strtolower(trim($pName))] = $participantData;
            }
        }

        // Cek apakah pertandingan sudah dimulai / scoring live sudah berjalan
        $isLocked = false;
        if (Cache::get("drawing.locked_{$game['id']}", false)) {
            $isLocked = true;
        }
        if (isset($dbSession->status_session) && in_array(strtolower($dbSession->status_session), ['in progress', 'in_progress', 'completed', 'finished', 'selesai'])) {
            $isLocked = true;
        }
        $cacheKey = "scoring.game_{$game['id']}";
        $savedScores = Cache::get($cacheKey, []);
        if (! empty($savedScores) && is_array($savedScores)) {
            foreach ($savedScores as $k => $v) {
                if ($k !== '_meta' && is_array($v) && (
                    in_array(strtolower($v['status'] ?? ''), ['in_progress', 'completed', 'stopped']) ||
                    ($v['games_a'] ?? 0) > 0 || ($v['games_b'] ?? 0) > 0 ||
                    ($v['score_a'] ?? 0) > 0 || ($v['score_b'] ?? 0) > 0 ||
                    ($v['sets_a'] ?? 0) > 0 || ($v['sets_b'] ?? 0) > 0
                )) {
                    $isLocked = true;
                    break;
                }
            }
        }
        if (! empty(ScoringService::getPausedPlayerIds($dbSession)) || ! empty(ScoringService::getWithdrawnPlayerIds($dbSession))) {
            $isLocked = true;
        }

        // Host boleh undi ulang ronde aktif (dan ronde sesudahnya) selama ronde itu belum dimulai
        $canRedrawRound = false;
        if ($isHost && $isLocked) {
            $sessionStatus = strtolower((string) ($dbSession->status_session ?? ''));
            $redrawRoundNumber = $this->unstartedActiveRound($savedScores);
            $canRedrawRound = $redrawRoundNumber !== null && ! in_array($sessionStatus, ['completed', 'finished', 'selesai'], true);

            if ($canRedrawRound && ($request->has('shuffle') || $request->has('seed'))) {
                ScoringService::adjustFutureScheduleCore(
                    $dbSession,
                    ScoringService::getWithdrawnPlayerIds($dbSession),
                    ScoringService::getPausedPlayerIds($dbSession),
                    $redrawRoundNumber,
                    true
                );
            }
        }

        // Cegah pengacakan ulang jika match sudah terkunci
        if ($isLocked && ! $canRedrawRound && ($request->has('shuffle') || $request->has('seed'))) {
            if ($request->wantsJson() || $request->ajax() || $request->query('json')) {
                return response()->json([
                    'success' => false,
                    'isLocked' => true,
                    'message' => 'Pertandingan sudah berjalan! Jadwal tim terkunci dan tidak dapat diacak ulang.',
                ], 422);
            }
        }

        $format = strtolower($game['match_format'] ?? 'americano');
        $isTeam = str_contains($format, 'team') && count($participants) >= 4 && count($participants) % 2 === 0;

        // Cek apakah sudah ada jadwal tersimpan di cache
        $scheduleCacheKey = "drawing.schedule_{$game['id']}";
        $savedSchedule = Cache::get($scheduleCacheKey);

        // Periksa apakah cached schedule memuat pemain yang berbeda/dummy lama (stale cache)
        $currentParticipantNames = array_values(array_filter(array_map(function ($p) {
            $name = is_array($p) ? ($p['name'] ?? $p['nama'] ?? '') : (is_object($p) ? ($p->nama ?? $p->name ?? '') : (string) $p);

            return trim($name);
        }, $participants)));
        sort($currentParticipantNames);

        $isCacheStale = false;
        if ($savedSchedule && ! empty($savedSchedule['rounds'])) {
            $cachedPlayers = [];
            foreach ($savedSchedule['rounds'] as $r) {
                if (! empty($r['matches'])) {
                    foreach ($r['matches'] as $m) {
                        foreach (($m['team_a_names'] ?? []) as $name) {
                            if (! empty($name)) {
                                $cachedPlayers[trim($name)] = true;
                            }
                        }
                        foreach (($m['team_b_names'] ?? []) as $name) {
                            if (! empty($name)) {
                                $cachedPlayers[trim($name)] = true;
                            }
                        }
                    }
                }
                foreach (($r['resting'] ?? []) as $name) {
                    if (! empty($name)) {
                        $cachedPlayers[trim($name)] = true;
                    }
                }
            }
            $cachedPlayerNames = array_keys($cachedPlayers);
            sort($cachedPlayerNames);

            $drawingMode = isset($jenisPermainan) ? $jenisPermainan : ($dbSession->jenis_permainan ?? 'Double');
            $isSingleMode = strtolower($drawingMode) === 'single';
            $scoringSystem = ScoringService::detectScoringSystem($game['scoring_system'] ?? 'Total of 3');
            $expectedRounds = ScoringService::determineSessionRoundCount(
                $scoringSystem,
                count($participants),
                $isTeam,
                $isSingleMode,
                $dbSession->waktu_session ?? null,
                $courtCount
            );

            $hasScheduleAdjusted = ScoringService::hasScheduleBeenAdjusted($dbSession);
            $hasSessionStatusChanges = ! empty($savedSchedule['withdrawn_player_ids']) || ! empty($savedSchedule['paused_player_ids']) || $hasScheduleAdjusted;
            if (! $isLocked && ! $hasSessionStatusChanges && ($currentParticipantNames !== $cachedPlayerNames || ($expectedRounds !== null && ! ScoringService::isOpenEndedRounds($scoringSystem) && count($savedSchedule['rounds']) !== $expectedRounds))) {
                $isCacheStale = true;
            }
        }

        $drawingMode = isset($jenisPermainan) ? $jenisPermainan : ($dbSession->jenis_permainan ?? 'Double');
        $isSingleMode = strtolower($drawingMode) === 'single';
        $scoringSystem = ScoringService::detectScoringSystem($game['scoring_system'] ?? 'Total of 3');
        $expectedRounds = ScoringService::determineSessionRoundCount(
            $scoringSystem,
            count($participants),
            $isTeam,
            $isSingleMode,
            $dbSession->waktu_session ?? null,
            $courtCount
        );

        $hasScheduleAdjusted = ScoringService::hasScheduleBeenAdjusted($dbSession);
        $needsGeneration = false;
        if (! $savedSchedule || empty($savedSchedule['rounds']) || $isCacheStale) {
            $dbSchedule = ScoringService::buildScheduleFromDatabase($dbSession);
            $hasCompleteDbRounds = $dbSchedule && ! empty($dbSchedule['rounds']) && ($expectedRounds === null || count($dbSchedule['rounds']) >= $expectedRounds);
            if ($hasCompleteDbRounds) {
                $savedSchedule = $dbSchedule;
                $rounds = $savedSchedule['rounds'];
                $drawingData = $savedSchedule['drawingData'];
                Cache::put($scheduleCacheKey, $savedSchedule, now()->addHours(12));
            } elseif ($hasScheduleAdjusted) {
                // Fallback rekonstruksi jika match masa depan belum lengkap di tb_match
                $effectiveRound = 1;
                try {
                    if (SchemaCache::hasTable('tb_drawing') && SchemaCache::hasTable('tb_match')) {
                        $drawingRecord = Drawing::where('session_id', $dbSession->session_id)->first();
                        if ($drawingRecord) {
                            $maxNomor = GameMatch::where('drawing_id', $drawingRecord->drawing_id)
                                ->where(function ($q) {
                                    $q->whereIn('status_match', ['Completed', 'Stopped'])
                                        ->orWhereNotNull('stop_type');
                                })
                                ->max('nomor_match');
                            if ($maxNomor && $courtCount > 0) {
                                $effectiveRound = max(1, intdiv((int) $maxNomor - 1, ScoringService::matchSlotsPerRound($dbSession)) + 1);
                            }
                        }
                    }
                    if (SchemaCache::hasColumn('tb_session', 'active_round') && ! empty($dbSession->active_round)) {
                        $sessRound = (int) preg_replace('/[^0-9]/', '', (string) $dbSession->active_round);
                        if ($sessRound > 0) {
                            $effectiveRound = max($effectiveRound, $sessRound);
                        }
                    }
                } catch (\Throwable $e) {
                }

                $withdrawnIds = ScoringService::getWithdrawnPlayerIds($dbSession);
                $pausedIds = ScoringService::getPausedPlayerIds($dbSession);
                $adjusted = ScoringService::adjustFutureScheduleCore($dbSession, $withdrawnIds, $pausedIds, $effectiveRound);
                $savedSchedule = Cache::get($scheduleCacheKey);
                $rounds = $savedSchedule['rounds'] ?? ($adjusted['rounds'] ?? []);
                $drawingData = $savedSchedule['drawingData'] ?? ($adjusted['drawingData'] ?? []);
            } else {
                $needsGeneration = true;
            }
        } elseif (! $isLocked && ($request->has('shuffle') || $request->has('seed'))) {
            $needsGeneration = true;
        }

        if ($needsGeneration) {
            $seed = (int) $request->query('seed', rand(1000, 999999));
            $drawingMode = isset($jenisPermainan) ? $jenisPermainan : ($dbSession->jenis_permainan ?? 'Double');
            $isSingleMode = strtolower($drawingMode) === 'single';
            $scoringSystem = ScoringService::detectScoringSystem($game['scoring_system'] ?? 'Total of 3');
            $roundCount = ScoringService::determineSessionRoundCount(
                $scoringSystem,
                count($participants),
                $isTeam,
                $isSingleMode,
                $dbSession->waktu_session ?? null,
                $courtCount
            );

            try {
                if ($isTeam) {
                    // Team Americano Engine (Fixed Pairs). Pengacakan hanya mengacak urutan tim, bukan anggota tim!
                    $teamService = new TeamAmericanoService;
                    $drawingData = $teamService->generateTeamRounds($participants, $courtCount, $seed, $roundCount);
                    $rounds = $drawingData['rounds'] ?? [];
                } else {
                    // Americano Engine (Individual Rotating Pairs) — Single atau Double
                    mt_srand($seed);
                    $pKeys = array_keys($participants);
                    shuffle($pKeys);
                    $shuffled = [];
                    foreach ($pKeys as $k) {
                        $shuffled[] = $participants[$k];
                    }
                    $americanoService = new AmericanoService;
                    $rounds = $americanoService->generateRounds($shuffled, $courtCount, $roundCount, $drawingMode);
                    $drawingData = [
                        'format' => 'Americano '.$drawingMode,
                        'mode' => $drawingMode,
                        'total_teams' => count($participants),
                        'total_rounds' => count($rounds),
                        'total_matches' => array_sum(array_map(fn ($r) => count($r['matches'] ?? []), $rounds)),
                        'rounds' => $rounds,
                    ];
                }
            } catch (\Throwable $e) {
                $roundCount = ScoringService::determineSessionRoundCount(
                    $scoringSystem,
                    count($participants),
                    $isTeam,
                    $isSingleMode,
                    $dbSession->waktu_session ?? null,
                    $courtCount
                );
                $americanoService = new AmericanoService;
                $rounds = $americanoService->generateRounds($participants, $courtCount, $roundCount, $drawingMode);
                $drawingData = [
                    'format' => 'Americano '.$drawingMode,
                    'mode' => $drawingMode,
                    'total_teams' => count($participants),
                    'total_rounds' => count($rounds),
                    'total_matches' => array_sum(array_map(fn ($r) => count($r['matches'] ?? []), $rounds)),
                    'rounds' => $rounds,
                ];
            }

            if ($isHost) {
                Cache::put($scheduleCacheKey, [
                    'drawingData' => $drawingData,
                    'rounds' => $rounds,
                ], now()->addHours(12));

                // Clear unstarted match participants if Host shuffled so stale pre-shuffle rosters don't linger
                if ($request->has('shuffle') || $request->has('seed')) {
                    $drawingModel = Drawing::where('session_id', $game['id'])->first();
                    if ($drawingModel) {
                        $unstartedMatchIds = GameMatch::where('drawing_id', $drawingModel->drawing_id)
                            ->whereNotIn('status_match', ['Completed', 'Stopped'])
                            ->pluck('match_id')
                            ->all();
                        if (! empty($unstartedMatchIds)) {
                            MatchParticipant::whereIn('match_id', $unstartedMatchIds)->delete();
                        }
                    }
                }

                // Broadcast shuffled drawing to all connected spectators/players via Supabase Realtime
                if ($request->has('shuffle') || $request->has('seed')) {
                    defer(fn () => $this->broadcastDrawingShuffledRealtime((int) $game['id'], $drawingData, $rounds, $participantsMap ?? []));
                }
            } else {
                // Ensure initial drawing schedule is also cached if first viewed by a non-host
                Cache::put($scheduleCacheKey, [
                    'drawingData' => $drawingData,
                    'rounds' => $rounds,
                ], now()->addHours(12));
            }
        } else {
            $drawingData = $savedSchedule['drawingData'] ?? [];
            $rounds = $savedSchedule['rounds'] ?? [];
            if (! empty($rounds)) {
                $drawingData['rounds'] = $rounds;
            }
        }

        $drawingMode = isset($jenisPermainan) ? $jenisPermainan : ($dbSession->jenis_permainan ?? 'Double');
        $isSingleMode = strtolower($drawingMode) === 'single';
        $savedScores = Cache::get("scoring.game_{$game['id']}", []);
        $pausedPlayerIds = ScoringService::getPausedPlayerIds($dbSession);
        $withdrawnPlayerIds = ScoringService::getWithdrawnPlayerIds($dbSession);
        if (! $hasScheduleAdjusted && empty($pausedPlayerIds) && empty($withdrawnPlayerIds) && $isSingleMode && count($participants) === 4 && $courtCount === 1) {
            $scoringSystem = ScoringService::detectScoringSystem($game['scoring_system'] ?? 'Total of 3');
            $americanoService = new AmericanoService;
            $rounds = $americanoService->resolveDynamicSingleRounds($rounds, $savedScores, $scoringSystem, (int) $game['id']);
            $drawingData['rounds'] = $rounds;
        }

        // Tentukan progres, aksesibilitas, dan status setiap ronde (Tahap 2)
        $roundsProgress = ScoringService::resolveRoundsProgress((int) $game['id'], $rounds, $savedScores, ScoringService::matchSlotsPerRound($dbSession));
        $roundAccess = $roundsProgress['access'];
        $roundStatus = $roundsProgress['status'];

        // Tentukan ronde yang aktif / dipilih
        $requestedRound = (string) $request->query('round', '');
        $requestedRoundNum = (int) preg_replace('/[^0-9]/', '', $requestedRound);
        if ($requestedRoundNum > 0 && ($roundAccess[$requestedRoundNum] ?? false)) {
            $activeRoundNum = $requestedRoundNum;
        } else {
            $activeRoundNum = $roundsProgress['active_round_num'];
        }

        $participantIds = array_values(array_unique(array_filter(array_map(
            fn ($participant) => (int) ($participant['id'] ?? $participant['player_id'] ?? 0),
            $participants
        ))));
        $withdrawnParticipantIds = array_values(array_intersect($participantIds, array_map('intval', $withdrawnPlayerIds)));
        $eligiblePlayerCount = count(array_diff($participantIds, $withdrawnParticipantIds));
        $minimumPlayers = $isSingleMode ? 2 : 4;
        $activeRoundStatus = $roundStatus[$activeRoundNum] ?? 'ready';
        $canAutoFinishForInsufficientPlayers = $isHost
            && ! empty($withdrawnParticipantIds)
            && $eligiblePlayerCount < $minimumPlayers
            && ($roundAccess[$activeRoundNum] ?? false)
            && in_array($activeRoundStatus, ['ready', 'completed'], true);

        if ($canAutoFinishForInsufficientPlayers && ! ($request->wantsJson() || $request->ajax() || $request->query('json'))) {
            $completedRoundNumbers = array_keys(array_filter($roundStatus, fn ($status) => $status === 'completed'));
            $finishMetadata = [
                'finished_at' => now()->toDateTimeString(),
                'status' => 'finished',
            ];
            if (! empty($completedRoundNumbers)) {
                $finishMetadata['last_round_key'] = 'round_'.max($completedRoundNumbers);
            }

            $savedScores['_meta'] = array_merge($savedScores['_meta'] ?? [], $finishMetadata);
            Cache::put("scoring.game_{$game['id']}", $savedScores, now()->addHours(4));
            $dbSession->status_session = 'Finished';
            $dbSession->save();

            return redirect()->route('scoring.recap', $game['id'])
                ->with('success', 'Pemain aktif tidak mencukupi. Sesi diakhiri dan hasil akhir ditampilkan.');
        }

        $pausedPlayerIds = ScoringService::getPausedPlayerIds($dbSession);

        // Jika request via AJAX / Fetch JSON
        if ($request->wantsJson() || $request->ajax() || $request->query('json')) {
            $isScoringOpened = ! empty($savedScores['_meta']["opened_round_{$activeRoundNum}"])
                || ! empty($savedScores['_meta']["opened_{$activeRoundNum}"])
                || ($roundStatus[$activeRoundNum] ?? '') === 'in_progress';

            return response()->json([
                'success' => true,
                'isLocked' => $isLocked,
                'active_round_num' => $activeRoundNum,
                'round_access' => $roundAccess,
                'round_status' => $roundStatus,
                'scoring_opened' => $isScoringOpened,
                'drawingData' => $drawingData,
                'rounds' => $rounds,
                'participantsMap' => $participantsMap,
                'paused_player_ids' => $pausedPlayerIds,
                'withdrawn_player_ids' => $withdrawnPlayerIds,
                'redirect_url' => route('scoring.live', [
                    'id' => $dbSession->session_id,
                    'format' => $game['match_format'] ?? 'Americano',
                    'round' => "round_{$activeRoundNum}",
                ]),
            ]);
        }

        return view('games.drawing', compact(
            'game',
            'drawingData',
            'rounds',
            'participantsMap',
            'isLocked',
            'isHost',
            'roundAccess',
            'roundStatus',
            'activeRoundNum',
            'pausedPlayerIds',
            'withdrawnPlayerIds',
            'canRedrawRound'
        ));
    }

    /**
     * Host menukar dua pemain antar pasangan tim, atau mengacak seluruh pasangan (format tim).
     * Ronde yang sudah dimulai tetap; ronde berikutnya diundi ulang dengan pasangan baru.
     */
    public function updateTeamPairs($id, Request $request)
    {
        $session = SessionModel::with(['players', 'courts'])->findOrFail((int) $id);
        if (! Auth::check() || (Auth::user()->role !== 'admin' && (int) $session->host_user_id !== (int) Auth::user()->user_id)) {
            abort(403);
        }

        $validated = $request->validate([
            'action' => ['required', Rule::in(['swap', 'shuffle'])],
            'player_a' => ['required_if:action,swap', 'integer'],
            'player_b' => ['required_if:action,swap', 'integer', 'different:player_a'],
        ]);

        $playerCount = $session->players->count();
        $isTeamFormat = str_contains(strtolower($session->match_format ?? ScoringService::resolveSessionFormatName($session)), 'team');
        $isFinished = in_array(strtolower((string) $session->status_session), ['finished', 'completed', 'selesai'], true);
        if (! $isTeamFormat || $playerCount < 4 || $playerCount % 2 !== 0 || $isFinished || ! SchemaCache::hasColumn('tb_session_player', 'team_slot')) {
            return back()->with('warning', 'Pasangan tim tidak dapat diubah untuk sesi ini.');
        }

        $slots = DB::table('tb_session_player')->where('session_id', $session->session_id)->pluck('team_slot', 'player_id');
        if ($validated['action'] === 'swap') {
            $playerA = (int) $validated['player_a'];
            $playerB = (int) $validated['player_b'];
            if (! $slots->has($playerA) || ! $slots->has($playerB)) {
                return back()->with('warning', 'Pemain tidak terdaftar dalam sesi ini.');
            }
            $newSlots = [$playerA => $slots[$playerB], $playerB => $slots[$playerA]];
        } else {
            $newSlots = $slots->keys()->shuffle()->combine($slots->values()->sort()->values())->all();
        }

        DB::transaction(function () use ($session, $newSlots) {
            foreach ($newSlots as $playerId => $slot) {
                DB::table('tb_session_player')
                    ->where('session_id', $session->session_id)
                    ->where('player_id', $playerId)
                    ->update(['team_slot' => $slot]);
            }
        });

        $savedScores = Cache::get("scoring.game_{$session->session_id}", []);
        $activeRound = (int) preg_replace('/[^0-9]/', '', (string) ($savedScores['_meta']['active_round'] ?? 'round_1')) ?: 1;
        $session->unsetRelation('players');
        ScoringService::adjustFutureScheduleCore(
            $session,
            ScoringService::getWithdrawnPlayerIds($session),
            ScoringService::getPausedPlayerIds($session),
            $activeRound
        );

        return back()->with('success', $validated['action'] === 'swap' ? 'Pasangan tim berhasil ditukar.' : 'Pasangan tim berhasil diacak.');
    }

    /**
     * Host menyusun sendiri lineup ronde aktif yang belum dimulai (format individu: Americano,
     * Mexicano, Undian Bebas). lineup berisi id pemain per slot lapangan, urut per court: tim A lalu tim B.
     * Pemain aktif yang tidak dipilih masuk bangku. Ronde lain tidak berubah.
     */
    public function arrangeRoundLineup($id, Request $request)
    {
        $session = SessionModel::with(['players', 'courts'])->findOrFail((int) $id);
        if (! Auth::check() || (Auth::user()->role !== 'admin' && (int) $session->host_user_id !== (int) Auth::user()->user_id)) {
            abort(403);
        }

        $validated = $request->validate([
            'lineup' => ['required', 'array', 'min:2'],
            'lineup.*' => ['required', 'integer', 'distinct'],
        ]);

        $isTeamFormat = str_contains(strtolower($session->match_format ?? ScoringService::resolveSessionFormatName($session)), 'team');
        $isFinished = in_array(strtolower((string) $session->status_session), ['finished', 'completed', 'selesai'], true);
        $roundNumber = $this->unstartedActiveRound(Cache::get("scoring.game_{$session->session_id}", []));
        if ($isTeamFormat || $isFinished || $roundNumber === null) {
            return back()->with('warning', 'Posisi pemain tidak dapat diubah karena ronde sudah dimulai.');
        }

        $excludedIds = array_map('intval', array_merge(ScoringService::getPausedPlayerIds($session), ScoringService::getWithdrawnPlayerIds($session)));
        $sessionPlayers = $session->players->keyBy(fn ($player) => (int) $player->player_id);
        $newLineup = array_map('intval', $validated['lineup']);
        foreach ($newLineup as $playerId) {
            if (! $sessionPlayers->has($playerId) || in_array($playerId, $excludedIds, true)) {
                return back()->with('warning', 'Pilih hanya pemain aktif dalam sesi ini.');
            }
        }

        $lock = Cache::lock("drawing.lock_{$session->session_id}", 5);
        $lock->block(3);
        try {
            $scheduleKey = "drawing.schedule_{$session->session_id}";
            $schedule = Cache::get($scheduleKey);
            $isTargetRound = fn ($key, $round) => is_array($round)
                && (int) ($round['round'] ?? $round['round_number'] ?? preg_replace('/\D/', '', (string) $key)) === $roundNumber;
            $targetRound = collect(['rounds', 'drawingData.rounds'])
                ->flatMap(fn ($path) => collect((array) data_get($schedule, $path, []))->filter(fn ($round, $key) => $isTargetRound($key, $round))->values())
                ->first();
            $oldLineup = collect($targetRound['matches'] ?? [])
                ->flatMap(fn ($match) => array_merge((array) ($match['team_a'] ?? []), (array) ($match['team_b'] ?? [])))
                ->map(fn ($player) => (int) ($player['id'] ?? $player['player_id'] ?? 0))
                ->all();
            if (! $targetRound || count($oldLineup) !== count($newLineup) || in_array(0, $oldLineup, true) || count(array_unique($oldLineup)) !== count($oldLineup)) {
                return back()->with('warning', 'Susunan lapangan sudah berubah. Muat ulang halaman drawing.');
            }

            // Lineup baru = permutasi posisi: slot lapangan berganti pemain, yang naik dari bangku
            // menempati posisi bangku pemain yang turun dari lapangan.
            $targetIdByOldId = [];
            foreach ($oldLineup as $slot => $oldId) {
                if ($oldId !== $newLineup[$slot]) {
                    $targetIdByOldId[$oldId] = $newLineup[$slot];
                }
            }
            foreach (array_combine(array_values(array_diff($newLineup, $oldLineup)), array_values(array_diff($oldLineup, $newLineup))) ?: [] as $benchId => $leavingId) {
                $targetIdByOldId[$benchId] = $leavingId;
            }
            if ($targetIdByOldId === []) {
                return back()->with('success', 'Lineup tidak berubah.');
            }
            if (array_diff(array_merge(array_keys($targetIdByOldId), $targetIdByOldId), $sessionPlayers->keys()->all())) {
                return back()->with('warning', 'Susunan lapangan sudah berubah. Muat ulang halaman drawing.');
            }

            $toInfo = fn ($player) => ['id' => (int) $player->player_id, 'name' => $player->nama, 'gender' => $player->gender ?? 'Male', 'level' => $player->level ?? 'Intermediate'];
            $replacementById = array_map(fn ($targetId) => $toInfo($sessionPlayers->get($targetId)), $targetIdByOldId);
            $replacementByName = [];
            foreach ($targetIdByOldId as $oldId => $targetId) {
                $replacementByName[$sessionPlayers->get($oldId)->nama] = $sessionPlayers->get($targetId)->nama;
            }
            // Ronde menyimpan pemain sebagai {id, name} di tim dan sebagai daftar nama (team_*_names, resting, rotation_bench)
            $swapInRound = function (array $node) use (&$swapInRound, $replacementById, $replacementByName): array {
                $playerId = (int) ($node['id'] ?? $node['player_id'] ?? 0);
                if ((isset($node['name']) || isset($node['nama'])) && isset($replacementById[$playerId])) {
                    $replacement = $replacementById[$playerId];

                    return array_merge($node, $replacement, isset($node['player_id']) ? ['player_id' => $replacement['id']] : []);
                }
                $isNameList = array_is_list($node);
                foreach ($node as $key => $value) {
                    if (is_array($value)) {
                        $node[$key] = $swapInRound($value);
                    } elseif ($isNameList && is_string($value) && isset($replacementByName[$value])) {
                        $node[$key] = $replacementByName[$value];
                    }
                }

                return $node;
            };

            foreach (['rounds', 'drawingData.rounds'] as $path) {
                foreach ((array) data_get($schedule, $path, []) as $key => $round) {
                    if ($isTargetRound($key, $round)) {
                        data_set($schedule, "{$path}.{$key}", $swapInRound($round));
                    }
                }
            }
            if (is_array($schedule["round_{$roundNumber}"] ?? null)) {
                $schedule["round_{$roundNumber}"] = $swapInRound($schedule["round_{$roundNumber}"]);
            }
            Cache::put($scheduleKey, $schedule, now()->addHours(12));

            // Match ronde ini yang sudah tercatat di DB ikut diganti agar scoring memakai susunan baru
            $drawing = ScoringService::getAuthoritativeDrawing($session);
            if ($drawing) {
                $slots = ScoringService::matchSlotsPerRound($session);
                $matchIds = GameMatch::where('drawing_id', $drawing->drawing_id)
                    ->whereBetween('nomor_match', [($roundNumber - 1) * $slots + 1, $roundNumber * $slots])
                    ->get()
                    ->reject(fn ($match) => ScoringService::isMatchProtectedFromAdjustment($match))
                    ->pluck('match_id');
                $rows = MatchParticipant::whereIn('match_id', $matchIds)
                    ->whereIn('player_id', array_keys($targetIdByOldId))
                    ->get(['match_id', 'player_id', 'side']);
                // Hapus dulu lalu sisipkan: pemain bisa berpindah dalam satu match tanpa bentrok primary key
                DB::transaction(function () use ($rows, $targetIdByOldId) {
                    foreach ($rows as $row) {
                        MatchParticipant::where('match_id', $row->match_id)->where('player_id', $row->player_id)->delete();
                    }
                    foreach ($rows as $row) {
                        MatchParticipant::insert(['match_id' => $row->match_id, 'player_id' => $targetIdByOldId[(int) $row->player_id], 'side' => $row->side]);
                    }
                });
            }
        } finally {
            $lock->release();
        }

        return back()->with('success', "Lineup Ronde {$roundNumber} berhasil disimpan.");
    }

    /**
     * Nomor ronde aktif bila belum dimulai (belum dibuka scoring dan belum ada skor); null bila sudah dimulai.
     */
    private function unstartedActiveRound(array $savedScores): ?int
    {
        $roundNumber = (int) (preg_replace('/[^0-9]/', '', (string) ($savedScores['_meta']['active_round'] ?? 'round_1')) ?: 1);
        if (! empty($savedScores['_meta']["opened_round_{$roundNumber}"])) {
            return null;
        }
        foreach ($savedScores as $scoreKey => $scoreValue) {
            $isRoundKey = $scoreKey === "round_{$roundNumber}" || str_starts_with((string) $scoreKey, "round_{$roundNumber}_");
            if ($isRoundKey && is_array($scoreValue) && (($scoreValue['games_a'] ?? 0) > 0 || ($scoreValue['games_b'] ?? 0) > 0 || in_array($scoreValue['status'] ?? '', ['completed', 'stopped'], true))) {
                return null;
            }
        }

        return $roundNumber;
    }

    public function lockDrawing($id, Request $request)
    {
        // Cek autentikasi dan status host / admin
        if (! Auth::check() || (! Auth::user()->is_host && Auth::user()->role !== 'admin')) {
            abort(403);
        }

        $session = SessionModel::findOrFail((int) $id);
        if (Auth::user()->role !== 'admin' && (int) $session->host_user_id !== (int) Auth::user()->user_id) {
            abort(403);
        }

        $format = $request->input('format', 'Americano');
        $redirectParams = ['id' => $id, 'format' => $format];
        if ($request->filled('round')) {
            $redirectParams['round'] = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $request->input('round')) ?: 'round_1';
        }

        // Validasi: pastikan ada pemain aktif yang mencukupi untuk bertanding
        $pausedPlayerIds = ScoringService::getPausedPlayerIds($session);
        $withdrawnPlayerIds = ScoringService::getWithdrawnPlayerIds($session);
        $excludedPlayerIds = array_unique(array_merge($pausedPlayerIds, $withdrawnPlayerIds));

        $session->loadMissing('players');
        $activePlayersCount = $session->players->filter(fn ($p) => ! in_array((int) $p->player_id, $excludedPlayerIds, true))->count();
        $isSingle = strtolower($session->jenis_permainan ?? '') === 'single';
        $minRequired = $isSingle ? 2 : 4;

        if ($activePlayersCount < $minRequired) {
            $errorMsg = 'Tidak dapat memulai scoring: Semua pertandingan di ronde ini belum memiliki pemain yang siap bertanding. Silakan aktifkan kembali pemain melalui Bangku Cadangan.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                ], 422);
            }

            return redirect()->back()->with('warning', $errorMsg);
        }

        // Kunci status drawing di cache
        Cache::put("drawing.locked_{$id}", true, now()->addHours(12));

        try {
            $session->status_session = 'In Progress';
            $session->save();

            $formatId = MatchFormat::resolveIdForFormat($format);
            $drawing = Drawing::firstOrCreate(
                ['session_id' => $session->session_id],
                [
                    'match_format_id' => $formatId,
                    'tanggal_drawing' => now()->toDateString(),
                    'jam_drawing' => now()->format('H:i:s'),
                ]
            );
            if ($drawing->match_format_id !== $formatId) {
                $drawing->match_format_id = $formatId;
                $drawing->save();
            }
            // Broadcast lock event via Supabase Realtime
            defer(fn () => $this->broadcastDrawingLockedRealtime((int) $id, $format));
        } catch (\Throwable $e) {
            throw $e;
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'isLocked' => true,
                'message' => 'Jadwal pertandingan berhasil dikunci. Membuka Live Scoring...',
                'redirect' => route('scoring.live', $redirectParams),
            ]);
        }

        return redirect()->route('scoring.live', $redirectParams)
            ->with('success', 'Jadwal pertandingan berhasil dikunci!');
    }

    /**
     * Broadcast status drawing diacak ulang ke channel Supabase Realtime.
     */
    protected function broadcastDrawingShuffledRealtime(int $gameId, array $drawingData, array $rounds, array $participantsMap): void
    {
        try {
            $url = rtrim(config('services.supabase.url', ''), '/').'/realtime/v1/api/broadcast';
            $key = config('services.supabase.service_key');
            if (empty($url) || empty($key)) {
                return;
            }

            $headers = [
                'apikey' => $key,
                'Content-Type' => 'application/json',
            ];
            if (str_starts_with($key, 'ey')) {
                $headers['Authorization'] = 'Bearer '.$key;
            }

            Http::withOptions(['verify' => $this->resolveCaBundle()])
                ->withHeaders($headers)
                ->timeout(2)
                ->post($url, [
                    'messages' => [
                        [
                            'topic' => "session_{$gameId}",
                            'event' => 'drawing_shuffled',
                            'payload' => [
                                'session_id' => $gameId,
                                'drawingData' => $drawingData,
                                'rounds' => $rounds,
                                'participantsMap' => $participantsMap,
                                'timestamp' => now()->toIso8601String(),
                            ],
                        ],
                    ],
                ]);
        } catch (\Throwable $e) {
            Log::debug("Supabase realtime drawing shuffled broadcast skipped: {$e->getMessage()}");
        }
    }

    /**
     * Broadcast status drawing terkunci ke channel Supabase Realtime.
     */
    protected function broadcastDrawingLockedRealtime(int $gameId, string $format): void
    {
        try {
            $url = rtrim(config('services.supabase.url', ''), '/').'/realtime/v1/api/broadcast';
            $key = config('services.supabase.service_key');
            if (empty($url) || empty($key)) {
                return;
            }

            $headers = [
                'apikey' => $key,
                'Content-Type' => 'application/json',
            ];
            if (str_starts_with($key, 'ey')) {
                $headers['Authorization'] = 'Bearer '.$key;
            }

            Http::withOptions(['verify' => $this->resolveCaBundle()])
                ->withHeaders($headers)
                ->timeout(2)
                ->post($url, [
                    'messages' => [
                        [
                            'topic' => "session_{$gameId}",
                            'event' => 'drawing_locked',
                            'payload' => [
                                'session_id' => $gameId,
                                'is_locked' => true,
                                'status_session' => 'In Progress',
                                'format' => $format,
                                'redirect_url' => route('scoring.live', ['id' => $gameId, 'format' => $format]),
                            ],
                        ],
                    ],
                ]);
        } catch (\Throwable $e) {
            Log::debug("Supabase realtime drawing locked broadcast skipped: {$e->getMessage()}");
        }
    }

    /**
     * Batalkan sesi mabar secara aman (status_session = 'Cancelled').
     * Route: POST /games/{id}/cancel
     */
    public function cancelSession($id)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $session = SessionModel::findOrFail((int) $id);

        if (Auth::user()->role !== 'admin' && (int) $session->host_user_id !== (int) Auth::id()) {
            abort(403, 'Akses ditolak: Hanya Host atau Administrator yang dapat membatalkan sesi mabar ini.');
        }

        $status = strtolower(trim((string) $session->status_session));
        if (in_array($status, ['finished', 'completed'])) {
            return redirect()->route('games.show', $session->session_id)
                ->with('error', 'Sesi mabar yang telah selesai tidak dapat dibatalkan.');
        }

        $session->status_session = 'Cancelled';
        $session->save();
        SessionModel::flushListCache();

        return redirect()->route('games.show', $session->session_id)
            ->with('success', 'Sesi mabar berhasil dibatalkan. Riwayat data dan peserta tetap tersimpan dengan aman.');
    }

    /**
     * Hapus jadwal mabar permanen beserta seluruh relasi (Khusus Admin Platform).
     * Route: DELETE /games/{id}
     */
    public function destroy(Request $request, $id)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        if (! is_numeric($id) || (int) $id <= 0) {
            abort(404, 'Sesi mabar tidak ditemukan.');
        }

        $session = SessionModel::findOrFail((int) $id);

        // Otorisasi: Khusus Admin Platform saja yang dapat menghapus jadwal mabar
        if (Auth::user()->role !== 'admin') {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak: Hanya Administrator platform yang dapat menghapus jadwal mabar.',
                ], 403);
            }

            return redirect()->route('games.show', $session->session_id)
                ->with('error', 'Akses ditolak: Hanya Administrator platform yang dapat menghapus jadwal mabar.');
        }

        try {
            DB::beginTransaction();
            $sessionTitle = $this->deleteSessionPermanently($session);
            $session->delete();

            DB::commit();
            $this->invalidateSessionListCache();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Jadwal mabar \"{$sessionTitle}\" berhasil dihapus.",
                ]);
            }

            return redirect()->route('games.index')
                ->with('success', "Jadwal mabar \"{$sessionTitle}\" berhasil dihapus.");
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error deleting session: '.$e->getMessage());

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus jadwal mabar: '.$e->getMessage(),
                ], 500);
            }

            return redirect()->back()
                ->with('error', 'Gagal menghapus jadwal mabar: '.$e->getMessage());
        }
    }

    public function bulkDestroy(Request $request)
    {
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Akses ditolak: Hanya Admin yang dapat melakukan hapus massal.');
        }

        $ids = $request->input('selected_ids', []);

        if (empty($ids)) {
            return back()->with('error', 'Tidak ada jadwal mabar yang dipilih untuk dihapus.');
        }

        try {
            DB::beginTransaction();
            $deletedCount = 0;

            foreach ($ids as $id) {
                $session = SessionModel::find($id);
                if (! $session) {
                    continue;
                }

                $this->deleteSessionPermanently($session);
                $session->delete();
                $deletedCount++;
            }

            DB::commit();
            $this->invalidateSessionListCache();

            return back()->with('success', $deletedCount.' jadwal mabar berhasil dihapus.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('error', 'Gagal menghapus jadwal mabar: '.$e->getMessage());
        }
    }

    private function invalidateSessionListCache(): void
    {
        SessionModel::flushListCache();
    }

    private function deleteSessionPermanently(SessionModel $session): string
    {
        if (SchemaCache::hasTable('tb_kudos')) {
            Kudos::where('session_id', $session->session_id)->delete();
        }

        if (SchemaCache::hasTable('tb_drawing')) {
            $drawingIds = Drawing::where('session_id', $session->session_id)->pluck('drawing_id');

            if ($drawingIds->isNotEmpty()) {
                if (SchemaCache::hasTable('tb_drawing_participant')) {
                    DB::table('tb_drawing_participant')->whereIn('drawing_id', $drawingIds)->delete();
                }

                if (SchemaCache::hasTable('tb_match')) {
                    $matchIds = GameMatch::whereIn('drawing_id', $drawingIds)->pluck('match_id');

                    if ($matchIds->isNotEmpty()) {
                        foreach (['tb_match_participant', 'tb_match_score', 'tb_score', 'tb_playing_history'] as $table) {
                            if (SchemaCache::hasTable($table)) {
                                DB::table($table)->whereIn('match_id', $matchIds)->delete();
                            }
                        }

                        GameMatch::whereIn('match_id', $matchIds)->delete();
                    }
                }

                Drawing::whereIn('drawing_id', $drawingIds)->delete();
            }
        }

        $sessionTitle = $session->nama_session;
        $session->players()->detach();
        $session->courts()->detach();

        return $sessionTitle;
    }

    /**
     * Cari berkas bundle CA cert lokal untuk verifikasi SSL aman.
     */
    protected function resolveCaBundle(): string|bool
    {
        $candidates = [
            ini_get('curl.cainfo'),
            ini_get('openssl.cafile'),
            getenv('CURL_CA_BUNDLE'),
            'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
            'C:\\php\\extras\\ssl\\cacert.pem',
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_file($candidate)) {
                return $candidate;
            }
        }

        return true;
    }
}
