<?php

namespace Tests\Feature;

use App\Models\ChampionMastery;
use App\Services\Stats\ChampionFinder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class ChampionFinderTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Cache::put('ddragon.champion-names.16.1.1', [103 => 'Ahri', 99 => 'Lux', 238 => 'Zed', 222 => 'Jinx', 86 => 'Garen']);
        Cache::put('ddragon.champion-traits.16.1.1', [
            103 => ['file' => 'Ahri', 'name' => 'Ahri', 'tags' => ['Mage', 'Assassin'], 'attack' => 3, 'magic' => 8, 'range' => 550],
            99 => ['file' => 'Lux', 'name' => 'Lux', 'tags' => ['Mage', 'Support'], 'attack' => 2, 'magic' => 9, 'range' => 550],
            238 => ['file' => 'Zed', 'name' => 'Zed', 'tags' => ['Assassin'], 'attack' => 9, 'magic' => 1, 'range' => 125],
            222 => ['file' => 'Jinx', 'name' => 'Jinx', 'tags' => ['Marksman'], 'attack' => 9, 'magic' => 2, 'range' => 525],
            86 => ['file' => 'Garen', 'name' => 'Garen', 'tags' => ['Fighter', 'Tank'], 'attack' => 7, 'magic' => 1, 'range' => 175],
        ]);
        Http::fake();
    }

    private function playMid($player, int $games): void
    {
        for ($i = 0; $i < $games; $i++) {
            $this->addGame($player, ['champion_id' => 103, 'champion_name' => 'Ahri', 'team_position' => 'MIDDLE']);
        }
    }

    public function test_it_needs_a_few_games_before_it_recommends(): void
    {
        $player = $this->makePlayer('Alpha');
        $this->playMid($player, 2);

        $result = app(ChampionFinder::class)->for($player, null, collect());

        $this->assertFalse($result['ready']);
        $this->assertStringContainsString('minimal', (string) $result['message']);

        $this->get(route('players.show', $player))->assertOk()->assertSee('Cari Champion')->assertSee('Butuh minimal');
    }

    public function test_it_recommends_champions_for_the_main_lane_and_skips_known_ones(): void
    {
        $player = $this->makePlayer('Alpha');
        $this->playMid($player, 9);

        $result = app(ChampionFinder::class)->for($player, null, collect());

        $this->assertTrue($result['ready']);
        $this->assertSame('Mid', $result['main']['label']);

        $main = collect($result['sections'][0]['cards'])->pluck('name')->all();
        $this->assertContains('Lux', $main);
        $this->assertContains('Zed', $main);
        // Nine games on Ahri: she is known, so she is not offered again. A Marksman does not fit Mid.
        $this->assertNotContains('Ahri', $main);
        $this->assertNotContains('Jinx', $main);

        // The main lane comes first, then one list per other lane.
        $this->assertTrue($result['sections'][0]['is_main']);
        $this->assertSame('MIDDLE', $result['sections'][0]['position']);
        $this->assertCount(5, $result['sections']);
    }

    public function test_other_lanes_show_champions_that_fit_elsewhere(): void
    {
        $player = $this->makePlayer('Alpha');
        $this->playMid($player, 9);

        $result = app(ChampionFinder::class)->for($player, null, collect());

        $lanes = collect($result['sections'])->keyBy('position');
        $this->assertTrue(collect($lanes['TOP']['cards'])->contains('name', 'Garen'));
        $this->assertTrue(collect($lanes['BOTTOM']['cards'])->contains('name', 'Jinx'));
        $this->assertTrue(collect($lanes['UTILITY']['cards'])->contains('name', 'Lux'));
    }

    public function test_the_panel_shows_cards_with_lane_tags_and_mastery_but_no_rates(): void
    {
        $player = $this->makePlayer('Alpha');
        $this->playMid($player, 9);
        ChampionMastery::create(['player_id' => $player->id, 'champion_id' => 238, 'level' => 6, 'points' => 30_000]);

        $this->get(route('players.show', $player))
            ->assertOk()
            ->assertSee('Cari Champion')
            ->assertSee('lane utama')
            ->assertSee('Pilih lane')
            ->assertDontSee('Mirip ')
            ->assertSee('Top pick #1')
            ->assertSee(route('learn.champion', 238), false)
            ->assertSee('Assassin')
            ->assertSee('Burst Assassin');

        // The labels are written by hand per champion.
        $top = collect(app(ChampionFinder::class)->for($player, null, collect())['sections'])->firstWhere('position', 'TOP');
        $card = collect($top['cards'])->firstWhere('name', 'Garen');
        $this->assertContains('Mudah Dimainkan', collect($card['chips'])->pluck('text')->all());
        $this->assertArrayNotHasKey('mastery_level', $card);

        // A melee champion is labelled Melee and a ranged one is not (the range comes from Data Dragon).
        $labels = fn (string $position, string $name) => collect(collect(app(ChampionFinder::class)->for($player, null, collect())['sections'])->firstWhere('position', $position)['cards'])->firstWhere('name', $name)['chips'];
        $this->assertNotContains('Melee', collect($labels('BOTTOM', 'Jinx'))->pluck('text')->all());

        // The rates of other players are not available here, so the cards never mention them.
        $html = view('partials.champion-finder', ['finder' => app(ChampionFinder::class)->for($player, null, collect())])->render();
        $this->assertStringNotContainsStringIgnoringCase('pick rate', $html);
        $this->assertStringNotContainsStringIgnoringCase('ban rate', $html);
        $this->assertStringNotContainsStringIgnoringCase('win rate', $html);
    }

    public function test_the_challenge_button_is_gone_from_the_profile(): void
    {
        $player = $this->makePlayer('Alpha');

        $this->get(route('players.show', $player))->assertOk()->assertDontSee(route('duel', ['a' => $player->id]), false);
    }
}
