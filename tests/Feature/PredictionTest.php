<?php

namespace Tests\Feature;

use App\Enums\RankedQueue;
use App\Models\Member;
use App\Models\Player;
use App\Models\PredictionWeek;
use App\Models\WeeklyPrediction;
use App\Services\Predictions\Predictions;
use App\Services\Wallet\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class PredictionTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    private const TZ = 'Asia/Jakarta';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake(['*' => Http::response([], 500)]);
        // Monday 7 Dec 2026, mid-morning: the week is open.
        $this->travelTo(Carbon::parse('2026-12-07 10:00', self::TZ));
    }

    private function member(string $name): Member
    {
        $member = Member::create(['username' => $name, 'display_name' => ucfirst($name), 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => Member::APPROVED])->save();
        app(Wallet::class)->ensureStart($member);

        return $member->fresh();
    }

    private function guess(Member $member, Player $player)
    {
        return $this->actingAs($member, 'member')->from('/leaderboard')->post('/prediksi', ['player' => $player->id]);
    }

    private function climb(Player $player, int $from, int $to, RankedQueue $queue = RankedQueue::Solo): void
    {
        $this->addSnapshot($player, $queue, 'GOLD', 'IV', $from, 10, 10, Carbon::parse('2026-12-06 12:00', self::TZ));
        $this->addSnapshot($player, $queue, 'GOLD', 'IV', $to, 10, 10, Carbon::parse('2026-12-10 12:00', self::TZ));
    }

    public function test_a_member_saves_and_changes_the_guess_while_the_week_is_open(): void
    {
        $budi = $this->makePlayer('Budi');
        $raka = $this->makePlayer('Raka');
        $member = $this->member('dewi');

        $this->guess($member, $budi)->assertRedirect('/leaderboard')->assertSessionHas('prediction_status');
        $this->guess($member, $raka)->assertSessionHas('prediction_status');

        $this->assertSame(1, WeeklyPrediction::count());
        $this->assertSame($raka->id, WeeklyPrediction::first()->player_id);
        $this->assertSame('2026-12-07', WeeklyPrediction::first()->week_start);
    }

    public function test_guesses_close_after_tuesday_and_unknown_players_are_refused(): void
    {
        $budi = $this->makePlayer('Budi');
        $member = $this->member('dewi');

        $this->actingAs($member, 'member')->post('/prediksi', ['player' => 9999])->assertSessionHasErrors('prediction');

        $this->travelTo(Carbon::parse('2026-12-08 23:58', self::TZ));
        $this->guess($member, $budi)->assertSessionHasNoErrors();

        $this->travelTo(Carbon::parse('2026-12-09 00:01', self::TZ));
        $this->guess($member, $budi)->assertSessionHasErrors('prediction');

        auth('member')->logout();
        $this->post('/prediksi', ['player' => $budi->id])->assertRedirect(route('member.login'));
    }

    public function test_the_spread_stays_hidden_until_the_guesses_close(): void
    {
        $budi = $this->makePlayer('Budi');
        $member = $this->member('dewi');
        $this->guess($member, $budi);

        $this->assertSame([], app(Predictions::class)->panel($member)['spread']);

        $this->travelTo(Carbon::parse('2026-12-09 12:00', self::TZ));
        $spread = app(Predictions::class)->panel($member)['spread'];
        $this->assertCount(1, $spread);
        $this->assertSame(1, $spread[0]['count']);
    }

    public function test_a_finished_week_pays_the_right_guesses_with_the_bold_bonus(): void
    {
        $budi = $this->makePlayer('Budi');
        $raka = $this->makePlayer('Raka');
        $this->climb($budi, 10, 40);
        $this->climb($raka, 10, 20);

        // Five guesses: four on Raka, one on Budi, so a right guess on Budi was "bold" (1 of 5 = 20%).
        $bold = $this->member('berani');
        $this->guess($bold, $budi);
        $crowd = [];
        foreach (['a', 'b', 'c', 'd'] as $name) {
            $crowd[] = $m = $this->member($name);
            $this->guess($m, $raka);
        }

        $this->travelTo(Carbon::parse('2026-12-14 09:00', self::TZ));
        $this->assertSame(1, app(Predictions::class)->settleDue());

        $this->assertSame(1000 + 450, $bold->fresh()->coins);
        $this->assertSame(1000, $crowd[0]->fresh()->coins);
        $week = PredictionWeek::first();
        $this->assertSame([$budi->id], $week->winners);
        $this->assertSame(30, $week->gain);
        $this->assertTrue((bool) WeeklyPrediction::where('member_id', $bold->id)->first()->correct);
        $this->assertFalse((bool) WeeklyPrediction::where('member_id', $crowd[0]->id)->first()->correct);

        // Settling again pays nothing more.
        $this->assertSame(0, app(Predictions::class)->settleDue());
        $this->assertSame(1450, $bold->fresh()->coins);
    }

    public function test_a_popular_right_guess_gets_the_plain_reward_and_ties_all_win(): void
    {
        $budi = $this->makePlayer('Budi');
        $raka = $this->makePlayer('Raka');
        $this->climb($budi, 10, 40);
        $this->climb($raka, 10, 40);

        $one = $this->member('satu');
        $two = $this->member('dua');
        $this->guess($one, $budi);
        $this->guess($two, $raka);

        $this->travelTo(Carbon::parse('2026-12-14 09:00', self::TZ));
        app(Predictions::class)->settleDue();

        // Each winner was picked by half of the guesses: no bold bonus.
        $this->assertSame(1300, $one->fresh()->coins);
        $this->assertSame(1300, $two->fresh()->coins);
        $this->assertCount(2, PredictionWeek::first()->winners);
    }

    public function test_flex_decides_when_nobody_gained_in_solo_and_nobody_gaining_pays_nothing(): void
    {
        $budi = $this->makePlayer('Budi');
        $this->climb($budi, 40, 20, RankedQueue::Solo);
        $this->climb($budi, 10, 25, RankedQueue::Flex);
        $member = $this->member('dewi');
        $this->guess($member, $budi);

        $this->travelTo(Carbon::parse('2026-12-14 09:00', self::TZ));
        app(Predictions::class)->settleDue();
        $this->assertSame(RankedQueue::Flex->value, PredictionWeek::first()->queue_type);
        $this->assertSame(1300, $member->fresh()->coins);

        // A week where nobody gained: no winners, no coins.
        $this->travelTo(Carbon::parse('2026-12-14 10:00', self::TZ));
        $this->guess($member->fresh(), $budi);
        $this->travelTo(Carbon::parse('2026-12-21 09:00', self::TZ));
        app(Predictions::class)->settleDue();
        $this->assertSame([], PredictionWeek::orderByDesc('week_start')->first()->winners);
        $this->assertSame(1300, $member->fresh()->coins);
    }

    public function test_the_popup_shows_on_the_leaderboard_and_the_seru_hub(): void
    {
        $this->makePlayer('Budi');

        $this->get('/leaderboard')->assertOk()->assertSee('Prediksi mingguan')->assertSee('Masuk dengan akun member untuk menebak');
        $this->actingAs($this->member('dewi'), 'member')->get('/seru')->assertOk()->assertSee('Prediksi mingguan')->assertSee('Simpan tebakan');
    }
}
