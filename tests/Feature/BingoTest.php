<?php

namespace Tests\Feature;

use App\Models\BingoBoard;
use App\Models\BingoSquare;
use App\Models\Member;
use App\Services\Bingo\Bingo;
use App\Services\Bingo\BingoChallenges;
use App\Services\Shop\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class BingoTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake(['ddragon.leagueoflegends.com/*' => Http::response('', 404)]);
        // Wednesday 9 December 2026, 21:00 in Indonesia. The week started on Monday 7 December.
        Carbon::setTestNow('2026-12-09 14:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function member(string $name, bool $linked = true): Member
    {
        $member = Member::create(['username' => $name, 'display_name' => ucfirst($name), 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => Member::APPROVED, 'player_id' => $linked ? $this->makePlayer(ucfirst($name))->id : null])->save();

        return $member->fresh();
    }

    /** The board of this week where every square is the unreachable "penta" except the given ones. */
    private function board(array $challenges = []): BingoBoard
    {
        $board = app(Bingo::class)->board();

        foreach ($board->squares as $square) {
            $square->update(['challenge' => $challenges[$square->position] ?? 'penta']);
        }

        return $board->fresh();
    }

    private function claimed(BingoBoard $board): array
    {
        return $board->squares()->whereNotNull('claimed_by_member_id')->pluck('claimed_by_member_id', 'position')->all();
    }

    public function test_a_board_has_16_squares_in_the_mix_of_levels_and_is_the_same_for_everybody(): void
    {
        $bingo = app(Bingo::class);
        $board = $bingo->board();
        $keys = $board->squares->pluck('challenge');

        $this->assertCount(16, $keys);
        $this->assertCount(16, $keys->unique());
        $this->assertEquals(['easy' => 6, 'medium' => 6, 'hard' => 4], $keys->countBy(fn (string $key) => config("bingo.challenges.{$key}.level"))->all());
        $this->assertSame($board->id, $bingo->board()->id, 'asked again, the same board comes back');
        $this->assertSame(1, BingoBoard::count());
        $this->assertSame($bingo->pick('2026-12-07'), $bingo->pick('2026-12-07'));
        $this->assertNotSame($bingo->pick('2026-12-07'), $bingo->pick('2026-12-14'));
    }

    public function test_the_ten_lines_of_the_board(): void
    {
        $lines = Bingo::lines();

        $this->assertCount(10, $lines);
        $this->assertSame([0, 1, 2, 3], $lines['r0']);
        $this->assertSame([0, 4, 8, 12], $lines['c0']);
        $this->assertSame([0, 5, 10, 15], $lines['d0']);
        $this->assertSame([3, 6, 9, 12], $lines['d1']);
    }

    public function test_the_first_game_takes_a_square_and_pays_once(): void
    {
        $alpha = $this->member('alpha');
        $beta = $this->member('beta');
        $this->addGame($alpha->player, ['win' => true], 1800, 420, now()->subHours(3));
        $this->addGame($beta->player, ['win' => true], 1800, 420, now()->subHours(2));
        $board = $this->board([0 => 'win']);
        $before = $alpha->coins;

        $bingo = app(Bingo::class);
        $this->assertCount(1, $bingo->claim($board));
        $this->assertSame([0 => $alpha->id], $this->claimed($board), 'Alpha ended first, so the square is Alpha\'s');
        $this->assertSame($before + 40, $alpha->fresh()->coins);

        // Running again changes nothing: a taken square stays taken and nothing is paid twice.
        $this->assertSame([], $bingo->claim($board));
        $this->assertSame($before + 40, $alpha->fresh()->coins);
        $this->assertSame($beta->coins, $beta->fresh()->coins);
    }

    public function test_the_end_of_the_game_decides_not_the_order_of_arrival(): void
    {
        $alpha = $this->member('alpha');
        $beta = $this->member('beta');
        // Beta's game is stored first but ended later.
        $this->addGame($beta->player, ['win' => true], 1800, 420, now()->subHours(2));
        $this->addGame($alpha->player, ['win' => true], 1800, 420, now()->subHours(3));
        $board = $this->board([0 => 'win']);

        app(Bingo::class)->claim($board);

        $this->assertSame([0 => $alpha->id], $this->claimed($board));
    }

    public function test_only_members_with_a_linked_account_play(): void
    {
        $unlinked = $this->member('solo', linked: false);
        $someone = $this->makePlayer('Nobody');
        $this->addGame($someone, ['win' => true], 1800, 420, now()->subHours(2));
        $board = $this->board([0 => 'win']);

        $this->assertSame([], app(Bingo::class)->claim($board));
        $this->assertSame([], $this->claimed($board));
        $this->assertNull($unlinked->player_id);
    }

    public function test_games_outside_the_week_in_other_queues_or_remakes_do_not_count(): void
    {
        $alpha = $this->member('alpha');
        $this->addGame($alpha->player, ['win' => true], 1800, 420, Carbon::parse('2026-12-05 10:00:00')); // last week
        $this->addGame($alpha->player, ['win' => true], 1800, 450, now()->subHours(3)); // ARAM
        $this->addGame($alpha->player, ['win' => true], 240, 420, now()->subHours(3)); // remake
        $board = $this->board([0 => 'win']);

        $this->assertSame([], app(Bingo::class)->claim($board));
    }

    public function test_a_member_takes_at_most_two_squares_a_day(): void
    {
        $alpha = $this->member('alpha');
        $this->addGame($alpha->player, ['win' => true], 1800, 420, now()->subHours(3));
        $this->addGame($alpha->player, ['win' => true], 1800, 420, now()->subHours(2));
        $board = $this->board([0 => 'win', 1 => 'win', 2 => 'win']);
        $bingo = app(Bingo::class);

        $this->assertCount(2, $bingo->claim($board));
        $this->assertSame([0, 1], array_keys($this->claimed($board)));

        // Tomorrow the cap starts again.
        Carbon::setTestNow('2026-12-10 14:00:00');
        $this->addGame($alpha->player, ['win' => true], 1800, 420, now()->subHours(3));
        $this->assertCount(1, $bingo->claim($board));
        $this->assertSame([0, 1, 2], array_keys($this->claimed($board)));
    }

    public function test_a_full_line_pays_a_bonus_and_is_remembered_on_the_square(): void
    {
        $alpha = $this->member('alpha');
        $board = $this->board([0 => 'win', 1 => 'win', 2 => 'win', 3 => 'win']);
        $before = $alpha->coins;

        foreach (['2026-12-07 13:00:00', '2026-12-08 13:00:00'] as $day) {
            $this->addGame($alpha->player, ['win' => true], 1800, 420, Carbon::parse($day));
            $this->addGame($alpha->player, ['win' => true], 1800, 420, Carbon::parse($day)->addHour());
        }

        app(Bingo::class)->claim($board);

        $this->assertSame(['0', '1', '2', '3'], array_map('strval', array_keys($this->claimed($board))));
        $this->assertSame($before + 4 * 40 + 100, $alpha->fresh()->coins);
        $this->assertSame(1, $board->squares()->where('position', 3)->value('lines'));
        $this->assertSame(0, $board->squares()->where('position', 0)->value('lines'));
    }

    public function test_the_last_square_pays_a_bonus(): void
    {
        $alpha = $this->member('alpha');
        $other = $this->member('other');
        $board = $this->board([15 => 'win']);
        $board->squares()->where('position', '<', 15)->update(['claimed_by_member_id' => $other->id, 'claimed_at' => '2026-12-08 05:00:00']);
        $this->addGame($alpha->player, ['win' => true], 1800, 420, now()->subHours(2));
        $before = $alpha->coins;

        app(Bingo::class)->claim($board);

        $this->assertSame($before + 40 + 50, $alpha->fresh()->coins);
        $this->assertTrue((bool) $board->squares()->where('position', 15)->value('final'));
    }

    public function test_the_challenges_are_checked_against_the_game(): void
    {
        $alpha = $this->member('alpha');
        $friend = $this->member('friend');
        $match = $this->addTeamGame([$alpha->player, $friend->player], [], true, 2400, 420, now()->subHours(3), ['kills' => 9, 'deaths' => 0, 'assists' => 11, 'vision_score' => 45, 'gold_earned' => 19000]);
        $match->update(['timeline_events' => ['players' => [$alpha->player->puuid, $friend->player->puuid], 'kills' => [[60, 1, 2, [], 0, 0]]]]);
        $match->load('participants');
        $mine = $match->participants->firstWhere('player_id', $alpha->player_id);
        $theirs = $match->participants->firstWhere('player_id', $friend->player_id);
        $check = fn (string $key, $game = null) => app(BingoChallenges::class)->passes($key, $game ?? $mine, $match);

        foreach (['win', 'kda3', 'kda8', 'kills8', 'assist10', 'vision40', 'gold18k', 'deathless', 'survive', 'friend', 'friend_win', 'ranked_win', 'win_long', 'first_blood', 'kill_share'] as $key) {
            $this->assertTrue($check($key), $key);
        }

        foreach (['kills15', 'assist20', 'penta', 'win_fast', 'damage40k'] as $key) {
            $this->assertFalse($check($key), $key);
        }

        // The friend did not make the first kill.
        $this->assertFalse($check('first_blood', $theirs));
        // Without a timeline nobody can have the first blood.
        $match->update(['timeline_events' => null]);
        $this->assertFalse(app(BingoChallenges::class)->passes('first_blood', $mine, $match->fresh()->load('participants')));
    }

    public function test_a_week_is_settled_with_prizes_and_a_new_king(): void
    {
        [$a, $b, $c, $old] = [$this->member('alpha'), $this->member('beta'), $this->member('gamma'), $this->member('lama')];
        $old->forceFill(['title_key' => 'bingo_king'])->save();

        $board = BingoBoard::create(['week_start' => '2026-11-30']);

        foreach (range(0, 15) as $position) {
            $board->squares()->create(['position' => $position, 'challenge' => 'penta']);
        }

        foreach ([[$a, [0, 1, 2, 4, 5]], [$b, [8, 9, 12]], [$c, [15]]] as $i => [$member, $positions]) {
            $board->squares()->whereIn('position', $positions)->update(['claimed_by_member_id' => $member->id, 'claimed_at' => '2026-12-02 05:0'.$i.':00']);
        }

        $coins = fn (Member $m) => $m->fresh()->coins;
        $before = [$coins($a), $coins($b), $coins($c)];
        $bingo = app(Bingo::class);

        // Not yet: the week is only settled after the grace hours.
        Carbon::setTestNow('2026-12-06 20:00:00'); // Sunday 03:00 in Indonesia, the week is still running
        $this->assertSame(0, $bingo->settleDue());

        Carbon::setTestNow('2026-12-09 14:00:00');
        $this->assertSame(1, $bingo->settleDue());
        $this->assertSame([$before[0] + 400, $before[1] + 150, $before[2] + 75], [$coins($a), $coins($b), $coins($c)]);
        $this->assertSame($a->id, $board->fresh()->king_member_id);
        $this->assertSame('bingo_king', $a->fresh()->title_key);
        $this->assertNull($old->fresh()->title_key, 'the title moves on');
        $this->assertSame($a->id, $bingo->kingId());

        // Nothing is paid twice.
        $this->assertSame(0, $bingo->settleDue());
        $this->assertSame($before[0] + 400, $coins($a));
    }

    public function test_the_standings_use_lines_and_time_to_break_a_tie(): void
    {
        $bingo = app(Bingo::class);
        [$one, $two] = [$this->member('satu'), $this->member('dua')];
        $board = BingoBoard::create(['week_start' => '2026-11-30']);

        foreach (range(0, 15) as $position) {
            $board->squares()->create(['position' => $position, 'challenge' => 'penta']);
        }

        // Member 1: the row 0..3. Member 2: four scattered squares, taken earlier.
        $board->squares()->whereIn('position', [0, 1, 2, 3])->update(['claimed_by_member_id' => $one->id, 'claimed_at' => '2026-12-03 10:00:00']);
        $board->squares()->whereIn('position', [5, 9, 14, 11])->update(['claimed_by_member_id' => $two->id, 'claimed_at' => '2026-12-02 10:00:00']);

        $rows = $bingo->standings($board->squares()->get());

        $this->assertSame([$one->id, $two->id], array_column($rows, 'member_id'), 'the same number of squares: the line decides');
        $this->assertSame([1, 0], array_column($rows, 'lines'));
        $this->assertSame([4 * 40 + 100, 4 * 40], array_column($rows, 'points'));
    }

    public function test_a_taken_square_is_told_to_discord_once(): void
    {
        config(['services.discord.webhook_url' => 'https://discord.com/api/webhooks/123456/abc-def', 'app.url' => 'https://achylstic.online']);
        Http::fake(['discord.com/*' => Http::response('', 204)]);
        $alpha = $this->member('alpha');
        $this->addGame($alpha->player, ['win' => true, 'champion_name' => 'Ahri'], 1800, 420, now()->subHours(2));
        $board = $this->board([0 => 'win']);
        $bingo = app(Bingo::class);
        $bingo->claim($board);

        $this->assertSame(1, $bingo->announce());
        $this->assertSame(0, $bingo->announce());

        Http::assertSent(function ($request) {
            $embed = $request['embeds'][0] ?? [];

            return str_contains($request->url(), 'discord.com')
                && str_contains($embed['title'] ?? '', 'Kotak Bingo direbut')
                && str_contains($embed['description'] ?? '', 'Alpha')
                && str_contains($embed['description'] ?? '', 'Menang 1 game')
                && str_contains($embed['description'] ?? '', '+40')
                && str_contains($embed['description'] ?? '', '1/16');
        });
    }

    public function test_a_square_stays_pending_when_discord_refuses(): void
    {
        config(['services.discord.webhook_url' => 'https://discord.com/api/webhooks/123456/abc-def']);
        Http::fake(['discord.com/*' => Http::sequence()->push('', 400)->push('', 204)]);
        $alpha = $this->member('alpha');
        $this->addGame($alpha->player, ['win' => true], 1800, 420, now()->subHours(2));
        $board = $this->board([0 => 'win']);
        $bingo = app(Bingo::class);
        $bingo->claim($board);

        $this->assertSame(0, $bingo->announce());
        $this->assertNull(BingoSquare::where('position', 0)->first()->announced_at);
        $this->assertSame(1, $bingo->announce(), 'the next run tries again');
    }

    public function test_the_result_of_a_week_goes_to_discord_once(): void
    {
        config(['services.discord.webhook_url' => 'https://discord.com/api/webhooks/123456/abc-def']);
        Http::fake(['discord.com/*' => Http::response('', 204)]);
        $alpha = $this->member('alpha');
        $board = BingoBoard::create(['week_start' => '2026-11-30']);

        foreach (range(0, 15) as $position) {
            $board->squares()->create(['position' => $position, 'challenge' => 'penta', 'announced_at' => now()]);
        }

        $board->squares()->where('position', 0)->update(['claimed_by_member_id' => $alpha->id, 'claimed_at' => '2026-12-02 05:00:00']);
        $bingo = app(Bingo::class);
        $bingo->settleDue();

        $this->assertSame(1, $bingo->announceResults());
        $this->assertSame(0, $bingo->announceResults());
        Http::assertSent(fn ($request) => str_contains($request['embeds'][0]['title'] ?? '', 'Bingo minggu ini selesai') && str_contains($request['embeds'][0]['description'] ?? '', 'Raja Bingo'));
    }

    public function test_the_page_shows_the_board_to_everybody(): void
    {
        $this->get('/seru/bingo')->assertOk()
            ->assertSee('Bingo Rebutan')
            ->assertSee('0/16')
            ->assertSee('Masuk sebagai member');

        $this->actingAs($this->member('solo', linked: false), 'member')->get('/seru/bingo')->assertOk()->assertSee('belum tertaut');
        $this->actingAs($this->member('alpha'), 'member')->get('/seru/bingo')->assertOk()->assertSee('0/2');
    }

    public function test_a_taken_square_shows_its_owner_on_the_page(): void
    {
        $alpha = $this->member('alpha');
        $this->addGame($alpha->player, ['win' => true, 'champion_name' => 'Yasuo'], 1800, 420, now()->subHours(2));
        $board = $this->board([0 => 'win']);
        app(Bingo::class)->claim($board);

        $this->get('/seru/bingo')->assertOk()->assertSee('Alpha')->assertSee('Yasuo')->assertSee('1/16');
        $this->get('/seru')->assertOk()->assertSee('Bingo Rebutan');
    }

    public function test_only_the_king_can_wear_the_title(): void
    {
        $king = $this->member('alpha');
        $other = $this->member('beta');
        $board = BingoBoard::create(['week_start' => '2026-11-30', 'settled_at' => now(), 'king_member_id' => $king->id]);
        $shop = app(Shop::class);

        $this->assertSame('Raja Bingo', Shop::badge('bingo_king')['label']);

        $shop->equip($king, 'title', 'bingo_king');
        $this->assertSame('bingo_king', $king->fresh()->title_key);
        $this->assertTrue(collect($shop->overview($king->fresh())['weekly'])->firstWhere('key', 'bingo')['owned']);

        $this->expectException(ValidationException::class);
        $shop->equip($other, 'title', 'bingo_king');
        $this->assertNotNull($board);
    }

    public function test_the_command_runs_a_whole_round(): void
    {
        $alpha = $this->member('alpha');
        $this->addGame($alpha->player, ['win' => true], 1800, 420, now()->subHours(2));
        $this->board([0 => 'win']);
        $before = $alpha->coins;

        $this->artisan('bingo:settle')->expectsOutputToContain('Kotak direbut: 1')->assertSuccessful();

        $this->assertSame($before + 40, $alpha->fresh()->coins);
    }
}
