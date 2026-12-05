<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class DuoPageTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake();
    }

    public function test_pairs_are_ranked_by_winrate_together_and_need_enough_games(): void
    {
        $a = $this->makePlayer('Alpha');
        $b = $this->makePlayer('Beta');
        $c = $this->makePlayer('Gamma');

        foreach ([true, true, true, false] as $win) {
            $this->addTeamGame([$a, $b], [], $win);      // Alpha & Beta: 3 of 4
        }
        foreach ([true, true, true] as $win) {
            $this->addTeamGame([$a, $c], [], $win);      // Alpha & Gamma: 3 of 3
        }
        $this->addTeamGame([$b, $c], [], true);          // Beta & Gamma: only one game

        $response = $this->get('/duos')->assertOk();
        $ranked = $response->viewData('ranked');

        $this->assertSame(['Alpha', 'Gamma'], [$ranked[0]['first']->name, $ranked[0]['second']->name]);
        $this->assertSame(['Alpha', 'Beta'], [$ranked[1]['first']->name, $ranked[1]['second']->name]);
        $this->assertCount(2, $ranked);
        $this->assertSame(1, $response->viewData('unranked'));
        $response->assertSee('1 duo lain belum punya 3 game bersama');
    }

    public function test_it_points_out_the_most_played_the_hot_and_the_troubled_duo(): void
    {
        [$a, $b, $c, $d] = array_map(fn (string $name) => $this->makePlayer($name), ['Alpha', 'Beta', 'Gamma', 'Delta']);

        // Alpha & Beta: one old loss, then four wins in a row.
        foreach ([false, true, true, true, true] as $day => $win) {
            $this->addTeamGame([$a, $b], [], $win, startedAt: now()->subDays(10 - $day), stats: ['team_position' => 'MIDDLE']);
        }
        foreach (range(1, 3) as $i) {
            $this->addTeamGame([$c, $d], [], false);
        }

        $response = $this->get('/duos')->assertOk();

        $this->assertSame('Beta', $response->viewData('mostPlayed')['second']->name);
        $this->assertSame(4, $response->viewData('hot')['streak']);
        $this->assertSame('Gamma', $response->viewData('therapy')['first']->name);
        $this->assertSame(['Sehati', 'Mid + Mid'], [$response->viewData('ranked')[0]['label'], $response->viewData('ranked')[0]['lanes']]);
        $this->assertNotNull($response->viewData('ranked')[0]['joke']);
        $response->assertSee('Paling sering bareng')->assertSee('Lagi panas')->assertSee('Perlu terapi')->assertSee('Peta kecocokan')
            ->assertSee('Alpha &amp; Beta: 4 menang 1 kalah', false);
    }

    public function test_the_list_below_the_podium_can_be_sorted(): void
    {
        $players = array_map(fn (string $name) => $this->makePlayer($name), ['A', 'B', 'C', 'D', 'E']);

        // Four pairs, A with each of the others: A & E play the most and win the least.
        foreach ([1 => [3, 3], 2 => [3, 2], 3 => [4, 2], 4 => [8, 1]] as $partner => [$games, $wins]) {
            foreach (range(1, $games) as $i) {
                $this->addTeamGame([$players[0], $players[$partner]], [], $i <= $wins);
            }
        }

        $names = fn (string $url) => array_map(fn (array $pair) => $pair['second']->name, $this->get($url)->viewData('list'));

        $this->assertSame(['E'], $names('/duos'));
        $this->assertSame(['E', 'D', 'B', 'C'], $names('/duos?sort=games'));
        $this->assertSame(['E', 'D', 'C', 'B'], $names('/duos?sort=worst'));
        $this->assertSame(['E'], $names('/duos?sort=nonsense'));
    }

    public function test_every_shipped_synergy_joke_needs_no_names(): void
    {
        foreach (['great', 'good', 'ok', 'weak', 'bad'] as $level) {
            $this->assertNotEmpty(config("quips.synergy_{$level}"));

            foreach (config("quips.synergy_{$level}") as $line) {
                $this->assertStringNotContainsString('{', $line);
            }
        }
    }

    public function test_the_mode_filter_limits_the_games(): void
    {
        $a = $this->makePlayer('Alpha');
        $b = $this->makePlayer('Beta');

        foreach (range(1, 3) as $i) {
            $this->addTeamGame([$a, $b], [], true, queueId: 400);
        }

        $this->assertCount(1, $this->get('/duos?mode=normal')->viewData('ranked'));
        $this->assertCount(0, $this->get('/duos?mode=solo')->viewData('ranked'));
        $this->assertCount(1, $this->get('/duos?mode=nonsense')->viewData('ranked'));   // unknown = all modes
    }

    public function test_an_empty_page_renders_and_hidden_players_are_left_out(): void
    {
        $this->get('/duos')->assertOk()->assertSee('Belum ada duo');

        $a = $this->makePlayer('Alpha');
        $ghost = $this->makePlayer('Ghost', ['is_active' => false]);
        foreach (range(1, 3) as $i) {
            $this->addTeamGame([$a, $ghost], [], true);
        }

        $this->get('/duos')->assertOk()->assertDontSee('Ghost')->assertSee('Belum ada duo');
    }

    public function test_the_nav_links_to_the_page(): void
    {
        $this->get('/duos')->assertSee('href="'.route('duos').'"', false);
    }
}
