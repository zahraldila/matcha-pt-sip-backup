<?php

namespace Tests\Feature;

use App\Models\Court;
use App\Models\Player;
use App\Models\SessionModel;
use App\Models\User;
use App\Services\Scoring\ScoringService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Regressions for the live scoring audit (2026-12): rotation, standings, score integrity.
 */
class ScoringAuditRegressionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createSchema();
    }

    public function test_open_ended_double_gives_every_partner_pair_once_before_repeating_any(): void
    {
        [$session, $host] = $this->createSession(8, 2, 'Total 21 Points');

        for ($round = 1; $round < 12; $round++) {
            $this->completeRoundAndAdvance($session, $host, $round);
        }

        $partnerCounts = [];
        $firstSevenRoundPairs = [];
        foreach ($this->scheduledRounds($session) as $round => $roundData) {
            foreach ($roundData['matches'] as $match) {
                foreach (['team_a', 'team_b'] as $side) {
                    $pair = $this->teamIds($match[$side]);
                    $key = implode('-', $pair);
                    $partnerCounts[$key] = ($partnerCounts[$key] ?? 0) + 1;
                    if ($round <= 7) {
                        $firstSevenRoundPairs[] = $key;
                    }
                }
            }
        }

        $this->assertCount(12, $this->scheduledRounds($session));
        $this->assertCount(28, array_unique($firstSevenRoundPairs), '8 pemain / 7 ronde: setiap pasangan partner tepat sekali.');
        $this->assertSame(2, max($partnerCounts), 'Setelah semua pasangan terpakai, partner yang sama tidak boleh main bareng terus.');
    }

    public function test_open_ended_double_rotates_rest_evenly(): void
    {
        [$session, $host, $players] = $this->createSession(6, 1, 'Total 21 Points');

        for ($round = 1; $round < 6; $round++) {
            $this->completeRoundAndAdvance($session, $host, $round);
        }

        $playCounts = array_fill_keys(array_map(fn (Player $player) => (int) $player->player_id, $players), 0);
        foreach ($this->scheduledRounds($session) as $roundData) {
            foreach ($roundData['matches'] as $match) {
                foreach (array_merge($this->teamIds($match['team_a']), $this->teamIds($match['team_b'])) as $playerId) {
                    $playCounts[$playerId]++;
                }
            }
        }

        $this->assertSame(array_fill_keys(array_keys($playCounts), 4), $playCounts, '6 pemain / 1 court / 6 ronde: semua main 4 kali.');
    }

    public function test_pausing_a_player_with_expired_schedule_cache_keeps_past_round_teams(): void
    {
        [$session, $host, $players] = $this->createSession(5, 1, 'Total 21 Points');
        $drawingId = (int) DB::table('tb_drawing')->where('session_id', $session->session_id)->value('drawing_id');
        $matchId = DB::table('tb_match')->insertGetId([
            'drawing_id' => $drawingId,
            'nomor_match' => 1,
            'status_match' => 'Completed',
            'hasil_pertandingan' => 'Game Score 11 - 10',
        ]);
        foreach ([0 => 'A', 1 => 'A', 2 => 'B', 3 => 'B'] as $index => $side) {
            DB::table('tb_match_participant')->insert(['match_id' => $matchId, 'player_id' => $players[$index]->player_id, 'side' => $side]);
        }
        $session->update(['active_round' => 'round_2']);
        Cache::forget("drawing.schedule_{$session->session_id}");

        $this->actingAs($host)->post(route('scoring.manage-player-status'), [
            'game_id' => $session->session_id,
            'player_id' => $players[4]->player_id,
            'action' => 'pause',
            'reason' => 'cedera',
        ])->assertOk()->assertJson(['success' => true]);

        $roundOne = $this->scheduledRounds($session)[1]['matches'][0];
        $this->assertSame([(int) $players[0]->player_id, (int) $players[1]->player_id], $this->teamIds($roundOne['team_a']));
        $this->assertSame([(int) $players[2]->player_id, (int) $players[3]->player_id], $this->teamIds($roundOne['team_b']));
    }

    public function test_team_format_with_more_matches_than_courts_starts_next_round_with_fresh_match(): void
    {
        [$session, $host] = $this->createSession(8, 1, 'Total 21 Points', 'Team Americano');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        foreach ([1, 2] as $matchNumber) {
            $this->postPoints($host, $session, 'round_1', $matchNumber, 2, array_fill(0, 21, 'A'))->assertJson(['status' => 'completed']);
        }
        $this->advanceRound($session, $host, 1);

        $response = $this->postPoints($host, $session, 'round_2', 1, 2, ['A']);

        $response->assertOk()->assertJson(['success' => true, 'games_a' => 1, 'games_b' => 0, 'status' => 'in_progress']);
        $response->assertJsonMissingPath('already_completed');
        $this->assertDatabaseHas('tb_match', ['nomor_match' => 3, 'status_match' => 'In Progress']);
        $this->assertDatabaseHas('tb_match', ['nomor_match' => 2, 'status_match' => 'Completed']);
    }

    public function test_mexicano_rotates_rest_instead_of_benching_the_bottom_ranked(): void
    {
        [$session, $host, $players] = $this->createSession(6, 1, 'Total 21 Points', 'Mexicano');

        for ($round = 1; $round < 5; $round++) {
            $this->completeRoundAndAdvance($session, $host, $round);
        }

        $restCounts = $this->restCounts($session, $players);
        $this->assertCount(5, $this->scheduledRounds($session));
        $this->assertLessThanOrEqual(2, max($restCounts), '6 pemain / 1 court / 5 ronde: jatah istirahat bergilir, maksimal 2 kali.');
    }

    public function test_team_mexicano_plays_every_team_pair_and_rotates_the_odd_team_out(): void
    {
        [$session, $host, $players] = $this->createSession(10, 1, 'Total 21 Points', 'Team Mexicano');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();

        for ($round = 1; $round < 5; $round++) {
            $this->completeRoundAndAdvance($session, $host, $round);
        }

        $rounds = $this->scheduledRounds($session);
        $this->assertSame([2, 2, 2, 2, 2], array_values(array_map(fn (array $round) => count($round['matches']), $rounds)));
        $this->assertSame(array_fill(0, 10, 1), array_values($this->restCounts($session, $players)), '5 tim / 5 ronde: tiap tim istirahat tepat sekali.');
    }

    public function test_mexicano_next_round_uses_database_standings_when_live_score_cache_expired(): void
    {
        [$session, $host] = $this->createSession(8, 2, 'Total 21 Points', 'Mexicano');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        [$courtOne, $courtTwo] = $this->scheduledRounds($session)[1]['matches'];
        $this->postPoints($host, $session, 'round_1', 1, 2, array_fill(0, 21, 'A'))->assertJson(['status' => 'completed']);
        $this->postPoints($host, $session, 'round_1', 2, 2, array_merge(array_fill(0, 11, 'A'), array_fill(0, 10, 'B')))->assertJson(['status' => 'completed']);
        Cache::forget("scoring.game_{$session->session_id}");

        $this->advanceRound($session, $host, 1);

        $nextCourtOne = $this->scheduledRounds($session)[2]['matches'][0];
        $expectedTopFour = array_merge($this->teamIds($courtOne['team_a']), $this->teamIds($courtTwo['team_a']));
        sort($expectedTopFour);
        $this->assertSame($expectedTopFour, $this->teamIds(array_merge($nextCourtOne['team_a'], $nextCourtOne['team_b'])));
    }

    public function test_session_member_cannot_record_scores_and_gets_403(): void
    {
        [$session, , $players] = $this->createSession(4, 1, 'Standard 6');
        $member = User::find($players[3]->user_id);

        $response = $this->postPoints($member, $session, 'round_1', 1, 1, ['B']);

        $response->assertForbidden()->assertJson(['success' => false]);
        $this->assertDatabaseCount('tb_match', 0);
    }

    public function test_completion_request_on_unfinished_score_keeps_match_in_progress(): void
    {
        [$session, $host] = $this->createSession(4, 1, 'Standard 6');
        $this->postPoints($host, $session, 'round_1', 1, 1, array_fill(0, 4, 'A'))->assertJson(['games_a' => 1, 'games_b' => 0]);

        $response = $this->actingAs($host)->postJson(route('scoring.update-score'), [
            'game_id' => $session->session_id, 'round' => 'round_1', 'match_key' => 'round_1', 'court' => 1,
            'action' => 'completion', 'winner_team' => 'Team B', 'games_a' => 1, 'games_b' => 0,
        ]);

        $response->assertOk()->assertJson(['games_a' => 1, 'games_b' => 0, 'status' => 'in_progress', 'winner_team' => null]);
    }

    public function test_completion_snapshot_keeps_final_score_and_server_decides_winner(): void
    {
        [$session, $host] = $this->createSession(4, 1, 'Total 21 Points');

        $response = $this->actingAs($host)->postJson(route('scoring.update-score'), [
            'game_id' => $session->session_id, 'round' => 'round_1', 'match_key' => 'round_1', 'court' => 1,
            'action' => 'completion', 'status' => 'completed', 'winner_team' => 'Team B', 'games_a' => 11, 'games_b' => 10,
        ]);

        $response->assertOk()->assertJson(['games_a' => 11, 'games_b' => 10, 'status' => 'completed', 'winner_team' => 'Team A']);
    }

    public function test_undo_cannot_restore_a_score_the_match_never_had(): void
    {
        [$session, $host] = $this->createSession(4, 1, 'Standard 6');

        $response = $this->actingAs($host)->postJson(route('scoring.update-score'), [
            'game_id' => $session->session_id, 'round' => 'round_1', 'match_key' => 'round_1', 'court' => 1,
            'action' => 'batch_events', 'client_id' => 'regression', 'client_seq' => 1,
            'events' => [['action' => 'undo', 'event_id' => 'undo-1', 'games_a' => 5, 'games_b' => 0, 'idx_a' => 3]],
        ]);

        $response->assertOk()->assertJson(['games_a' => 0, 'games_b' => 0, 'status' => 'in_progress']);
    }

    public function test_host_undo_reopens_finished_match_while_its_round_is_active(): void
    {
        [$session, $host] = $this->createSession(4, 1, 'Total 21 Points');
        // 11-9, then the final point is mis-tapped for B
        $this->postPoints($host, $session, 'round_1', 1, 1, [...array_fill(0, 11, 'A'), ...array_fill(0, 10, 'B')])
            ->assertJson(['games_a' => 11, 'games_b' => 10, 'status' => 'completed']);

        $response = $this->actingAs($host)->postJson(route('scoring.update-score'), [
            'game_id' => $session->session_id, 'round' => 'round_1', 'match_key' => 'round_1', 'court' => 1,
            'action' => 'batch_events', 'client_id' => 'regression', 'client_seq' => 1,
            'events' => [['action' => 'undo', 'event_id' => 'undo-final', 'games_a' => 11, 'games_b' => 9]],
        ]);

        $response->assertOk()->assertJson(['games_a' => 11, 'games_b' => 9, 'status' => 'in_progress', 'winner_team' => null]);
        $this->assertDatabaseHas('tb_match', ['nomor_match' => 1, 'status_match' => 'In Progress', 'winner_team' => null]);
        $this->postPoints($host, $session, 'round_1', 1, 1, ['A'])
            ->assertJson(['games_a' => 12, 'games_b' => 9, 'status' => 'completed', 'winner_team' => 'Team A']);
    }

    public function test_undo_cannot_reopen_finished_match_once_next_round_is_created(): void
    {
        [$session, $host] = $this->createSession(4, 1, 'Total 21 Points');
        $this->postPoints($host, $session, 'round_1', 1, 1, [...array_fill(0, 11, 'A'), ...array_fill(0, 10, 'B')]);
        $this->advanceRound($session, $host, 1);

        $response = $this->actingAs($host)->postJson(route('scoring.update-score'), [
            'game_id' => $session->session_id, 'round' => 'round_1', 'match_key' => 'round_1', 'court' => 1,
            'action' => 'batch_events', 'client_id' => 'regression', 'client_seq' => 1,
            'events' => [['action' => 'undo', 'event_id' => 'undo-late', 'games_a' => 11, 'games_b' => 9]],
        ]);

        $response->assertOk()->assertJson(['games_a' => 11, 'games_b' => 10, 'already_completed' => true]);
        $this->assertDatabaseHas('tb_match', ['nomor_match' => 1, 'status_match' => 'Completed', 'winner_team' => 'Team A']);
    }

    public function test_session_cannot_finish_while_another_court_of_the_last_round_is_still_playing(): void
    {
        [$session, $host] = $this->createSession(8, 2, 'Total 21 Points');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        $this->postPoints($host, $session, 'round_1', 1, 2, [...array_fill(0, 11, 'A'), ...array_fill(0, 10, 'B')])
            ->assertJson(['status' => 'completed']);
        $this->postPoints($host, $session, 'round_1', 2, 2, [...array_fill(0, 5, 'A'), ...array_fill(0, 3, 'B')])
            ->assertJson(['games_a' => 5, 'games_b' => 3, 'status' => 'in_progress']);
        $finish = fn () => $this->actingAs($host)->post(route('scoring.finish'), [
            'game_id' => $session->session_id, 'round' => 'round_1', 'match_key' => 'round_1_court_1',
        ]);

        $finish()->assertSessionHasErrors('score');
        $this->assertSame('In Progress', $session->fresh()->status_session);

        $this->postPoints($host, $session, 'round_1', 2, 2, array_fill(0, 13, 'A'))->assertJson(['status' => 'completed']);
        $finish()->assertRedirect(route('scoring.recap', $session->session_id));
        $this->assertSame('Finished', $session->fresh()->status_session);
    }

    public function test_team_americano_benches_the_whole_pair_when_one_member_rests(): void
    {
        [$session, $host, $players] = $this->createSession(6, 2, 'Total 21 Points', 'Team Americano');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();

        $this->actingAs($host)->post(route('scoring.manage-player-status'), [
            'game_id' => $session->session_id,
            'player_id' => $players[2]->player_id,
            'action' => 'pause',
            'reason' => 'toilet',
        ])->assertOk()->assertJson(['success' => true]);

        $roundOne = $this->scheduledRounds($session)[1];
        $this->assertCount(1, $roundOne['matches'], 'Pasangan P3 & P4 duduk, dua tim lengkap tetap bertanding.');
        $sides = [$this->teamIds($roundOne['matches'][0]['team_a']), $this->teamIds($roundOne['matches'][0]['team_b'])];
        sort($sides);
        $this->assertSame([$this->idsOf($players, [0, 1]), $this->idsOf($players, [4, 5])], $sides);
        $this->assertEqualsCanonicalizing(['P3', 'P4'], $roundOne['resting']);
    }

    public function test_host_swaps_team_partners_and_unstarted_rounds_use_the_new_pairs(): void
    {
        [$session, $host, $players] = $this->createSession(6, 2, 'Total 21 Points', 'Team Americano');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        $member = User::where('user_id', $players[1]->user_id)->first();
        $swap = ['action' => 'swap', 'player_a' => $players[1]->player_id, 'player_b' => $players[2]->player_id];

        $this->actingAs($member)->post(route('games.team-pairs', $session->session_id), $swap)->assertForbidden();
        $this->actingAs($host)->post(route('games.team-pairs', $session->session_id), $swap)->assertRedirect();

        $this->assertNotEmpty($this->scheduledRounds($session)[1]['matches'] ?? []);
        $this->assertSame(3, Cache::get("drawing.schedule_{$session->session_id}")['drawingData']['total_teams'] ?? null);
        $newPairs = [$this->idsOf($players, [0, 2]), $this->idsOf($players, [1, 3]), $this->idsOf($players, [4, 5])];
        foreach ($this->scheduledRounds($session) as $round) {
            foreach ($round['matches'] as $match) {
                $this->assertContains($this->teamIds($match['team_a']), $newPairs);
                $this->assertContains($this->teamIds($match['team_b']), $newPairs);
            }
        }
    }

    public function test_team_americano_keeps_rotating_opponents_after_pair_changes_and_round_advances(): void
    {
        [$session, $host, $players] = $this->createSession(8, 2, 'Total 21 Points', 'Team Americano');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        $this->postPoints($host, $session, 'round_1', 1, 2, ['A'])->assertOk();
        $roundOne = $this->scheduledRounds($session)[1];

        $swap = ['action' => 'swap', 'player_a' => $players[1]->player_id, 'player_b' => $players[2]->player_id];
        $this->actingAs($host)->post(route('games.team-pairs', $session->session_id), $swap)->assertSessionHas('success');
        $this->actingAs($host)->get(route('games.drawing', $session->session_id))->assertOk();
        $this->actingAs($host)->post(route('games.team-pairs', $session->session_id), ['action' => 'shuffle'])->assertSessionHas('success');
        $this->actingAs($host)->get(route('games.drawing', $session->session_id))->assertOk();
        $this->completeRoundAndAdvance($session, $host, 1);
        $this->actingAs($host)->get(route('games.drawing', $session->session_id))->assertOk();
        $this->postPoints($host, $session, 'round_2', 1, 2, ['A'])->assertOk();
        $this->completeRoundAndAdvance($session, $host, 2);
        $this->actingAs($host)->get(route('games.drawing', $session->session_id))->assertOk();

        $rounds = $this->scheduledRounds($session);
        $this->assertSame($roundOne['matches'], $rounds[1]['matches'], 'Ronde yang sudah mulai tidak berubah.');
        $laterRounds = array_slice($rounds, 1, null, true);
        $this->assertCount(2, $laterRounds);
        $matchups = [];
        foreach ($laterRounds as $roundNumber => $round) {
            $this->assertCount(2, $round['matches'], "Ronde {$roundNumber} memainkan semua tim.");
            foreach ($round['matches'] as $match) {
                $sides = [implode('-', $this->teamIds($match['team_a'])), implode('-', $this->teamIds($match['team_b']))];
                sort($sides);
                $matchups[] = implode(' vs ', $sides);
            }
        }
        $this->assertSame($matchups, array_values(array_unique($matchups)), 'Tiap tim bertemu lawan berbeda di ronde sisa.');
    }

    public function test_host_walkover_from_live_console_completes_match_for_chosen_team(): void
    {
        [$session, $host] = $this->createSession(4, 1, 'Total 21 Points');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        $this->postPoints($host, $session, 'round_1', 1, 1, ['A'])->assertOk();

        // Same batch shape the Walkover button sends: Team B wins although Team A leads 1-0
        $this->actingAs($host)->postJson(route('scoring.update-score'), [
            'game_id' => $session->session_id,
            'round' => 'round_1',
            'match_key' => 'round_1',
            'court' => 1,
            'action' => 'batch_events',
            'client_id' => 'regression',
            'client_seq' => 2,
            'is_walkover' => true,
            'events' => [['action' => 'walkover', 'team' => 'B', 'status' => 'completed', 'games_a' => 1, 'games_b' => 0, 'event_id' => uniqid('wo', true)]],
        ])->assertOk();

        $saved = Cache::get("scoring.game_{$session->session_id}")['round_1'];
        $this->assertSame('completed', $saved['status']);
        $this->assertSame('Team B', $saved['winner_team']);
        $this->assertSame([1, 0], [(int) $saved['games_a'], (int) $saved['games_b']]);

        $match = $this->scheduledRounds($session)[1]['matches'][0];
        $ranked = collect($this->actingAs($host)->get(route('scoring.recap', $session->session_id))->assertOk()->viewData('rankedPlayers'));
        foreach ([[$match['team_b'], 1], [$match['team_a'], 0]] as [$team, $wins]) {
            foreach ($team as $player) {
                $this->assertSame($wins, $ranked->firstWhere('name', $player['name'])['wins'] ?? null, "Wins {$player['name']}");
            }
        }
    }

    #[DataProvider('walkoverFinishCases')]
    public function test_session_whose_last_match_ended_by_walkover_can_be_finished(string $scoringSystem, int $lastRound, int $gamesA, bool $cacheExpired): void
    {
        [$session, $host] = $this->createSession(4, 1, $scoringSystem);
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        for ($round = 1; $round <= $lastRound; $round++) {
            if ($round > 1) {
                $this->advanceRound($session, $host, $round - 1);
            }
            $this->postWalkover($host, $session, $round, $gamesA)->assertJson(['status' => 'completed', 'winner_team' => 'Team B']);
        }
        if ($cacheExpired) {
            Cache::forget("scoring.game_{$session->session_id}");
        }

        // Same fields the live console form sends: sets are recomputed from games, so they favour the leading team
        $this->actingAs($host)->post(route('scoring.finish'), [
            'game_id' => $session->session_id, 'round' => "round_{$lastRound}", 'match_key' => "round_{$lastRound}", 'status' => 'completed', 'is_stopped' => '0',
            'score_a' => $gamesA, 'score_b' => 0, 'sets_a' => $gamesA, 'sets_b' => 0, 'games_a' => $gamesA, 'games_b' => 0,
            'set_history' => json_encode([['set' => 1, 'score_a' => $gamesA, 'score_b' => 0]]), 'winner_team' => 'Team B',
        ])->assertSessionHasNoErrors()->assertRedirect(route('scoring.recap', $session->session_id));

        $this->assertSame('Finished', $session->fresh()->status_session);
        $this->assertDatabaseHas('tb_match', [
            'nomor_match' => $lastRound, 'status_match' => 'Completed', 'winner_team' => 'Team B', 'hasil_pertandingan' => "Walkover ({$gamesA} - 0)",
        ]);
        $recap = $this->actingAs($host)->get(route('scoring.recap', $session->session_id))->assertOk();
        $expectedWins = array_fill_keys(['P1', 'P2', 'P3', 'P4'], 0);
        $badges = $this->winBadgeTeams($recap);
        $this->assertCount($lastRound, $badges);
        foreach (array_values($this->scheduledRounds($session)) as $index => $round) {
            $winners = $round['matches'][0]['team_b_names'];
            $this->assertEqualsCanonicalizing($winners, explode(' & ', $badges[$index]));
            foreach ($winners as $name) {
                $expectedWins[$name]++;
            }
        }
        $this->assertEquals($expectedWins, collect($recap->viewData('rankedPlayers'))->pluck('wins', 'name')->all());
    }

    /**
     * @return array<string, array{0: string, 1: int, 2: int, 3: bool}>
     */
    public static function walkoverFinishCases(): array
    {
        return [
            'loser leads on points' => ['Total 21 Points', 1, 1, false],
            'loser leads on games' => ['Standard 2', 1, 1, false],
            'loser leads in a set' => ['Total of 3', 3, 1, false],
            'no game played' => ['Standard 2', 1, 0, false],
            'score cache expired' => ['Total of 3', 3, 1, true],
        ];
    }

    #[DataProvider('drawFinishCases')]
    public function test_session_whose_last_match_ended_level_is_recorded_as_a_draw(bool $isSynced, bool $cacheExpired): void
    {
        [$session, $host] = $this->createSession(4, 1, 'Total 16 Points');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        if ($isSynced) {
            $this->postPoints($host, $session, 'round_1', 1, 1, [...array_fill(0, 8, 'A'), ...array_fill(0, 8, 'B')])
                ->assertJson(['games_a' => 8, 'games_b' => 8, 'status' => 'completed', 'winner_team' => null]);
        }
        if ($cacheExpired) {
            Cache::forget("scoring.game_{$session->session_id}");
        }

        // The live console form names Team A as the winner of a level score
        $this->actingAs($host)->post(route('scoring.finish'), [
            'game_id' => $session->session_id, 'round' => 'round_1', 'match_key' => 'round_1', 'status' => 'completed', 'is_stopped' => '0',
            'score_a' => 8, 'score_b' => 8, 'sets_a' => 0, 'sets_b' => 0, 'games_a' => 8, 'games_b' => 8,
            'set_history' => json_encode([['set' => 1, 'score_a' => 8, 'score_b' => 8]]), 'winner_team' => 'Team A',
        ])->assertSessionHasNoErrors()->assertRedirect(route('scoring.recap', $session->session_id));

        $this->assertDatabaseHas('tb_match', ['nomor_match' => 1, 'status_match' => 'Completed', 'winner_team' => null]);
        $this->assertSame(array_fill(0, 4, 'Seri'), DB::table('tb_playing_history')->pluck('status_permainan')->all());
        $recap = $this->actingAs($host)->get(route('scoring.recap', $session->session_id))->assertOk();
        $this->assertSame([], $this->winBadgeTeams($recap));
        $this->assertSame([0, 0, 0, 0], collect($recap->viewData('rankedPlayers'))->pluck('wins')->all());
    }

    /**
     * @return array<string, array{0: bool, 1: bool}>
     */
    public static function drawFinishCases(): array
    {
        return [
            'score recorded by the server' => [true, false],
            'score cache expired' => [true, true],
            'final score only in the form' => [false, false],
        ];
    }

    public function test_last_match_stopped_at_a_level_score_gives_no_team_a_set(): void
    {
        [$session, $host] = $this->createSession(4, 1, 'Total of 3');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        $this->completeRoundAndAdvance($session, $host, 1);
        $this->completeRoundAndAdvance($session, $host, 2);
        $cacheKey = "scoring.game_{$session->session_id}";
        Cache::put($cacheKey, [...Cache::get($cacheKey), 'round_3' => ['status' => 'stopped', 'games_a' => 3, 'games_b' => 3]], now()->addHour());

        $this->actingAs($host)->post(route('scoring.finish'), [
            'game_id' => $session->session_id, 'round' => 'round_3', 'match_key' => 'round_3', 'status' => 'stopped', 'is_stopped' => '1',
            'games_a' => 3, 'games_b' => 3,
        ])->assertSessionHasNoErrors()->assertRedirect(route('scoring.recap', $session->session_id));

        $match = DB::table('tb_match')->where('nomor_match', 3)->first();
        $this->assertSame(['Stopped', null], [$match->status_match, $match->winner_team]);
        $this->assertDatabaseHas('tb_score', ['match_id' => $match->match_id, 'game_score_a' => 3, 'game_score_b' => 3, 'set_score_a' => 0, 'set_score_b' => 0]);
    }

    public function test_points_of_a_running_match_are_saved_with_few_database_queries(): void
    {
        [$session, $host] = $this->createSession(8, 1, 'Total 16 Points');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        $this->completeRoundAndAdvance($session, $host, 1);
        $this->postPoints($host, $session, 'round_2', 1, 1, ['A'])->assertOk();
        // The live console polls the score between points, which replaces the cached score with the database copy
        $this->getJson(route('scoring.get-score', ['gameId' => $session->session_id, 'round' => 'round_2', 'match_key' => 'round_2']))->assertOk();
        $eventLogs = DB::table('tb_score')->where('status_score', 'EventLog')->count();

        DB::enableQueryLog();
        $response = $this->postPoints($host, $session, 'round_2', 1, 1, ['A', 'B', 'A']);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertOk()->assertJson(['games_a' => 3, 'games_b' => 1, 'status' => 'in_progress']);
        // Each query is a round trip to a remote database: one point used to take about 100 of them
        $this->assertLessThanOrEqual(12, count($queries), implode("\n", array_column($queries, 'query')));
        $this->assertSame($eventLogs + 3, DB::table('tb_score')->where('status_score', 'EventLog')->count());
    }

    public function test_opening_the_live_page_loads_the_session_and_its_matches_once(): void
    {
        [$session, $host] = $this->createSession(8, 2, 'Total 21 Points');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        $this->postPoints($host, $session, 'round_1', 1, 2, ['A', 'B', 'A'])->assertOk();
        $this->get(route('scoring.live', $session->session_id))->assertOk();

        DB::enableQueryLog();
        $response = $this->get(route('scoring.live', $session->session_id));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertOk()->assertViewHas('currentScore', fn (array $score) => $score['games_a'] === 2 && $score['games_b'] === 1);
        // Each query is a round trip to a remote database: this page used to take about 100 of them
        $this->assertLessThanOrEqual(18, count($queries), implode("\n", array_column($queries, 'query')));
    }

    public function test_opening_the_recap_loads_the_matches_once_for_all_players(): void
    {
        [$session, $host, $players] = $this->createSession(8, 2, 'Total 21 Points');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        $this->postPoints($host, $session, 'round_1', 1, 2, array_fill(0, 21, 'A'))->assertJson(['status' => 'completed']);
        DB::table('tb_match')->where('nomor_match', 1)->update(['waktu_mulai' => '2026-12-10 08:00:00', 'waktu_selesai' => '2026-12-10 08:25:00']);
        $playedIds = DB::table('tb_match_participant')->where('match_id', DB::table('tb_match')->where('nomor_match', 1)->value('match_id'))->pluck('player_id')->all();

        DB::enableQueryLog();
        $response = $this->get(route('scoring.recap', $session->session_id));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $durations = [];
        foreach ($players as $player) {
            $durations[$player->nama] = in_array($player->player_id, $playedIds) ? '25m' : '0m';
        }
        $response->assertOk()->assertViewHas('storyPlayerStats', fn (array $stats) => collect($stats)->map(fn (array $card) => $card['duration_played'])->sortKeys()->all() === $durations);
        // Each query is a round trip to a remote database: this page used to take two more of them per player
        $this->assertLessThanOrEqual(20, count($queries), implode("\n", array_column($queries, 'query')));
    }

    public function test_running_match_stopped_in_the_database_refuses_more_points(): void
    {
        [$session, $host] = $this->createSession(4, 1, 'Total 16 Points');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        $this->postPoints($host, $session, 'round_1', 1, 1, ['A'])->assertOk();
        DB::table('tb_match')->where('nomor_match', 1)->update(['status_match' => 'Stopped', 'stop_reason' => 'Hujan']);

        $this->postPoints($host, $session, 'round_1', 1, 1, ['A'])
            ->assertUnprocessable()->assertJson(['already_stopped' => true, 'stop_reason' => 'Hujan']);

        $this->assertDatabaseMissing('tb_score', ['game_score_a' => 2]);
    }

    public function test_guest_opening_the_recap_leaves_a_running_session_running(): void
    {
        [$session, $host] = $this->createSession(8, 2, 'Total 21 Points');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        $this->postPoints($host, $session, 'round_1', 1, 2, array_fill(0, 21, 'A'))->assertJson(['status' => 'completed']);
        $this->postPoints($host, $session, 'round_1', 2, 2, ['A', 'A', 'B'])->assertJson(['status' => 'in_progress']);
        $scoresBefore = Cache::get("scoring.game_{$session->session_id}");
        $running = $this->scheduledRounds($session)[1]['matches'][1];

        auth()->logout();
        $recap = $this->get(route('scoring.recap', $session->session_id))->assertOk();

        $this->assertSame($scoresBefore, Cache::get("scoring.game_{$session->session_id}"));
        $this->getJson(route('scoring.get-score', ['gameId' => $session->session_id, 'round' => 'round_1']))
            ->assertOk()->assertJson(['is_session_finished' => false]);
        $leader = collect($recap->viewData('rankedPlayers'))->firstWhere('name', $running['team_a'][0]['name']);
        $this->assertSame(0, $leader['wins'], 'Match yang masih berjalan belum dihitung sebagai kemenangan.');
        $this->actingAs($host)->get(route('scoring.live', $session->session_id))->assertOk();
    }

    public function test_score_polling_with_a_mismatched_round_does_not_copy_scores_into_another_match(): void
    {
        [$session, $host] = $this->createSession(8, 2, 'Total 21 Points');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        $this->postPoints($host, $session, 'round_1', 1, 2, ['A', 'A'])->assertOk();
        Cache::forget("scoring.game_{$session->session_id}.round_1_court_1");
        Cache::forget("scoring.game_{$session->session_id}");

        // A guest asks for round 1 while naming the round 2 match key
        auth()->logout();
        $this->getJson(route('scoring.get-score', ['gameId' => $session->session_id, 'round' => 'round_1', 'match_key' => 'round_2_court_1']))->assertOk();

        $this->assertNull(Cache::get("scoring.game_{$session->session_id}.round_2_court_1"));
        $this->assertArrayNotHasKey('round_2_court_1', Cache::get("scoring.game_{$session->session_id}", []));
    }

    public function test_score_polling_during_an_undo_of_the_final_point_reports_the_match_as_running(): void
    {
        [$session, $host] = $this->createSession(4, 1, 'Total 21 Points');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        $this->postPoints($host, $session, 'round_1', 1, 1, [...array_fill(0, 11, 'A'), ...array_fill(0, 10, 'B')])
            ->assertJson(['status' => 'completed']);
        // The undo commits after the poll has read the match but before it reads the scores
        $undone = false;
        DB::listen(function ($query) use (&$undone): void {
            if ($undone || ! str_starts_with($query->sql, 'select * from "tb_match"') || ! str_contains($query->sql, '"nomor_match" = ?')) {
                return;
            }
            $undone = true;
            $version = DB::table('tb_match')->where('nomor_match', 1)->value('version') + 1;
            DB::table('tb_match')->where('nomor_match', 1)->update(['status_match' => 'In Progress', 'winner_team' => null, 'version' => $version]);
            DB::table('tb_score')->where('status_score', 'Final')->update(['status_score' => 'In Progress', 'game_score_b' => 9, 'version' => $version]);
        });
        $poll = fn () => $this->getJson(route('scoring.get-score', ['gameId' => $session->session_id, 'round' => 'round_1', 'match_key' => 'round_1']));

        $duringUndo = $poll();
        $fromCache = $poll();

        $this->assertTrue($undone);
        $duringUndo->assertOk()->assertJson(['games_a' => 11, 'games_b' => 9, 'status' => 'in_progress', 'winner_team' => null]);
        $fromCache->assertOk()->assertJson(['games_a' => 11, 'games_b' => 9, 'status' => 'in_progress', 'winner_team' => null]);
    }

    public function test_host_arranges_the_lineup_of_the_unstarted_round_of_a_free_draw(): void
    {
        [$session, $host, $players] = $this->createSession(5, 1, 'Total 21 Points', 'Undian Bebas');
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        $this->completeRoundAndAdvance($session, $host, 1);
        $this->actingAs($host)->get(route('games.drawing', $session->session_id))->assertOk()->assertSee('Susun Manual');

        $roundTwo = $this->scheduledRounds($session)[2];
        $match = $roundTwo['matches'][0];
        $benchName = $roundTwo['rotation_bench'][0];
        $bench = collect($players)->firstWhere('nama', $benchName);
        [$courtA, $courtB] = [$match['team_a'][0], $match['team_b'][0]];
        $member = User::where('user_id', $players[1]->user_id)->first();
        // Slot urut per court: tim A lalu tim B. Pemain bangku naik ke tim A, courtA turun ke bangku.
        $lineup = ['lineup' => [$bench->player_id, $courtB['id'], $match['team_a'][1]['id'], $match['team_b'][1]['id']]];
        $url = route('games.round-lineup', $session->session_id);

        $this->actingAs($member)->post($url, $lineup)->assertForbidden();
        $this->actingAs($host)->post($url, ['lineup' => [$bench->player_id, $courtB['id']]])->assertSessionHas('warning');
        $this->actingAs($host)->post($url, $lineup)->assertSessionHas('success');

        $swappedRound = $this->scheduledRounds($session)[2];
        $teamA = $this->teamIds($swappedRound['matches'][0]['team_a']);
        $teamB = $this->teamIds($swappedRound['matches'][0]['team_b']);
        $expectedA = [(int) $bench->player_id, (int) $courtB['id']];
        $expectedB = [(int) $match['team_a'][1]['id'], (int) $match['team_b'][1]['id']];
        sort($expectedA);
        sort($expectedB);
        $this->assertSame([$expectedA, $expectedB], [$teamA, $teamB]);
        $this->assertSame([$courtA['name']], $swappedRound['rotation_bench']);
        $this->assertContains($bench->nama, $swappedRound['matches'][0]['team_a_names']);

        $dbSides = DB::table('tb_match_participant')
            ->join('tb_match', 'tb_match.match_id', '=', 'tb_match_participant.match_id')
            ->where('tb_match.nomor_match', 2)
            ->pluck('tb_match_participant.side', 'tb_match_participant.player_id')
            ->map(fn ($side) => strtoupper($side))
            ->sortKeys()
            ->all();
        $expectedSides = array_fill_keys($expectedA, 'A') + array_fill_keys($expectedB, 'B');
        ksort($expectedSides);
        $this->assertSame($expectedSides, $dbSides, 'Match ronde yang sudah tercatat di DB ikut ditukar.');

        $scores = Cache::get("scoring.game_{$session->session_id}", []);
        $scores['_meta']['opened_round_2'] = true;
        Cache::put("scoring.game_{$session->session_id}", $scores, now()->addHour());
        $this->actingAs($host)->post($url, ['lineup' => [$courtA['id'], $courtB['id'], $match['team_a'][1]['id'], $match['team_b'][1]['id']]])->assertSessionHas('warning');
        $this->assertSame($swappedRound, $this->scheduledRounds($session)[2]);
    }

    public function test_recap_keeps_players_with_the_same_name_as_separate_rows(): void
    {
        [$session, $host, $players] = $this->createSession(4, 1, 'Total 21 Points');
        $players[2]->update(['nama' => 'P1']);
        $this->actingAs($host)->getJson(route('games.drawing', ['id' => $session->session_id, 'json' => 1]))->assertOk();
        $this->postPoints($host, $session, 'round_1', 1, 1, [...array_fill(0, 15, 'A'), ...array_fill(0, 6, 'B')])
            ->assertJson(['status' => 'completed']);

        $rows = collect($this->actingAs($host)->get(route('scoring.recap', $session->session_id))->assertOk()->viewData('rankedPlayers'));

        $this->assertCount(4, $rows);
        $sameName = $rows->where('name', 'P1')->sortBy('player_id')->values();
        $this->assertSame([(int) $players[0]->player_id, (int) $players[2]->player_id], $sameName->pluck('player_id')->map('intval')->all());
        $this->assertSame([1, 1], $sameName->pluck('matches')->all(), 'Tiap pemain bernama sama hanya menghitung match miliknya sendiri.');
    }

    public function test_kudos_need_a_session_player_recipient_and_a_known_badge_but_spectators_may_give_them(): void
    {
        $outsider = User::create(['nama' => 'Outsider', 'email' => 'out_'.uniqid().'@matcha.test', 'role' => 'member', 'password' => bcrypt('secret')]);
        // Same name as session player P3, created first so a global name lookup would pick it
        $namesake = Player::create(['user_id' => $outsider->user_id, 'nama' => 'P3', 'gender' => 'Male', 'level' => 'Intermediate']);
        [$session, , $players] = $this->createSession(4, 1, 'Total 21 Points');
        $member = User::find($players[1]->user_id);
        $giveKudos = fn (User $giver, array $data) => $this->actingAs($giver)->postJson(route('scoring.kudos.toggle'), [
            'session_id' => $session->session_id, 'player_name' => 'P3', 'badge' => '🎾 Super Forehand', ...$data,
        ]);

        $giveKudos($member, ['player_id' => $namesake->player_id])->assertUnprocessable();
        $giveKudos($member, ['badge' => 'Spam Badge'])->assertUnprocessable();
        $giveKudos($member, [])->assertOk()->assertJson(['active' => true, 'count' => 1]);
        // Spectator (not host, not a session player) may give kudos to a session player
        $giveKudos($outsider, ['player_id' => $players[2]->player_id])->assertOk()->assertJson(['active' => true, 'count' => 2]);
        $giveKudos($member, ['player_name' => 'Orang Asing QC'])->assertUnprocessable();
        // Team rows carry no player ID: the name lists the session players of the team
        $giveKudos($member, ['player_name' => 'P1 & P2'])->assertOk()->assertJson(['active' => true, 'count' => 1]);

        $this->assertDatabaseCount('tb_kudos', 3);
        $this->assertDatabaseHas('tb_kudos', ['giver_user_id' => $member->user_id, 'recipient_player_id' => null, 'recipient_name' => 'P1 & P2']);
        $this->assertDatabaseHas('tb_kudos', ['giver_user_id' => $member->user_id, 'recipient_player_id' => $players[2]->player_id, 'recipient_name' => 'P3']);
        $this->assertDatabaseHas('tb_kudos', ['giver_user_id' => $outsider->user_id, 'recipient_player_id' => $players[2]->player_id, 'recipient_name' => 'P3']);
    }

    /**
     * @param  array<int, Player>  $players
     * @return array<int, int> rest count keyed by player ID
     */
    private function restCounts(SessionModel $session, array $players): array
    {
        $restCounts = array_fill_keys(array_map(fn (Player $player) => (int) $player->player_id, $players), 0);
        foreach ($this->scheduledRounds($session) as $roundData) {
            $playing = [];
            foreach ($roundData['matches'] as $match) {
                $playing = array_merge($playing, $this->teamIds($match['team_a']), $this->teamIds($match['team_b']));
            }
            foreach (array_diff(array_keys($restCounts), $playing) as $restingId) {
                $restCounts[$restingId]++;
            }
        }

        return $restCounts;
    }

    /** Post the batch the live console sends when the host gives Team B a walkover. */
    private function postWalkover(User $host, SessionModel $session, int $round, int $gamesA): TestResponse
    {
        return $this->actingAs($host)->postJson(route('scoring.update-score'), [
            'game_id' => $session->session_id, 'round' => "round_{$round}", 'match_key' => "round_{$round}", 'court' => 1,
            'action' => 'batch_events', 'client_id' => 'regression', 'client_seq' => 2, 'is_walkover' => true,
            'events' => [['action' => 'walkover', 'team' => 'B', 'status' => 'completed', 'games_a' => $gamesA, 'games_b' => 0, 'event_id' => uniqid('wo', true)]],
        ])->assertOk();
    }

    /**
     * Teams carrying the WIN badge in the recap match history.
     *
     * @return array<int, string>
     */
    private function winBadgeTeams(TestResponse $recap): array
    {
        preg_match_all('/>([^<>]+)<\/span>\s*<span[^>]*>WIN<\/span>/', $recap->getContent(), $badges);

        return array_map(fn (string $names) => html_entity_decode($names), $badges[1]);
    }

    /** Post one batch of add_point events like the live console does. */
    private function postPoints(User $host, SessionModel $session, string $round, int $matchNumber, int $matchCount, array $teams): TestResponse
    {
        return $this->actingAs($host)->postJson(route('scoring.update-score'), [
            'game_id' => $session->session_id,
            'round' => $round,
            'match_key' => ScoringService::buildMatchKey($round, $matchNumber, $matchCount),
            'court' => $matchNumber,
            'action' => 'batch_events',
            'client_id' => 'regression',
            'client_seq' => 1,
            'events' => array_map(fn (string $team) => ['action' => 'add_point', 'team' => $team, 'event_id' => uniqid('ev', true)], $teams),
        ]);
    }

    /**
     * @return array{0: SessionModel, 1: User, 2: array<int, Player>}
     */
    private function createSession(int $playerCount, int $courtCount, string $scoringSystem, string $format = 'Americano'): array
    {
        $host = User::create(['nama' => 'Host', 'email' => 'host_'.uniqid().'@matcha.test', 'role' => 'host', 'password' => bcrypt('secret')]);
        $session = SessionModel::create([
            'sport_id' => 1,
            'host_user_id' => $host->user_id,
            'nama_session' => 'Audit Regression',
            'scoring_system' => $scoringSystem,
            'status_session' => 'In Progress',
            'jenis_permainan' => 'Double',
            'jumlah_pemain' => $playerCount,
        ]);
        for ($c = 1; $c <= $courtCount; $c++) {
            $court = Court::create(['nama_court' => "Court {$c}", 'venue_id' => 1]);
            DB::table('tb_session_court')->insert(['session_id' => $session->session_id, 'court_id' => $court->court_id]);
        }

        $players = [];
        for ($p = 1; $p <= $playerCount; $p++) {
            $user = $p === 1 ? $host : User::create(['nama' => "U{$p}", 'email' => "u{$p}_".uniqid().'@matcha.test', 'role' => 'member', 'password' => bcrypt('secret')]);
            $player = Player::create(['user_id' => $user->user_id, 'nama' => "P{$p}", 'gender' => 'Male', 'level' => 'Intermediate']);
            DB::table('tb_session_player')->insert(['session_id' => $session->session_id, 'player_id' => $player->player_id, 'team_slot' => $p]);
            $players[] = $player;
        }

        $formatId = DB::table('tb_match_format')->insertGetId(['nama_format' => $format]);
        DB::table('tb_drawing')->insert(['session_id' => $session->session_id, 'match_format_id' => $formatId, 'tanggal_drawing' => now()->toDateString()]);

        return [$session, $host, $players];
    }

    /** Mark every court of the round completed in the live score cache, then ask for the next round. */
    private function completeRoundAndAdvance(SessionModel $session, User $host, int $round): void
    {
        // Live console keys follow the round's match count (team formats can exceed the court count)
        $matchCount = count($this->scheduledRounds($session)[$round]['matches'] ?? [])
            ?: DB::table('tb_session_court')->where('session_id', $session->session_id)->count();
        $cacheKey = "scoring.game_{$session->session_id}";
        $scores = Cache::get($cacheKey, []);
        for ($match = 1; $match <= $matchCount; $match++) {
            $scores[ScoringService::buildMatchKey("round_{$round}", $match, $matchCount)] = ['status' => 'completed', 'games_a' => 11, 'games_b' => 10];
        }
        Cache::put($cacheKey, $scores, now()->addHour());

        $this->advanceRound($session, $host, $round);
    }

    private function advanceRound(SessionModel $session, User $host, int $round): void
    {
        $this->actingAs($host)->post(route('scoring.next-round'), [
            'game_id' => $session->session_id,
            'current_round' => "round_{$round}",
            'next_round' => 'round_'.($round + 1),
        ])->assertRedirect(route('games.drawing', ['id' => $session->session_id, 'round' => $round + 1]));
    }

    /** @return array<int, array<string, mixed>> */
    private function scheduledRounds(SessionModel $session): array
    {
        return Cache::get("drawing.schedule_{$session->session_id}")['rounds'] ?? [];
    }

    /** @return array<int, int> */
    private function idsOf(array $players, array $indexes): array
    {
        $ids = array_map(fn (int $index) => (int) $players[$index]->player_id, $indexes);
        sort($ids);

        return $ids;
    }

    /** @return array<int, int> */
    private function teamIds(array $team): array
    {
        // Team rounds from TeamAmericanoService store the side as {players: [...]}
        $ids = array_map(fn (array $player) => (int) ($player['id'] ?? $player['player_id']), $team['players'] ?? $team);
        sort($ids);

        return $ids;
    }

    private function createSchema(): void
    {
        Schema::create('tb_sport', function ($t) {
            $t->id('sport_id');
            $t->string('nama_sport')->default('Padel');
            $t->timestamps();
        });
        Schema::create('tb_venue', function ($t) {
            $t->id('venue_id');
            $t->string('nama_venue')->default('Arena');
            $t->timestamps();
        });
        Schema::create('tb_user', function ($t) {
            $t->id('user_id');
            $t->string('nama')->default('User');
            $t->string('no_hp')->nullable();
            $t->string('email')->unique();
            $t->string('password')->default('password');
            $t->string('role')->default('member');
            $t->timestamps();
        });
        Schema::create('tb_session', function ($t) {
            $t->id('session_id');
            $t->unsignedBigInteger('host_user_id')->nullable();
            $t->unsignedBigInteger('sport_id')->nullable();
            $t->unsignedBigInteger('venue_id')->nullable();
            $t->string('nama_session')->default('Session');
            $t->string('scoring_system')->default('Total of 3');
            $t->string('waktu_session')->nullable();
            $t->dateTime('datetime')->nullable();
            $t->string('status_session')->default('In Progress');
            $t->integer('jumlah_pemain')->default(4);
            $t->string('jenis_permainan')->default('Single');
            $t->string('active_round', 32)->nullable();
            $t->string('rank_by')->default('point');
            $t->string('share_token')->nullable();
            $t->timestamps();
        });
        Schema::create('tb_court', function ($t) {
            $t->id('court_id');
            $t->unsignedBigInteger('venue_id')->nullable();
            $t->string('nama_court');
            $t->timestamps();
        });
        Schema::create('tb_session_court', function ($t) {
            $t->unsignedBigInteger('session_id');
            $t->unsignedBigInteger('court_id');
        });
        Schema::create('tb_player', function ($t) {
            $t->id('player_id');
            $t->unsignedBigInteger('user_id')->nullable();
            $t->unsignedBigInteger('community_id')->nullable();
            $t->string('nama');
            $t->integer('usia')->nullable();
            $t->string('gender')->nullable();
            $t->string('level')->nullable();
            $t->float('rating')->nullable();
            $t->string('no_hp')->nullable();
            $t->string('email')->nullable();
            $t->timestamps();
        });
        Schema::create('tb_session_player', function ($t) {
            $t->unsignedBigInteger('session_id');
            $t->unsignedBigInteger('player_id');
            $t->string('status')->default('active');
            $t->dateTime('withdrawn_at')->nullable();
            $t->text('withdrawn_reason')->nullable();
            $t->unsignedBigInteger('withdrawn_match_id')->nullable();
            $t->unsignedBigInteger('team_slot')->nullable();
        });
        Schema::create('tb_match_format', function ($t) {
            $t->id('match_format_id');
            $t->string('nama_format')->default('americano');
            $t->timestamps();
        });
        Schema::create('tb_drawing', function ($t) {
            $t->id('drawing_id');
            $t->unsignedBigInteger('session_id');
            $t->unsignedBigInteger('match_format_id')->default(1);
            $t->date('tanggal_drawing')->nullable();
            $t->time('jam_drawing')->nullable();
            $t->timestamps();
        });
        Schema::create('tb_match', function ($t) {
            $t->id('match_id');
            $t->unsignedBigInteger('drawing_id');
            $t->unsignedBigInteger('court_id')->nullable();
            $t->integer('nomor_match');
            $t->string('status_match')->default('In Progress');
            $t->dateTime('waktu_mulai')->nullable();
            $t->dateTime('waktu_selesai')->nullable();
            $t->string('hasil_pertandingan')->nullable();
            $t->string('winner_team')->nullable();
            $t->string('stop_type')->nullable();
            $t->text('stop_reason')->nullable();
            $t->unsignedBigInteger('stopped_by_user_id')->nullable();
            $t->dateTime('stopped_at')->nullable();
            $t->text('withdrawn_player_ids')->nullable();
            $t->text('player_notes')->nullable();
            $t->integer('version')->nullable();
            $t->string('last_event_id')->nullable();
            $t->timestamps();
        });
        Schema::create('tb_match_participant', function ($t) {
            $t->unsignedBigInteger('match_id');
            $t->unsignedBigInteger('player_id');
            $t->string('side');
            $t->primary(['match_id', 'player_id']);
        });
        Schema::create('tb_score', function ($t) {
            $t->id('score_id');
            $t->unsignedBigInteger('match_id');
            $t->integer('set_number')->default(1);
            $t->integer('game_number')->default(1);
            $t->string('point_score_a')->default('0');
            $t->string('point_score_b')->default('0');
            $t->integer('game_score_a')->default(0);
            $t->integer('game_score_b')->default(0);
            $t->integer('set_score_a')->default(0);
            $t->integer('set_score_b')->default(0);
            $t->integer('score_side_a')->default(0);
            $t->integer('score_side_b')->default(0);
            $t->string('scoring_system')->default('Total of 3');
            $t->string('status_score')->default('In Progress');
            $t->integer('version')->nullable();
            $t->string('last_event_id')->nullable();
            $t->timestamps();
        });
        Schema::create('tb_playing_history', function ($t) {
            $t->id('history_id');
            $t->unsignedBigInteger('player_id');
            $t->unsignedBigInteger('match_id');
            $t->integer('jumlah_permainan')->default(1);
            $t->dateTime('waktu_permainan')->nullable();
            $t->string('status_permainan')->nullable();
            $t->unsignedBigInteger('partner_player_id')->nullable();
            $t->unsignedBigInteger('opponent_player_id')->nullable();
            $t->dateTime('created_at')->nullable();
        });
        Schema::create('tb_kudos', function ($t) {
            $t->id('kudos_id');
            $t->unsignedBigInteger('session_id')->index();
            $t->unsignedBigInteger('giver_user_id')->nullable()->index();
            $t->unsignedBigInteger('recipient_player_id')->nullable()->index();
            $t->string('recipient_name')->index();
            $t->string('badge');
            $t->timestamps();
        });
    }
}
