<?php

namespace Tests\Feature;

use App\Models\GameMatch;
use App\Models\Player;
use App\Services\Riot\MatchService;
use App\Services\Stats\MapZones;
use App\Services\Stats\PlayerHeatmap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Support\RiotFixtures;
use Tests\TestCase;

class HeatmapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
    }

    private function player(): Player
    {
        return Player::create(['game_name' => 'Budi', 'tag_line' => 'SG2', 'puuid' => 'puuid-SG2_1001-0', 'display_name' => 'Budi', 'platform' => 'sg2', 'is_active' => true]);
    }

    /** A Summoner's Rift game of Budi (participant 1) with a timeline made by hand. */
    private function game(string $id, array $events, string $mode = 'CLASSIC'): GameMatch
    {
        $payload = RiotFixtures::match($id);
        // Budi is the first participant of every fixture match.
        $payload['info']['participants'][0]['puuid'] = 'puuid-SG2_1001-0';
        $match = app(MatchService::class)->store($payload);
        // Linking participants to tracked players is done by the sync, so it is done here by hand.
        $match->participants()->where('puuid', 'puuid-SG2_1001-0')->update(['player_id' => Player::where('puuid', 'puuid-SG2_1001-0')->value('id')]);
        $match->update(['game_mode' => $mode, 'game_duration' => 1800, 'timeline_fetched_at' => now(), 'timeline_events' => $events]);

        return $match;
    }

    private function events(array $kills = [], array $positions = []): array
    {
        return [
            'players' => ['puuid-SG2_1001-0', ...array_map(fn (int $i) => "other-{$i}", range(1, 9))],
            'kills' => $kills,
            'objectives' => [],
            'positions' => $positions,
        ];
    }

    /** Frames 0 to 6 where participant 1 walks along a line and the others are not stored. */
    private function walk(): array
    {
        return array_map(fn (int $minute) => [[$minute * 1000, 2000], ...array_fill(0, 9, null)], range(0, 6));
    }

    public function test_early_points_are_the_positions_of_minutes_one_to_five(): void
    {
        $player = $this->player();
        $this->game('SG2_1001', $this->events(positions: $this->walk()));

        $result = app(PlayerHeatmap::class)->for($player, 'early');

        $this->assertSame(1, $result['games']);
        // Five points: minute 0 (the fountain) and minute 6 are left out.
        $this->assertCount(5, $result['points']);
        $this->assertSame([round(1000 / 14870 * 100, 1), round((1 - 2000 / 14870) * 100, 1)], $result['points'][0]);
        $this->assertSame(round(5000 / 14870 * 100, 1), $result['points'][4][0]);
    }

    public function test_kills_and_deaths_are_split_by_who_made_them(): void
    {
        $player = $this->player();
        $this->game('SG2_1001', $this->events(kills: [
            [300, 1, 6, [], 7000, 7000],   // Budi kills
            [400, 6, 1, [], 3000, 4000],   // Budi dies
            [500, 2, 7, [], 5000, 5000],   // someone else
            [600, 0, 1, [], 0, 0],         // an execution without a place
        ]));

        $kills = app(PlayerHeatmap::class)->for($player, 'kills');
        $deaths = app(PlayerHeatmap::class)->for($player, 'deaths');

        $this->assertCount(1, $kills['points']);
        $this->assertCount(1, $deaths['points']);
        $this->assertSame(round(3000 / 14870 * 100, 1), $deaths['points'][0][0]);
    }

    public function test_games_without_a_timeline_or_outside_the_rift_are_skipped(): void
    {
        $player = $this->player();
        $this->game('SG2_1001', $this->events(positions: $this->walk()), mode: 'ARAM');
        $other = $this->game('SG2_1002', $this->events(positions: $this->walk()));
        $other->update(['timeline_events' => null]);

        $result = app(PlayerHeatmap::class)->for($player, 'early');

        $this->assertSame(0, $result['games']);
        $this->assertSame([], $result['points']);
    }

    public function test_the_role_and_champion_choices_are_listed_and_applied(): void
    {
        $player = $this->player();
        $match = $this->game('SG2_1001', $this->events(positions: $this->walk()));
        $mine = $match->participants()->where('puuid', 'puuid-SG2_1001-0')->sole();
        $mine->update(['team_position' => 'JUNGLE']);

        $all = app(PlayerHeatmap::class)->for($player, 'early');
        $this->assertSame(['JUNGLE' => 1], $all['roles']);
        $this->assertSame($mine->champion_name, $all['champions'][$mine->champion_id]['name']);

        $this->assertSame(1, app(PlayerHeatmap::class)->for($player, 'early', role: 'JUNGLE')['games']);
        $this->assertSame(0, app(PlayerHeatmap::class)->for($player, 'early', role: 'TOP')['games']);
        $this->assertSame(0, app(PlayerHeatmap::class)->for($player, 'early', championId: 99999)['games']);
        // The choices stay even when the filter finds nothing.
        $this->assertSame(['JUNGLE' => 1], app(PlayerHeatmap::class)->for($player, 'early', role: 'TOP')['roles']);
    }

    public function test_zones_are_named_from_the_side_of_the_team(): void
    {
        // Points are percentages of the map picture: x from the left, y from the top (blue base bottom left).
        $this->assertSame('base_own', MapZones::of(5, 95, 100));
        $this->assertSame('base_enemy', MapZones::of(5, 95, 200));
        $this->assertSame('base_enemy', MapZones::of(95, 5, 100));
        $this->assertSame('top', MapZones::of(10, 40, 100));
        $this->assertSame('bot', MapZones::of(60, 95, 100));
        $this->assertSame('mid', MapZones::of(50, 50, 100));
        $this->assertSame('river', MapZones::of(30, 30, 100));
        // The same spot is the own jungle for one team and the enemy's for the other.
        $this->assertSame('jungle_own', MapZones::of(30, 55, 100));
        $this->assertSame('jungle_enemy', MapZones::of(30, 55, 200));
        $this->assertSame('jungle_enemy', MapZones::of(62, 28, 100));
        $this->assertSame('jungle_own', MapZones::of(62, 28, 200));
    }

    public function test_the_deaths_map_says_where_the_player_dies_and_gives_a_hint(): void
    {
        $player = $this->player();
        // Four deaths per game deep in the enemy jungle (blue side: x 9219, y 10706).
        $deaths = array_map(fn (int $i) => [300 + $i * 60, 6, 1, [], 9219, 10706], range(0, 3));
        $this->game('SG2_1001', $this->events(kills: $deaths));
        $this->game('SG2_1002', $this->events(kills: $deaths));

        $result = app(PlayerHeatmap::class)->for($player, 'deaths');

        $this->assertSame([['zone' => 'jungle_enemy', 'label' => 'Jungle lawan', 'percent' => 100]], $result['zones']);
        $this->assertSame('100% kematianmu terjadi di jungle lawan.', $result['insights'][0]);
        $this->assertStringContainsString('jungle lawan', $result['insights'][1]);
    }

    public function test_the_early_map_names_the_busiest_zone(): void
    {
        $player = $this->player();
        // Every minute at the bottom lane (blue side): x 11000, y 3000.
        $frames = array_map(fn () => [[11000, 3000], ...array_fill(0, 9, null)], range(0, 6));
        $this->game('SG2_1001', $this->events(positions: $frames));
        $this->game('SG2_1002', $this->events(positions: $frames));

        $result = app(PlayerHeatmap::class)->for($player, 'early');

        $this->assertSame('Di menit 1-5 kamu paling sering ada di Bot lane (100%).', $result['insights'][0]);
    }

    public function test_too_few_points_give_no_insight(): void
    {
        $player = $this->player();
        $this->game('SG2_1001', $this->events(positions: $this->walk()));

        $result = app(PlayerHeatmap::class)->for($player, 'early');

        $this->assertCount(5, $result['points']);
        $this->assertSame([], $result['insights']);
        $this->assertNotSame([], $result['zones']);
    }

    public function test_an_unknown_mode_falls_back_to_early(): void
    {
        $this->assertSame('early', app(PlayerHeatmap::class)->for($this->player(), 'ngawur')['mode']);
    }

    public function test_the_endpoint_answers_with_json_and_ignores_bad_filters(): void
    {
        $player = $this->player();
        $this->game('SG2_1001', $this->events(positions: $this->walk()));

        $this->getJson("/players/{$player->id}/heatmap?mode=early&role=NGAWUR&champion=abc")
            ->assertOk()
            ->assertJsonPath('games', 1)
            ->assertJsonCount(5, 'points');

        $this->getJson("/players/{$player->id}/heatmap?mode=deaths")->assertOk()->assertJsonPath('points', []);
        $this->getJson('/players/999999/heatmap')->assertNotFound();
    }

    public function test_the_player_page_has_the_section_except_for_aram(): void
    {
        $player = $this->player();

        $this->get("/players/{$player->id}")->assertOk()->assertSee('Peta panas')->assertSee('playerHeatmap(', false);
        $this->get("/players/{$player->id}?queue=aram")->assertOk()->assertDontSee('Peta panas');
    }

    public function test_the_compare_page_has_one_map_per_player_except_for_aram(): void
    {
        $budi = $this->player();
        $sari = Player::create(['game_name' => 'Sari', 'tag_line' => 'SG2', 'puuid' => 'puuid-sari', 'display_name' => 'Sari', 'platform' => 'sg2', 'is_active' => true]);

        $response = $this->get("/compare?players={$budi->id},{$sari->id}")->assertOk()
            ->assertSee('Peta panas')
            ->assertSee('compareHeatmap(', false)
            ->assertSee('x-ref="map0"', false)
            ->assertSee('x-ref="map1"', false);
        // The players are passed to the page as escaped JSON, so look at it without the backslashes.
        $html = str_replace('\\', '', $response->getContent());
        $this->assertStringContainsString("/players/{$budi->id}/heatmap", $html);
        $this->assertStringContainsString("/players/{$sari->id}/heatmap", $html);
        $this->get("/compare?players={$budi->id},{$sari->id}&queue=aram")->assertOk()->assertDontSee('Peta panas');
    }

    public function test_the_match_timeline_draws_the_route_of_the_chosen_player(): void
    {
        $match = $this->game('SG2_1001', $this->events(positions: $this->walk()));
        $match->update(['game_mode' => 'CLASSIC']);

        $this->get('/matches/SG2_1001')->assertOk()->assertSee('routeLine()', false);
    }
}
