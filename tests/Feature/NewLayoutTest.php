<?php

namespace Tests\Feature;

use App\Enums\RankedQueue;
use App\Services\Stats\GroupRecords;
use App\Services\Stats\PlayerQuips;
use App\Services\Stats\WeeklySummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class NewLayoutTest extends TestCase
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

    public function test_a_players_joke_stays_until_there_is_new_data(): void
    {
        config(['quips.cek_new' => ['satu', 'dua', 'tiga', 'empat', 'lima', 'enam']]);
        $player = $this->makePlayer('Alpha');
        $this->addGame($player, startedAt: now()->subHours(3));
        $first = app(PlayerQuips::class)->for($player);

        foreach (range(1, 5) as $i) {
            $this->assertSame($first, app(PlayerQuips::class)->for($player));   // reloading changes nothing
        }

        // A new match is news: the jokes are written again (the deck never repeats a line right away).
        $this->addGame($player, startedAt: now()->subHour());
        $second = app(PlayerQuips::class)->for($player);
        $this->assertNotSame($first[0]['text'], $second[0]['text']);

        // So is a new rank snapshot.
        $this->addSnapshot($player, RankedQueue::Solo, 'GOLD', 'IV', 10);
        $this->assertNotSame($second[0]['text'], app(PlayerQuips::class)->for($player)[0]['text']);
    }

    public function test_the_joke_follows_the_tone_and_shows_on_both_pages(): void
    {
        config(['quips.cek_lp_down' => ['minus {lp} buat {name}']]);
        $player = $this->makePlayer('Alpha');
        $this->addSnapshot($player, RankedQueue::Solo, 'GOLD', 'II', 80, capturedAt: now()->subDays(9));
        $this->addSnapshot($player, RankedQueue::Solo, 'GOLD', 'II', 30);

        $this->assertSame([['tone' => 'bad', 'text' => 'minus 50 buat Alpha']], app(PlayerQuips::class)->for($player));
        $this->get('/leaderboard')->assertOk()->assertSee('minus 50 buat Alpha');
        $this->get("/players/{$player->id}")->assertOk()->assertSee('minus 50 buat Alpha');
    }

    public function test_the_player_page_lists_matches_like_the_history_without_the_avatar(): void
    {
        [$a, $b] = [$this->makePlayer('Alpha', ['profile_icon_id' => 111]), $this->makePlayer('Beta', ['profile_icon_id' => 222])];
        $this->addTeamGame([$a, $b], [], blueWins: true, startedAt: now()->subHours(2));

        $response = $this->get("/players/{$a->id}")->assertOk()->assertSee('aria-label="Line-up"', false);
        $game = $response->viewData('recentGames')[0];

        $this->assertCount(7, $game['items']);
        $this->assertSame(['Alpha', 'Beta'], array_column($game['allies'], 'name'));
        $html = $response->getContent();
        $matches = substr($html, strpos($html, 'id="matches-heading"'));
        $this->assertStringNotContainsString('/profileicon/111.png', $matches);
        // The match history keeps the avatar.
        $this->get('/matches')->assertSee('/profileicon/111.png', false);
    }

    public function test_player_page_rows_name_the_lane_instead_of_the_player(): void
    {
        $player = $this->makePlayer('Alpha');
        $this->addGame($player, ['team_position' => 'BOTTOM'], startedAt: now()->subHours(2));
        $this->addGame($player, ['team_position' => 'UTILITY'], startedAt: now()->subHours(3));
        $this->addGame($player, ['team_position' => null], queueId: 450, startedAt: now()->subHours(4));

        $html = $this->get("/players/{$player->id}")->assertOk()->getContent();
        preg_match_all('/data-role>([^<]*)</', $html, $roles);

        $this->assertSame(['ADC', 'Support'], $roles[1]);   // ARAM has no lane, so nothing there
        // The match history still shows the name with the lane beside the mode.
        $this->get('/matches')->assertSee('Solo/Duo · Bot')->assertDontSee('data-role', false);
    }

    public function test_the_season_recap_shows_the_players_joke(): void
    {
        config(['quips.cek_new' => ['masih baru, {name}']]);
        $player = $this->makePlayer('Alpha');
        $this->addGame($player, startedAt: now()->subDay());

        $this->get("/players/{$player->id}/recap?period=30d")->assertOk()->assertSee('masih baru, Alpha');
    }

    public function test_the_group_records_name_who_did_the_most(): void
    {
        [$a, $b] = [$this->makePlayer('Alpha'), $this->makePlayer('Beta')];
        $this->addGame($a, ['kills' => 25, 'assists' => 3, 'deaths' => 1, 'win' => true], startedAt: now()->subHours(5));
        $this->addGame($a, ['kills' => 2, 'win' => true], startedAt: now()->subHours(4));
        $this->addGame($a, ['kills' => 2, 'win' => true], startedAt: now()->subHours(3));
        $this->addGame($b, ['kills' => 1, 'assists' => 30, 'deaths' => 17, 'win' => false], startedAt: now()->subHours(2));
        $this->addGame($b, ['kills' => 99], duration: 200);   // remake

        $records = collect(app(GroupRecords::class)->build())->keyBy('key');

        $this->assertSame(['25 kill', 'Alpha'], [$records['kills']['value'], $records['kills']['player']->name]);
        $this->assertSame(['30 assist', 'Beta'], [$records['assists']['value'], $records['assists']['player']->name]);
        $this->assertSame(['17 kali', 'Beta'], [$records['deaths']['value'], $records['deaths']['player']->name]);
        $this->assertSame(['3 beruntun', 'Alpha'], [$records['streak']['value'], $records['streak']['player']->name]);
        $this->assertArrayHasKey('score', $records);

        // A new match refreshes the stored records.
        $this->addGame($b, ['kills' => 40]);
        $this->assertSame('40 kill', collect(app(GroupRecords::class)->build())->firstWhere('key', 'kills')['value']);

        $this->get('/leaderboard')->assertOk()->assertSee('Rekor grup')->assertSee('40 kill');
    }

    public function test_the_weekly_summary_card_lists_the_highlights(): void
    {
        config(['quips.summary_duo' => ['duo {name} {wins}/{games}']]);
        [$a, $b] = [$this->makePlayer('Alpha'), $this->makePlayer('Beta')];
        foreach (range(1, 3) as $i) {
            $this->addTeamGame([$a, $b], [], blueWins: true, startedAt: now()->subDays($i));
        }
        $this->addGame($a, ['deaths' => 19, 'win' => false], startedAt: now()->subDay());
        $this->addSnapshot($a, RankedQueue::Solo, 'GOLD', 'IV', 10, capturedAt: now()->subDays(8));
        $this->addSnapshot($a, RankedQueue::Solo, 'GOLD', 'IV', 60);
        $this->addSnapshot($b, RankedQueue::Solo, 'SILVER', 'I', 50, capturedAt: now()->subDays(8));
        $this->addSnapshot($b, RankedQueue::Solo, 'SILVER', 'I', 20);

        $summary = app(WeeklySummary::class)->build();
        $byKey = collect($summary['highlights'])->keyBy('key');

        $this->assertSame(4, $summary['games']);
        $this->assertSame(['Alpha', '+50 LP'], [$byKey['climber']['name'], $byKey['climber']['number']]);
        $this->assertSame(['Beta', '-30 LP'], [$byKey['donor']['name'], $byKey['donor']['number']]);
        $this->assertSame(['Alpha', '19 kali'], [$byKey['deaths']['name'], $byKey['deaths']['number']]);
        $this->assertSame(['Alpha & Beta', '100%', 'duo Alpha & Beta 3/3'], [$byKey['duo']['name'], $byKey['duo']['number'], $byKey['duo']['joke']]);
        $this->assertEquals($summary['highlights'], app(WeeklySummary::class)->build()['highlights']);   // same jokes on reload

        $this->get('/rangkuman')->assertOk()->assertSee('Rangkuman minggu ini')->assertSee('Simpan kartu:')->assertSee('data-save-card', false)->assertSee('Duo terbaik');
        $this->get('/leaderboard')->assertSee('href="'.route('summary').'"', false);
    }

    public function test_the_summary_card_handles_a_quiet_week_and_phones_get_a_bottom_menu(): void
    {
        $this->get('/rangkuman')
            ->assertOk()
            ->assertSee('Belum ada game dalam 7 hari terakhir')
            ->assertSee('aria-label="Navigasi bawah"', false)
            ->assertSee('Lainnya');

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.riotgames.com'));
    }
}
