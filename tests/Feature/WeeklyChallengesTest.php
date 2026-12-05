<?php

namespace Tests\Feature;

use App\Models\ChallengeWin;
use App\Models\Player;
use App\Services\Challenges\ChallengeCatalog;
use App\Services\Challenges\WeeklyChallenges;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class WeeklyChallengesTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake();
        // Wednesday of the week that starts on Monday 5 January 2026: the first rotation (vision, bomber, survivor).
        Carbon::setTestNow(Carbon::parse('2026-01-14 12:00', 'Asia/Jakarta'));
    }

    /** @param  array<string, mixed>  $stats */
    private function play(Player $player, int $games, string $day, array $stats = [], int $queueId = 420): void
    {
        foreach (range(1, $games) as $i) {
            $this->addGame($player, $stats, queueId: $queueId, startedAt: Carbon::parse("{$day} 10:00", 'Asia/Jakarta')->addMinutes($i * 40)->utc());
        }
    }

    public function test_three_missions_a_week_and_every_mission_gets_its_turn(): void
    {
        $this->assertSame(['vision', 'bomber', 'survivor'], ChallengeCatalog::forWeek(0));
        $this->assertSame(['friend', 'streak', 'farmer'], ChallengeCatalog::forWeek(1));
        $this->assertCount(8, array_unique(array_merge(...array_map(ChallengeCatalog::forWeek(...), range(0, 2)))));

        $challenges = app(WeeklyChallenges::class);
        $this->assertSame('2026-01-12', $challenges->weekOf(now())->toDateString());
        $this->assertSame(['friend', 'streak', 'farmer'], $challenges->missions($challenges->weekOf(now())));
    }

    public function test_leaders_need_enough_games_and_the_earlier_player_wins_a_tie(): void
    {
        [$first, $second, $few, $aram] = [$this->makePlayer('First'), $this->makePlayer('Second'), $this->makePlayer('Few'), $this->makePlayer('Aram')];
        $this->play($first, 5, '2026-01-05', ['vision_score' => 50, 'deaths' => 3]);
        $this->play($second, 5, '2026-01-06', ['vision_score' => 50, 'deaths' => 1]);
        $this->play($few, 2, '2026-01-07', ['vision_score' => 99]);
        $this->play($aram, 5, '2026-01-07', ['vision_score' => 99], queueId: 450);

        $standings = app(WeeklyChallenges::class)->standings(app(WeeklyChallenges::class)->weekOf(Carbon::parse('2026-01-07', 'Asia/Jakarta')));

        $this->assertSame(['First', 'Second'], array_map(fn ($l) => $l['player']->name, $standings[0]['leaders']));
        $this->assertSame('50', $standings[0]['leaders'][0]['shown']);
        // Fewest deaths leads "survivor".
        $this->assertSame(['Second', '1.0'], [$standings[2]['leaders'][0]['player']->name, $standings[2]['leaders'][0]['shown']]);
    }

    public function test_the_other_missions_measure_streaks_champions_and_scores(): void
    {
        $player = $this->makePlayer('Solo');

        foreach ([[true, 'Ahri'], [true, 'Lux'], [false, 'Zed'], [true, 'Ahri'], [true, 'Jinx'], [true, 'Jinx']] as $i => [$win, $champion]) {
            $this->addGame($player, ['win' => $win, 'champion_name' => $champion, 'assists' => $i], startedAt: Carbon::parse('2026-01-13 10:00', 'Asia/Jakarta')->addHours($i)->utc());
        }
        $challenges = app(WeeklyChallenges::class);
        $week = $challenges->weekOf(now());
        $standings = collect($challenges->standings($week))->keyBy('key');

        $this->assertSame('5', $standings['friend']['leaders'][0]['shown']);
        $this->assertSame('3', $standings['streak']['leaders'][0]['shown']);
        $this->assertSame('7.0', $standings['farmer']['leaders'][0]['shown']);   // 210 CS in 30 minutes

        $later = collect($challenges->standings($week->addWeek()))->keyBy('key');
        $this->assertSame([], $later['steady']['leaders']);
    }

    public function test_finished_weeks_are_stored_once_and_never_change(): void
    {
        $player = $this->makePlayer('Winner');
        $this->play($player, 5, '2026-01-06', ['vision_score' => 40]);
        $this->play($player, 5, '2026-01-13', ['assists' => 20]);          // the running week
        config(['quips.challenge_vision' => ['{name} melihat']]);

        $this->artisan('challenges:close')->expectsOutputToContain(': 3.')->assertSuccessful();

        $this->assertSame(['2026-01-05'], ChallengeWin::query()->pluck('week_start')->map(fn ($d) => substr((string) $d, 0, 10))->unique()->values()->all());
        $this->assertSame('Winner melihat', ChallengeWin::query()->where('challenge', 'vision')->value('joke'));

        $this->play($this->makePlayer('Late'), 5, '2026-01-07', ['vision_score' => 90]);
        $this->artisan('challenges:close')->expectsOutputToContain(': 0.')->assertSuccessful();
        $this->assertSame(3, ChallengeWin::query()->where('player_id', $player->id)->count());
    }

    public function test_a_week_waits_a_few_hours_after_it_ends(): void
    {
        $this->play($this->makePlayer('Winner'), 5, '2026-01-06');

        $this->assertSame(0, app(WeeklyChallenges::class)->closeRecent(1, Carbon::parse('2026-01-12 02:00', 'Asia/Jakarta')));
        $this->assertSame(3, app(WeeklyChallenges::class)->closeRecent(1, Carbon::parse('2026-01-12 08:30', 'Asia/Jakarta')));
    }

    public function test_the_page_and_the_player_page_show_the_badges(): void
    {
        $this->get('/tantangan')->assertOk()->assertSee('Belum ada lencana')->assertSee('Belum ada yang memenuhi syarat');

        $player = $this->makePlayer('Winner');
        $this->play($player, 5, '2026-01-06');
        $this->play($player, 3, '2026-01-13');
        app(WeeklyChallenges::class)->closeRecent();

        $this->get('/tantangan')->assertOk()->assertSee('Sahabat Sejati')->assertSee('Mata Dewa')->assertSee('Winner')->assertSee('Sisa 4 hari 12 jam');
        $this->get("/players/{$player->id}")->assertOk()->assertSee('3 lencana');
        $this->get('/leaderboard')->assertSee('href="'.route('challenges').'"', false);
    }

    public function test_the_monday_message_names_the_winners_and_the_new_missions(): void
    {
        $url = 'https://discord.com/api/webhooks/123456789012345678/abc-DEF_ghi123';
        config(['services.discord.webhook_url' => $url]);
        Carbon::setTestNow(Carbon::parse('2026-01-12 09:00', 'Asia/Jakarta'));
        $this->play($this->makePlayer('Winner'), 5, '2026-01-06', ['vision_score' => 40]);

        $this->artisan('discord:weekly')->assertSuccessful();

        Http::assertSent(function (Request $request) {
            $fields = collect($request['embeds'][0]['fields'] ?? [])->keyBy('name');

            return str_contains($fields['🏅 Pemenang tantangan minggu lalu']['value'] ?? '', 'Mata Dewa: **Winner** (40 vision)')
                && str_contains($fields['🎯 Misi minggu ini']['value'] ?? '', 'Sahabat Sejati');
        });
    }

    public function test_every_mission_has_jokes_that_only_use_the_name(): void
    {
        foreach (array_keys(ChallengeCatalog::MISSIONS) as $key) {
            $this->assertNotEmpty(config("quips.challenge_{$key}"));

            foreach (config("quips.challenge_{$key}") as $line) {
                preg_match_all('/\{(\w+)\}/', $line, $matches);
                $this->assertSame([], array_diff($matches[1], ['name']), $line);
            }
        }
    }
}
