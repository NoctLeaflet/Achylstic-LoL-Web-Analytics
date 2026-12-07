<?php

namespace Tests\Feature;

use App\Models\GuessPlay;
use App\Services\Fun\DailyGuess;
use App\Services\Fun\GuessScoreboard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class FunGuessTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    private const CHAMPIONS = [
        1 => ['Annie', 'Annie'], 2 => ['Olaf', 'Olaf'], 3 => ['Galio', 'Galio'],
        4 => ['Twisted Fate', 'TwistedFate'], 5 => ['Xin Zhao', 'XinZhao'], 6 => ['Urgot', 'Urgot'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        $this->travelTo(now('Asia/Jakarta')->setTime(12, 0));
    }

    private function fakeDragon(): void
    {
        $picture = function (string $format): string {
            $image = imagecreatetruecolor(64, 64);
            ob_start();
            $format === 'png' ? imagepng($image) : imagejpeg($image);

            return (string) ob_get_clean();
        };

        $row = fn (int $id) => [
            'id' => self::CHAMPIONS[$id][1], 'key' => (string) $id, 'name' => self::CHAMPIONS[$id][0], 'title' => 'si Contoh', 'tags' => ['Mage'],
            'blurb' => 'Cerita.', 'info' => ['difficulty' => 4], 'partype' => 'Mana',
        ];

        Http::fake(function (Request $request) use ($row, $picture) {
            $url = $request->url();

            if (str_ends_with($url, '/champion.json')) {
                return Http::response(['data' => collect(array_keys(self::CHAMPIONS))->mapWithKeys(fn ($id) => [self::CHAMPIONS[$id][1] => $row($id)])->all()]);
            }

            if (preg_match('#/champion/(\w+)\.json$#', $url, $match)) {
                $id = collect(self::CHAMPIONS)->search(fn ($c) => $c[1] === $match[1]);

                return Http::response(['data' => [$match[1] => $row($id) + [
                    'stats' => ['hp' => 500], 'passive' => ['name' => 'P', 'description' => 'p', 'image' => ['full' => 'P.png']],
                    'spells' => array_map(fn ($key) => ['name' => $key, 'description' => 'd', 'cooldownBurn' => '1', 'rangeBurn' => '1', 'image' => ['full' => $match[1].$key.'.png']], ['Q', 'W', 'E', 'R']),
                    'allytips' => [], 'enemytips' => [],
                ]]]);
            }

            if (str_contains($url, '/img/spell/')) {
                return Http::response($picture('png'), 200, ['Content-Type' => 'image/png']);
            }

            if (str_contains($url, '/splash/')) {
                return Http::response($picture('jpg'), 200, ['Content-Type' => 'image/jpeg']);
            }

            return Http::response([], 404);
        });
    }

    private function today(): string
    {
        return app(DailyGuess::class)->today();
    }

    /** The id of the champion to find in a mode today. */
    private function answerId(string $mode): int
    {
        return app(DailyGuess::class)->answer($mode, $this->today())['id'];
    }

    private function wrongId(string $mode, int $skip = 0): int
    {
        return collect(array_keys(self::CHAMPIONS))->reject(fn ($id) => $id === $this->answerId($mode))->values()[$skip];
    }

    private function asPlayer($player)
    {
        return $this->withCookie('seru_player', (string) $player->id);
    }

    public function test_the_page_asks_for_a_name_first(): void
    {
        $this->fakeDragon();
        $this->makePlayer('Alpha');

        $this->get('/seru/tebak')->assertOk()->assertSee('Pilih namamu di atas');
    }

    public function test_choosing_a_name_sets_a_cookie(): void
    {
        $alpha = $this->makePlayer('Alpha');

        $this->post('/seru/tebak/pemain', ['player' => $alpha->id])->assertRedirect(route('fun.guess'))->assertCookie('seru_player');
    }

    public function test_the_answer_is_not_sent_to_the_page_while_playing(): void
    {
        $this->fakeDragon();
        $alpha = $this->makePlayer('Alpha');

        $response = $this->asPlayer($alpha)->get('/seru/tebak')->assertOk();

        $this->assertNull($response->viewData('reveal'));
        $this->assertStringContainsString('/seru/tebak/skill/gambar', $response->getContent());
    }

    public function test_the_answer_is_the_same_all_day_and_for_everyone(): void
    {
        $this->fakeDragon();
        $guess = app(DailyGuess::class);

        $this->assertSame($guess->answer('skill', '2026-12-07')['id'], $guess->answer('skill', '2026-12-07')['id']);
        $this->assertContains($guess->answer('splash', '2026-12-08')['id'], array_keys(self::CHAMPIONS));
    }

    public function test_a_right_first_guess_scores_full_points_and_opens_the_next_riddle(): void
    {
        $this->fakeDragon();
        $alpha = $this->makePlayer('Alpha');

        $this->asPlayer($alpha)->post('/seru/tebak/skill', ['champion' => $this->answerId('skill')])->assertRedirect(route('fun.guess', ['mode' => 'skill']));

        $play = GuessPlay::first();
        $this->assertTrue($play->solved);
        $this->assertTrue($play->finished);
        $this->assertSame(100, $play->points);

        $response = $this->asPlayer($alpha)->get('/seru/tebak?mode=skill')->assertOk()->assertSee('+100 poin');
        $this->assertNotNull($response->viewData('reveal'));
        $this->assertContains('splash', $response->viewData('unlocked'));
    }

    public function test_points_drop_with_every_wrong_try(): void
    {
        $this->fakeDragon();
        $alpha = $this->makePlayer('Alpha');

        foreach ([0, 1] as $skip) {
            $this->asPlayer($alpha)->post('/seru/tebak/skill', ['champion' => $this->wrongId('skill', $skip)]);
        }
        $this->asPlayer($alpha)->post('/seru/tebak/skill', ['champion' => $this->answerId('skill')]);

        $this->assertSame(60, GuessPlay::first()->points);
        $this->assertCount(3, GuessPlay::first()->guesses);
    }

    public function test_six_wrong_tries_end_the_riddle_with_no_points(): void
    {
        $this->fakeDragon();
        $alpha = $this->makePlayer('Alpha');

        // Five wrong champions exist besides the answer; the sixth try is the sixth wrong one in a bigger list.
        $this->travelTo(now()->addDay());
        $play = GuessPlay::create(['player_id' => $alpha->id, 'play_date' => $this->today(), 'mode' => 'skill', 'guesses' => [101, 102, 103, 104, 105], 'solved' => false, 'finished' => false, 'points' => 0]);

        $this->asPlayer($alpha)->post('/seru/tebak/skill', ['champion' => $this->wrongId('skill')]);

        $play->refresh();
        $this->assertTrue($play->finished);
        $this->assertFalse($play->solved);
        $this->assertSame(0, $play->points);
    }

    public function test_the_same_champion_twice_and_tries_after_the_end_change_nothing(): void
    {
        $this->fakeDragon();
        $alpha = $this->makePlayer('Alpha');
        $wrong = $this->wrongId('skill');

        $this->asPlayer($alpha)->post('/seru/tebak/skill', ['champion' => $wrong]);
        $this->asPlayer($alpha)->post('/seru/tebak/skill', ['champion' => $wrong]);
        $this->assertCount(1, GuessPlay::first()->guesses);

        $this->asPlayer($alpha)->post('/seru/tebak/skill', ['champion' => $this->answerId('skill')]);
        $this->asPlayer($alpha)->post('/seru/tebak/skill', ['champion' => $this->wrongId('skill', 1)]);
        $this->assertCount(2, GuessPlay::first()->guesses);
    }

    public function test_a_closed_riddle_and_an_unknown_champion_are_refused(): void
    {
        $this->fakeDragon();
        $alpha = $this->makePlayer('Alpha');

        $this->asPlayer($alpha)->post('/seru/tebak/splash', ['champion' => $this->answerId('splash')]);
        $this->asPlayer($alpha)->post('/seru/tebak/skill', ['champion' => 999]);
        $this->assertSame(0, GuessPlay::count());

        $this->asPlayer($alpha)->post('/seru/tebak/rahasia', ['champion' => 1])->assertNotFound();
    }

    public function test_guessing_needs_a_name(): void
    {
        $this->fakeDragon();
        $this->makePlayer('Alpha');

        $this->post('/seru/tebak/skill', ['champion' => 1])->assertForbidden();
    }

    public function test_pictures_are_cut_on_the_server_and_only_for_a_friend_who_may_play(): void
    {
        $this->fakeDragon();
        $alpha = $this->makePlayer('Alpha');

        $this->get('/seru/tebak/skill/gambar')->assertNotFound();

        $skill = $this->asPlayer($alpha)->get('/seru/tebak/skill/gambar')->assertOk();
        $this->assertSame('image/png', $skill->headers->get('Content-Type'));
        $this->assertNotFalse(imagecreatefromstring($skill->getContent()));

        $this->asPlayer($alpha)->get('/seru/tebak/splash/gambar')->assertNotFound();      // still locked
        $this->asPlayer($alpha)->get('/seru/tebak/hints/gambar')->assertNotFound();

        GuessPlay::create(['player_id' => $alpha->id, 'play_date' => $this->today(), 'mode' => 'skill', 'guesses' => [1], 'solved' => false, 'finished' => true, 'points' => 0]);

        $splash = $this->asPlayer($alpha)->get('/seru/tebak/splash/gambar')->assertOk();
        $this->assertSame('image/jpeg', $splash->headers->get('Content-Type'));
    }

    public function test_clues_open_with_wrong_tries(): void
    {
        $this->fakeDragon();
        $guess = app(DailyGuess::class);
        $answer = $guess->answer('hints', $this->today());

        $none = $guess->clues($answer, 'hints', 0);
        $this->assertSame('Mage', $none[0]['value']);
        $this->assertNull($none[1]['value']);

        $this->assertNotNull($guess->clues($answer, 'hints', 5)[5]['value']);
        $this->assertNull($guess->clues($answer, 'skill', 2)[0]['value']);
        $this->assertSame('Mage', $guess->clues($answer, 'skill', 3)[0]['value']);
        $this->assertSame(strtoupper($answer['name'][0]), $guess->clues($answer, 'skill', 0, all: true)[1]['value']);
    }

    public function test_the_scoreboard_counts_the_week_and_the_streak(): void
    {
        $this->fakeDragon();
        $alpha = $this->makePlayer('Alpha');
        $beta = $this->makePlayer('Beta');
        $today = $this->today();
        $day = fn (int $ago) => now('Asia/Jakarta')->subDays($ago)->toDateString();

        $play = fn ($player, string $date, string $mode, bool $solved, int $points) => GuessPlay::create([
            'player_id' => $player->id, 'play_date' => $date, 'mode' => $mode, 'guesses' => [1], 'solved' => $solved, 'finished' => true, 'points' => $points,
        ]);

        // Alpha: right today, yesterday and the day before. Beta: one big win long ago, and a miss today.
        $play($alpha, $today, 'skill', true, 80);
        $play($alpha, $day(1), 'skill', true, 60);
        $play($alpha, $day(2), 'skill', true, 60);
        $play($beta, $day(40), 'skill', true, 100);
        $play($beta, $today, 'skill', false, 0);

        $board = app(GuessScoreboard::class);

        $this->assertSame(3, $board->streaks($today)[$alpha->id]);
        $this->assertSame(0, $board->streaks($today)[$beta->id] ?? 0);

        $all = $board->ranking('semua', $today);
        $this->assertSame(['Alpha', 'Beta'], array_map(fn ($row) => $row['player']->name, $all));
        $this->assertSame(200, $all[0]['points']);

        $week = $board->ranking('minggu', $today);
        // Beta's old win is outside the week, so only the miss of today counts.
        $this->assertSame(0, collect($week)->first(fn ($row) => $row['player']->id === $beta->id)['points']);

        $this->get('/seru/tebak/papan?periode=streak')->assertOk()->assertSee('🔥 3 hari');
    }

    public function test_a_streak_stays_alive_until_the_day_ends(): void
    {
        $alpha = $this->makePlayer('Alpha');
        GuessPlay::create(['player_id' => $alpha->id, 'play_date' => now('Asia/Jakarta')->subDay()->toDateString(), 'mode' => 'skill', 'guesses' => [1], 'solved' => true, 'finished' => true, 'points' => 100]);

        $this->assertSame(1, app(GuessScoreboard::class)->streaks($this->today())[$alpha->id]);
    }

    public function test_today_lists_finished_riddles_without_answers(): void
    {
        $this->fakeDragon();
        $alpha = $this->makePlayer('Alpha');
        $beta = $this->makePlayer('Beta');

        $this->asPlayer($alpha)->post('/seru/tebak/skill', ['champion' => $this->answerId('skill')]);

        $this->asPlayer($beta)->get('/seru/tebak')->assertOk()->assertSee('Alpha')->assertSee('✅ 100');
    }

    public function test_pages_stay_up_when_data_dragon_is_down(): void
    {
        Http::fake(['*' => Http::response([], 500)]);
        $alpha = $this->makePlayer('Alpha');

        $this->asPlayer($alpha)->get('/seru/tebak')->assertOk()->assertSee('belum bisa diambil');
        $this->get('/seru')->assertOk();
        $this->get('/seru/tebak/papan')->assertOk()->assertSee('Belum ada yang menyelesaikan');
    }

    public function test_the_header_has_the_seru_menu(): void
    {
        Http::fake(['*' => Http::response([], 500)]);

        $this->get('/seru')->assertOk()->assertSee(route('fun'), false)->assertSee('Seru');
    }
}
