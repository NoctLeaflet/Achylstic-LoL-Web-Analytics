<?php

namespace Tests\Feature;

use App\Enums\RankedQueue;
use App\Models\LiveGame;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class HomePageTest extends TestCase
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

    public function test_the_landing_page_introduces_the_app_with_its_logo_and_links(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('images/logo.webp', false)
            ->assertSee('memantau akun League of Legends')
            ->assertSee('href="'.route('leaderboard').'"', false)
            ->assertSee('href="'.route('compare').'"', false)
            ->assertSee('rel="icon"', false);
    }

    public function test_it_shows_how_many_players_and_matches_are_tracked(): void
    {
        $shown = $this->makePlayer('Alpha');
        $this->makePlayer('Beta', ['is_active' => false]);
        $this->addGame($shown);
        $this->addGame($shown);

        $response = $this->get('/')->assertOk();

        $this->assertSame(1, $response->viewData('playerCount'));
        $this->assertSame(2, $response->viewData('matchCount'));
    }

    public function test_the_headline_numbers_include_hours_played_and_total_kills(): void
    {
        $shown = $this->makePlayer('Alpha');
        $hidden = $this->makePlayer('Beta', ['is_active' => false]);
        $this->addGame($shown, ['kills' => 12], 3600);
        $this->addGame($hidden, ['kills' => 50], 3600);
        $this->addGame($shown, ['kills' => 9], 200);   // a remake adds neither hours nor kills

        $response = $this->get('/')->assertOk();

        $this->assertSame(2, $response->viewData('hours'));
        $this->assertSame(12, $response->viewData('kills'));
    }

    public function test_an_empty_group_still_gets_the_menu_but_no_empty_sections(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Jelajahi')
            ->assertSee('href="'.route('builds').'"', false)
            ->assertSee('href="'.route('monthly').'"', false)
            ->assertDontSee('sedang main')
            ->assertDontSee('Sorotan minggu ini')
            ->assertDontSee('Puncak klasemen')
            ->assertDontSee('Baru saja dimainkan');
    }

    public function test_the_live_strip_names_who_is_in_a_game(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $beta = $this->makePlayer('Beta');

        foreach ([$alpha, $beta] as $player) {
            LiveGame::create([
                'player_id' => $player->id, 'game_id' => 77, 'queue_id' => 440, 'champion_id' => 103,
                'participants' => [], 'bans' => [], 'started_at' => now()->subMinutes(14), 'last_seen_at' => now(),
            ]);
        }

        $this->get('/')->assertSee('2 teman sedang main')->assertSee('Flex · sudah 14 menit');

        $this->travel(LiveGame::STALE_AFTER_MINUTES + 1)->minutes();

        $this->get('/')->assertDontSee('sedang main');
    }

    public function test_the_week_shows_the_climber_the_best_game_and_the_best_pair(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $beta = $this->makePlayer('Beta');
        $this->addSnapshot($alpha, RankedQueue::Solo, 'GOLD', 'II', 10, capturedAt: now()->subDays(5));
        $this->addSnapshot($alpha, RankedQueue::Solo, 'GOLD', 'II', 70);

        foreach (range(1, 3) as $i) {
            $this->addTeamGame([$alpha, $beta], [], true, startedAt: now()->subDays($i));
        }
        // Older than a week: counts neither for the pair nor for the best game.
        $this->addTeamGame([$alpha, $beta], [], false, startedAt: now()->subDays(20));

        $response = $this->get('/')->assertOk()->assertSee('Sorotan minggu ini');
        $cards = collect($response->viewData('highlights'))->keyBy('kind');

        $this->assertSame(['climber', 'game', 'duo'], $cards->keys()->all());
        $this->assertSame('+60 LP dalam 7 hari · Solo/Duo', $cards['climber']['detail']);
        $this->assertSame('Alpha & Beta', $cards['duo']['title']);
        $this->assertSame('100% menang dari 3 game', $cards['duo']['detail']);
        $this->assertNotNull($cards['duo']['joke']);

        // The joke stays while the same pair holds the card.
        $again = collect($this->get('/')->viewData('highlights'))->keyBy('kind');
        $this->assertSame($cards['duo']['joke'], $again['duo']['joke']);
    }

    public function test_the_podium_holds_the_top_three_and_falls_back_to_flex(): void
    {
        $players = collect(['Alpha', 'Beta', 'Gamma', 'Delta'])->map(fn (string $name) => $this->makePlayer($name));

        foreach (['SILVER', 'DIAMOND', 'GOLD', 'PLATINUM'] as $i => $tier) {
            $this->addSnapshot($players[$i], RankedQueue::Flex, $tier, 'I', 20);
        }

        $podium = $this->get('/')->assertSee('Puncak klasemen')->viewData('podium');

        $this->assertSame(RankedQueue::Flex, $podium['queue']);
        $this->assertSame(['Beta', 'Delta', 'Gamma'], array_map(fn (array $row) => $row['player']->name, $podium['rows']));

        $this->addSnapshot($players[0], RankedQueue::Solo, 'IRON', 'IV', 0);

        $this->assertSame(RankedQueue::Solo, $this->get('/')->viewData('podium')['queue']);
    }

    public function test_latest_matches_take_one_line_each_even_with_several_friends_in_them(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $beta = $this->makePlayer('Beta');

        foreach (range(1, 4) as $i) {
            $this->addGame($alpha, startedAt: now()->subHours(10 + $i));
        }
        $together = $this->addTeamGame([$alpha, $beta], [], true, startedAt: now()->subHour());
        $this->addGame($beta, [], 200, startedAt: now());   // remake

        $recent = $this->get('/')->assertSee('Baru saja dimainkan')->assertSee('+1 teman')->viewData('recent');

        $this->assertCount(4, $recent);
        $this->assertSame($together->match_id, $recent[0]['game']['match_id']);
        $this->assertSame(1, $recent[0]['others']);
    }

    public function test_the_leaderboard_lives_at_its_own_address(): void
    {
        $this->assertSame('/leaderboard', route('leaderboard', absolute: false));
        $this->get('/leaderboard')->assertOk()->assertSee('Leaderboard');
    }

    public function test_the_brand_in_the_header_links_to_the_landing_page(): void
    {
        $this->get('/leaderboard')->assertSee('href="'.route('home').'"', false);
    }
}
