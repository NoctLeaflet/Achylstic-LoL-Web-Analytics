<?php

namespace Tests\Feature;

use App\Models\GameMatch;
use App\Services\Riot\MatchService;
use App\Services\Riot\TimelineParser;
use App\Services\Stats\MatchTimeline;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\Support\RiotFixtures;
use Tests\TestCase;

class MatchDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Sleep::fake();
    }

    protected function tearDown(): void
    {
        Sleep::fake(false);

        parent::tearDown();
    }

    /** @return array<string, mixed> */
    private function payload(string $id = 'SG2_1001'): array
    {
        $payload = RiotFixtures::match($id);
        $first = &$payload['info']['participants'][0];
        $first += [
            'wardsKilled' => 4, 'visionWardsBoughtInGame' => 2,
            'spell1Casts' => 172, 'spell2Casts' => 184, 'spell3Casts' => 62, 'spell4Casts' => 14,
            'summoner1Casts' => 6, 'summoner2Casts' => 14,
            'onMyWayPings' => 3, 'getBackPings' => 5, 'assistMePings' => 0,
        ];

        return $payload;
    }

    /** @return array<string, mixed> */
    private function timelineWithEvents(string $id = 'SG2_1001'): array
    {
        return RiotFixtures::timeline($id, [], [
            ['type' => 'CHAMPION_KILL', 'timestamp' => 300000, 'killerId' => 1, 'victimId' => 6, 'assistingParticipantIds' => [2, 3], 'position' => ['x' => 7000, 'y' => 7000]],
            ['type' => 'ELITE_MONSTER_KILL', 'timestamp' => 600000, 'killerTeamId' => 100, 'monsterType' => 'DRAGON', 'monsterSubType' => 'FIRE_DRAGON'],
            ['type' => 'BUILDING_KILL', 'timestamp' => 900000, 'teamId' => 200, 'buildingType' => 'TOWER_BUILDING', 'towerType' => 'OUTER_TURRET', 'laneType' => 'MID_LANE'],
            ['type' => 'ELITE_MONSTER_KILL', 'timestamp' => 1500000, 'killerTeamId' => 200, 'monsterType' => 'BARON_NASHOR'],
        ]);
    }

    public function test_a_new_match_keeps_wards_casts_and_pings(): void
    {
        $match = app(MatchService::class)->store($this->payload());
        $first = $match->participants()->where('puuid', 'puuid-SG2_1001-0')->sole();

        $this->assertSame(4, $first->wards_killed);
        $this->assertSame(2, $first->control_wards_bought);
        $this->assertSame(['q' => 172, 'w' => 184, 'e' => 62, 'r' => 14, 'd' => 6, 'f' => 14], $first->spell_casts);
        $this->assertSame(['getBackPings' => 5, 'onMyWayPings' => 3], $first->pings);
    }

    public function test_the_parser_keeps_kills_and_objectives_with_the_team_that_took_them(): void
    {
        $events = (new TimelineParser)->events($this->timelineWithEvents());

        $this->assertCount(10, $events['players']);
        $this->assertSame([[300, 1, 6, [2, 3], 7000, 7000]], $events['kills']);
        $this->assertSame([
            [600, 100, 'DRAGON', 'FIRE_DRAGON', 0, 0, 0, ''],
            // The red team lost the turret, so the blue team took it.
            [900, 100, 'TOWER_BUILDING', 'OUTER_TURRET', 0, 0, 0, 'MID_LANE'],
            [1500, 200, 'BARON_NASHOR', '', 0, 0, 0, ''],
        ], $events['objectives']);
    }

    public function test_the_parser_keeps_where_every_champion_stood_each_minute(): void
    {
        $timeline = $this->timelineWithEvents();
        $timeline['info']['frames'][0]['participantFrames']['1']['position'] = ['x' => 600, 'y' => 700];

        $positions = (new TimelineParser)->events($timeline)['positions'];

        $this->assertCount(count($timeline['info']['frames']), $positions);
        $this->assertSame([600, 700], $positions[0][0]);
        $this->assertNull($positions[0][1]);
    }

    public function test_the_backfill_fetches_events_without_positions_once_more(): void
    {
        $match = app(MatchService::class)->store($this->payload());
        $match->update(['timeline_fetched_at' => now(), 'timeline_events' => ['players' => ['a'], 'kills' => [], 'objectives' => []]]);

        Http::fake(fn () => Http::response($this->timelineWithEvents()));

        $this->artisan('riot:backfill-details')->expectsOutputToContain('1 match dilengkapi')->assertSuccessful();
        $this->artisan('riot:backfill-details')->expectsOutputToContain('Semua match sudah lengkap.')->assertSuccessful();
        $this->assertArrayHasKey('positions', GameMatch::sole()->timeline_events);
    }

    public function test_the_timeline_shows_team_logos_and_the_summary_counts_objectives(): void
    {
        $match = app(MatchService::class)->store($this->payload());
        app(MatchService::class)->storeTimeline($match, $this->timelineWithEvents());

        $this->get('/matches/SG2_1001')->assertOk()
            ->assertSee('images/timeline/infernal-blue.png', false)
            ->assertSee('images/timeline/baron-red.png', false)
            ->assertSee('Mid Turret')
            ->assertSee('First Blood')
            ->assertSee('matchTimeline(', false)
            ->assertSee('Damage vs Gold');
    }

    public function test_the_timeline_says_who_took_each_objective(): void
    {
        $match = app(MatchService::class)->store($this->payload());
        app(MatchService::class)->storeTimeline($match, RiotFixtures::timeline('SG2_1001', [], [
            ['type' => 'ELITE_MONSTER_KILL', 'timestamp' => 600000, 'killerTeamId' => 100, 'killerId' => 2, 'monsterType' => 'DRAGON', 'monsterSubType' => 'FIRE_DRAGON'],
            ['type' => 'BUILDING_KILL', 'timestamp' => 700000, 'teamId' => 200, 'killerId' => 3, 'buildingType' => 'TOWER_BUILDING', 'laneType' => 'MID_LANE'],
            ['type' => 'BUILDING_KILL', 'timestamp' => 900000, 'teamId' => 200, 'killerId' => 0, 'buildingType' => 'TOWER_BUILDING', 'laneType' => 'TOP_LANE'],
        ]));

        $this->get('/matches/SG2_1001')->assertOk()
            ->assertSee('di-kill')
            ->assertSee('Infernal Drake oleh ')
            ->assertSee('Mid Turret oleh ')
            ->assertSee('dihancurkan minion')
            ->assertSee('Top Turret oleh minion');
    }

    public function test_monsters_stored_without_a_location_are_drawn_at_their_pit(): void
    {
        $match = app(MatchService::class)->store($this->payload());
        // The short form older matches were stored in: [seconds, team, kind, detail].
        $match->update(['timeline_events' => [
            'players' => ['puuid-SG2_1001-0'],
            'kills' => [],
            'objectives' => [[600, 100, 'DRAGON', 'FIRE_DRAGON'], [900, 200, 'BARON_NASHOR', ''], [1000, 100, 'TOWER_BUILDING', 'OUTER_TURRET']],
        ]]);

        $events = app(MatchTimeline::class)->build($match->fresh(), $match->participants()->with('player')->get())['events'];

        [$dragon, $baron, $tower] = $events;
        // Dragon pit bottom right, baron pit top left; a turret cannot be guessed.
        $this->assertGreaterThan(50, $dragon['spot'][0]);
        $this->assertGreaterThan(50, $dragon['spot'][1]);
        $this->assertLessThan(50, $baron['spot'][0]);
        $this->assertLessThan(50, $baron['spot'][1]);
        $this->assertNull($tower['spot']);
    }

    public function test_the_moments_of_a_player_come_from_the_timeline(): void
    {
        $match = app(MatchService::class)->store($this->payload());
        app(MatchService::class)->storeTimeline($match, $this->timelineWithEvents());
        $participants = $match->participants()->with('player')->get();
        $timeline = app(MatchTimeline::class)->build($match->fresh(), $participants);

        $killer = $participants->firstWhere('puuid', 'puuid-SG2_1001-0')->id;
        $victim = $participants->firstWhere('puuid', 'puuid-SG2_1001-5')->id;

        $this->assertSame(['minute' => 5, 'type' => 'kill'], array_slice(MatchTimeline::moments($timeline, $killer)[0], 0, 2));
        $this->assertSame('death', MatchTimeline::moments($timeline, $victim)[0]['type']);
        $this->assertSame([], MatchTimeline::moments(null, $killer));
    }

    public function test_storing_a_timeline_keeps_its_events(): void
    {
        $match = app(MatchService::class)->store($this->payload());

        app(MatchService::class)->storeTimeline($match, $this->timelineWithEvents());

        $this->assertCount(1, $match->fresh()->timeline_events['kills']);
    }

    public function test_the_backfill_completes_old_matches_and_then_has_nothing_left(): void
    {
        $match = app(MatchService::class)->store($this->payload());
        // Make it look like a match stored before the details were kept.
        $match->participants()->update(['spell_casts' => null, 'pings' => null, 'wards_killed' => null]);
        $match->update(['timeline_fetched_at' => now(), 'timeline_events' => null]);

        Http::fake(function (Request $request) {
            return str_ends_with($request->url(), '/timeline')
                ? Http::response($this->timelineWithEvents())
                : Http::response($this->payload());
        });

        $this->artisan('riot:backfill-details')->expectsOutputToContain('1 match dilengkapi, 0 gagal. Sisa antrean: 0.')->assertSuccessful();

        $match = GameMatch::sole();
        $this->assertNotNull($match->timeline_events);
        $this->assertSame(172, $match->participants()->where('puuid', 'puuid-SG2_1001-0')->sole()->spell_casts['q']);

        $this->artisan('riot:backfill-details')->expectsOutputToContain('Semua match sudah lengkap.')->assertSuccessful();
    }

    public function test_the_panel_shows_laning_wards_casts_and_pings_and_the_timeline_opens_from_a_button(): void
    {
        $match = app(MatchService::class)->store($this->payload());
        app(MatchService::class)->storeTimeline($match, $this->timelineWithEvents());

        // Minute 15 numbers for the two top laners (participants 0 and 5).
        $metrics = fn (int $cs, int $gold, int $xp) => ['gold' => array_fill(0, 16, $gold), 'cs' => array_fill(0, 16, $cs), 'xp' => array_fill(0, 16, $xp), 'level' => array_fill(0, 16, 9), 'damage' => array_fill(0, 16, 0)];
        $match->participants()->where('puuid', 'puuid-SG2_1001-0')->update(['metrics' => $metrics(130, 6000, 5000)]);
        $match->participants()->where('puuid', 'puuid-SG2_1001-5')->update(['metrics' => $metrics(100, 5400, 4700)]);

        $this->get('/matches/SG2_1001')->assertOk()
            ->assertSee('Laning phase')->assertSee('+30', false)->assertSee('+600', false)->assertSee('+300', false)
            ->assertSee('Spell casted')->assertSee('172')
            ->assertSee('Pings')->assertSee('Mundur')->assertSee('Enemy vision')->assertSee('images/pings/caution.png', false)
            ->assertSee('control ward')
            ->assertSee("tab = 'timeline'", false)->assertSee('id="timeline-title"', false)
            ->assertSee('Selisih gold')->assertSee('Infernal Drake')->assertSee('Baron Nashor');
    }

    public function test_without_events_there_is_no_timeline_button_and_the_blocks_say_so(): void
    {
        $match = app(MatchService::class)->store($this->payload());
        $match->participants()->update(['spell_casts' => null, 'pings' => null, 'wards_killed' => null]);

        $this->get('/matches/SG2_1001')->assertOk()
            ->assertDontSee('id="timeline-title"', false)
            ->assertDontSee('Spell casted')
            ->assertSee('Belum tersedia untuk match ini.');
    }

    public function test_the_backfill_is_scheduled_hourly_without_overlapping(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'riot:backfill-details'));

        $this->assertNotNull($event);
        $this->assertSame('25 * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }
}
