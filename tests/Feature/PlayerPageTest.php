<?php

namespace Tests\Feature;

use App\Enums\RankedQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class PlayerPageTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Cache::put('ddragon.champions.16.1.1', []);   // champion images by id; empty = fall back to names
        Http::fake();
    }

    public function test_unknown_players_give_a_404(): void
    {
        $this->get('/players/999')->assertNotFound();
    }

    public function test_it_shows_rank_averages_top_champions_and_recent_matches(): void
    {
        $player = $this->makePlayer('Alpha', ['display_name' => 'Ayam', 'summoner_level' => 321]);
        $this->addSnapshot($player, RankedQueue::Solo, 'GOLD', 'II', 54, wins: 12, losses: 8);

        // 2 games on Ahri (1 win), 1 on Zed (loss).
        $this->addGame($player, ['champion_name' => 'Ahri', 'win' => true, 'kills' => 10, 'deaths' => 2, 'assists' => 8], duration: 1800);
        $this->addGame($player, ['champion_name' => 'Ahri', 'win' => false, 'kills' => 2, 'deaths' => 8, 'assists' => 4], duration: 1200);
        $this->addGame($player, ['champion_id' => 238, 'champion_name' => 'Zed', 'win' => false, 'kills' => 3, 'deaths' => 5, 'assists' => 1]);

        $response = $this->get("/players/{$player->id}")->assertOk();

        $response->assertSee('Ayam');
        $response->assertSee('Alpha#SG2');
        $response->assertSee('Level 321');
        $response->assertSee('Gold II');
        $response->assertSee('54 LP');
        $response->assertSee('12W 8L');

        // Averages of the 3 counted games.
        $this->assertSame(3, $response->viewData('stats')['games']);
        $response->assertSee('Statistik rata-rata');
        $response->assertSee('Champion teratas');
        $response->assertSeeInOrder(['Ahri', 'Zed']);
        $response->assertSee('2 game');

        // Recent matches: newest first, with the kills/deaths/assists line.
        $response->assertSee('Match terakhir');
        $this->assertSame(
            [[3, 5, 1], [2, 8, 4], [10, 2, 8]],
            $response->viewData('recentGames')->map(fn (array $g) => [$g['kills'], $g['deaths'], $g['assists']])->all(),
        );
        $response->assertSee('https://ddragon.leagueoflegends.com/cdn/16.1.1/img/champion/Ahri.png', false);
    }

    public function test_the_lp_chart_data_is_handed_to_chartjs_as_json(): void
    {
        $player = $this->makePlayer('Alpha');
        $this->addSnapshot($player, RankedQueue::Solo, 'GOLD', 'II', 54, capturedAt: now()->subDay());
        $this->addSnapshot($player, RankedQueue::Solo, 'GOLD', 'I', 10);

        $response = $this->get("/players/{$player->id}?queue=solo")->assertOk();

        $response->assertSee('x-data="lpChart(', false);
        $chart = $response->viewData('lpChart');
        $this->assertCount(1, $chart['datasets']);
        $this->assertSame([1454, 1510], array_column($chart['datasets'][0]['points'], 'y'));
        $this->assertNotEmpty($chart['ticks']);
        $response->assertSee('Gold II · 54 LP', false);
    }

    public function test_the_latest_results_leave_out_remakes_and_show_the_running_streak(): void
    {
        $player = $this->makePlayer('Alpha');
        $this->addGame($player, ['win' => false]);
        foreach (range(1, 11) as $i) {
            $this->addGame($player, ['win' => true]);
        }
        $this->addGame($player, ['win' => false], duration: 200);   // the newest one, but a remake

        $response = $this->get("/players/{$player->id}")->assertOk();

        $this->assertCount(10, $response->viewData('form'));
        $this->assertSame(['win' => true, 'length' => 10], $response->viewData('streak'));
        $response->assertSee('10 game terakhir')->assertSee('10 menang beruntun')->assertSee('Main Mid');
    }

    public function test_averages_are_compared_with_the_rest_of_the_group(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $beta = $this->makePlayer('Beta');
        $hidden = $this->makePlayer('Gamma', ['is_active' => false]);
        $this->addGame($alpha, ['kills' => 8, 'deaths' => 2, 'assists' => 4]);    // KDA 6
        $this->addGame($beta, ['kills' => 2, 'deaths' => 4, 'assists' => 6]);     // KDA 2
        $this->addGame($hidden, ['kills' => 40, 'deaths' => 1, 'assists' => 0]);

        $response = $this->get("/players/{$alpha->id}")->assertOk();

        $this->assertSame(4.0, $response->viewData('groupAverage')['kda']);
        $response->assertSee('garis putih = rata-rata grup')->assertSee('di atas grup (4')->assertSee('setara grup');
    }

    public function test_a_player_alone_with_games_has_nothing_to_be_compared_with(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $this->addGame($alpha);

        $response = $this->get("/players/{$alpha->id}")->assertOk();

        $this->assertNull($response->viewData('groupAverage'));
        $response->assertDontSee('rata-rata grup');
    }

    public function test_only_the_top_three_champions_get_a_picture_and_the_rest_are_listed(): void
    {
        $player = $this->makePlayer('Alpha');
        foreach ([103 => 'Ahri', 222 => 'Jinx', 238 => 'Zed', 99 => 'Lux'] as $id => $name) {
            $this->addGame($player, ['champion_id' => $id, 'champion_name' => $name]);
        }

        $this->get("/players/{$player->id}")
            ->assertOk()
            ->assertSee('img/champion/splash/Ahri_0.jpg', false)
            ->assertSeeInOrder(['Champion teratas', 'Champion lainnya', 'Zed']);
    }

    public function test_it_explains_what_to_do_when_there_is_no_data_yet(): void
    {
        $player = $this->makePlayer('Alpha');

        $this->get("/players/{$player->id}?queue=solo")
            ->assertOk()
            ->assertSee('Unranked di Solo/Duo')
            ->assertSee('riot:sync-ranks')
            ->assertSee('riot:sync-matches')
            ->assertDontSee('x-data="lpChart(', false);
    }

    public function test_remakes_are_listed_but_not_counted(): void
    {
        $player = $this->makePlayer('Alpha');
        $this->addGame($player, ['kills' => 4, 'deaths' => 2, 'assists' => 4], duration: 1800);
        $this->addGame($player, ['kills' => 0, 'deaths' => 0, 'assists' => 0], duration: 200);

        $response = $this->get("/players/{$player->id}")->assertOk();

        $this->assertSame(1, $response->viewData('stats')['games']);
        $this->assertCount(2, $response->viewData('recentMatches'));
        $response->assertSee('Remake');
        $response->assertSee('Match remake (di bawah 5 menit) tidak dihitung');
    }

    public function test_the_queue_parameter_filters_everything_on_the_page(): void
    {
        $player = $this->makePlayer('Alpha');
        $this->addSnapshot($player, RankedQueue::Solo, 'GOLD', 'IV', 10);
        $this->addSnapshot($player, RankedQueue::Flex, 'PLATINUM', 'I', 99);
        $this->addGame($player, ['champion_name' => 'Ahri'], queueId: 420);
        $this->addGame($player, ['champion_name' => 'Zed', 'champion_id' => 238], queueId: 440);

        $solo = $this->get("/players/{$player->id}?queue=solo")->assertOk();
        $solo->assertSee('Gold IV');
        $solo->assertDontSee('Platinum I');
        $this->assertSame(1, $solo->viewData('stats')['games']);
        $this->assertSame(['Ahri'], array_column($solo->viewData('topChampions'), 'champion_name'));

        $flex = $this->get("/players/{$player->id}?queue=flex")->assertOk();
        $flex->assertSee('Platinum I');
        $flex->assertDontSee('Gold IV');
        $this->assertSame(['Zed'], array_column($flex->viewData('topChampions'), 'champion_name'));
        $this->assertCount(1, $flex->viewData('recentMatches'));
    }

    public function test_it_links_back_and_to_the_compare_page(): void
    {
        $player = $this->makePlayer('Alpha');

        $this->get("/players/{$player->id}?queue=flex")
            ->assertOk()
            ->assertSee('?queue=flex', false)
            ->assertSee("/compare?players={$player->id}&amp;queue=flex", false);
    }

    public function test_the_page_only_reads_the_database(): void
    {
        $player = $this->makePlayer('Alpha');
        $this->addGame($player);

        $this->get("/players/{$player->id}")->assertOk();

        // Spell and rune icons may ask Data Dragon for its static files, but the Riot API is never called.
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.riotgames.com'));
    }
}
