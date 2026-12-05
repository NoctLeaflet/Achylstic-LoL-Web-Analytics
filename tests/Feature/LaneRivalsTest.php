<?php

namespace Tests\Feature;

use App\Enums\MatchQueue;
use App\Models\Player;
use App\Services\Stats\LaneRivals;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class LaneRivalsTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Cache::put('ddragon.champion-names.16.1.1', [62 => 'Wukong']);
        Http::fake();
    }

    /** One game of $player in a lane against a stranger on the given champion. */
    private function meet(Player $player, int $championId, string $champion, bool $win, string $lane = 'TOP', string $theirLane = 'TOP', int $queueId = 420, int $duration = 1800, int $theirTeam = 200): void
    {
        $match = $this->addGame($player, ['team_position' => $lane, 'win' => $win, 'kills' => 4, 'deaths' => 2, 'assists' => 2], duration: $duration, queueId: $queueId);
        $match->participants()->create([
            'player_id' => null, 'puuid' => 'foe-'.$match->id, 'riot_id_name' => 'Foe', 'champion_id' => $championId, 'champion_name' => $champion,
            'team_id' => $theirTeam, 'team_position' => $theirLane, 'win' => ! $win, 'kills' => 1, 'deaths' => 1, 'assists' => 1,
            'total_minions_killed' => 1, 'neutral_minions_killed' => 0, 'gold_earned' => 1, 'total_damage_dealt_to_champions' => 1,
            'damage_taken' => 1, 'vision_score' => 1, 'wards_placed' => 1,
        ]);
    }

    public function test_it_splits_lane_opponents_into_nemesis_and_prey(): void
    {
        $player = $this->makePlayer('Alpha');
        foreach ([false, false, false, true] as $win) {
            $this->meet($player, 122, 'Darius', $win);
        }
        foreach ([true, true, true] as $win) {
            $this->meet($player, 17, 'Teemo', $win);
        }
        foreach ([true, false, true, false] as $win) {
            $this->meet($player, 86, 'Garen', $win);       // even: neither
        }
        foreach ([false, false] as $win) {
            $this->meet($player, 114, 'Fiora', $win);      // met only twice
        }

        $rivals = app(LaneRivals::class)->of($player);

        $this->assertSame(['Darius'], array_column($rivals['nemesis'], 'champion_name'));
        $this->assertSame([4, 1, 3, 25], [$rivals['nemesis'][0]['games'], $rivals['nemesis'][0]['wins'], $rivals['nemesis'][0]['losses'], $rivals['nemesis'][0]['winrate']]);
        $this->assertSame(3.0, $rivals['nemesis'][0]['kda']);
        $this->assertSame(['Teemo'], array_column($rivals['prey'], 'champion_name'));
    }

    public function test_only_the_same_lane_on_the_other_team_counts_and_never_remakes(): void
    {
        $player = $this->makePlayer('Alpha');
        foreach (range(1, 3) as $i) {
            $this->meet($player, 1, 'Annie', false, theirLane: 'MIDDLE');        // another lane
            $this->meet($player, 2, 'Olaf', false, theirTeam: 100);              // a team mate
            $this->meet($player, 3, 'Galio', false, duration: 200);              // remake
            $this->meet($player, 4, 'Zed', false, queueId: 440);                 // flex only
        }

        $this->assertSame(['Zed'], array_column(app(LaneRivals::class)->of($player)['nemesis'], 'champion_name'));
        $this->assertSame([], app(LaneRivals::class)->of($player, MatchQueue::Solo)['nemesis']);
    }

    public function test_the_page_shows_the_lists_with_a_joke_that_stays(): void
    {
        config(['quips.rival_nemesis' => ['{name} takut {enemy} {losses}/{games}', 'lagi {enemy}'], 'quips.rival_prey' => ['mangsa {enemy}']]);
        $player = $this->makePlayer('Alpha');
        foreach (range(1, 3) as $i) {
            $this->meet($player, 62, 'MonkeyKing', false);
        }

        $first = app(LaneRivals::class)->of($player)['jokes']['nemesis'];
        $this->assertContains($first, ['Alpha takut Wukong 3/3', 'lagi Wukong']);   // the shown name of the champion
        $this->assertSame($first, app(LaneRivals::class)->of($player)['jokes']['nemesis']);

        $this->get("/players/{$player->id}")->assertOk()->assertSee('Nemesis dan mangsa')->assertSee($first)->assertDontSee('Belum ada lawan yang cukup sering');

        // A new meeting changes the record, so the joke is written again.
        $this->meet($player, 62, 'MonkeyKing', false);
        $this->assertNotSame($first, app(LaneRivals::class)->of($player)['jokes']['nemesis']);
    }

    public function test_an_empty_record_is_explained_and_aram_has_no_section(): void
    {
        $player = $this->makePlayer('Alpha');
        $this->meet($player, 122, 'Darius', false);

        $this->get("/players/{$player->id}")->assertOk()->assertSee('Belum ada lawan yang cukup sering');
        $this->get("/players/{$player->id}?queue=aram")->assertOk()->assertDontSee('Nemesis dan mangsa');
    }

    public function test_every_shipped_rival_joke_only_uses_values_that_are_given(): void
    {
        foreach (['rival_nemesis', 'rival_prey'] as $category) {
            $this->assertNotEmpty(config("quips.{$category}"));

            foreach (config("quips.{$category}") as $line) {
                preg_match_all('/\{(\w+)\}/', $line, $matches);
                $this->assertSame([], array_diff($matches[1], ['name', 'enemy', 'games', 'wins', 'losses']), $line);
            }
        }
    }
}
