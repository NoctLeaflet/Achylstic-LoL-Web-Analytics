<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\CoinTransaction;
use App\Models\GuessPlay;
use App\Models\Member;
use App\Services\Wallet\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake(['*' => Http::response([], 500)]);
        // A Wednesday, noon in Jakarta.
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 9)->setTime(12, 0));
    }

    private function member(?int $playerId = null): Member
    {
        $member = Member::create(['username' => 'raka_mid', 'display_name' => 'Raka', 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => Member::APPROVED, 'player_id' => $playerId])->save();
        $this->actingAs($member, 'member');

        return $member;
    }

    public function test_the_wallet_needs_a_member_login(): void
    {
        $this->get('/dompet')->assertRedirect(route('member.login'));
    }

    public function test_the_first_visit_gives_the_starting_coins_once(): void
    {
        $member = $this->member();

        $this->get('/dompet')->assertOk()->assertSee('Koin awal')->assertSee('Poro Coin');
        $this->get('/dompet')->assertOk();

        $this->assertSame(1000, $member->fresh()->coins);
        $this->assertSame(1, CoinTransaction::where('type', 'start')->count());
    }

    public function test_approving_a_member_gives_the_starting_coins(): void
    {
        $this->actingAs(Admin::create(['username' => 'boss', 'password' => 'some-long-password']), 'admin');
        $member = Member::create(['username' => 'new_one', 'display_name' => 'New', 'password' => 'secret-pass-1']);

        $this->post("/admin/anggota/{$member->id}/setujui");

        $this->assertSame(1000, $member->fresh()->coins);
    }

    public function test_the_daily_bonus_is_claimed_once_a_day_and_grows_with_the_streak(): void
    {
        $member = $this->member();

        $this->post('/dompet/harian')->assertRedirect(route('member.wallet'));
        $this->post('/dompet/harian');
        $this->assertSame(1050, $member->fresh()->coins);

        $this->travel(1)->days();
        $this->post('/dompet/harian');
        $this->assertSame(1050 + 60, $member->fresh()->coins);

        $this->travel(1)->days();
        $this->post('/dompet/harian');
        $this->assertSame(1050 + 60 + 70, $member->fresh()->coins);
        $this->assertSame(3, app(Wallet::class)->daily($member->fresh())['streak']);
    }

    public function test_a_missed_day_resets_the_streak_and_the_bonus_stops_growing_at_day_seven(): void
    {
        $member = $this->member();

        $this->post('/dompet/harian');
        $this->travel(2)->days();
        $this->assertSame(50, app(Wallet::class)->daily($member->fresh())['amount']);

        foreach (range(1, 9) as $i) {
            $this->post('/dompet/harian');
            $this->travel(1)->days();
        }

        $this->assertSame(110, app(Wallet::class)->daily($member->fresh())['amount']);
    }

    public function test_the_day_changes_at_midnight_in_jakarta(): void
    {
        $member = $this->member();
        $this->travelTo(now('Asia/Jakarta')->setTime(23, 30));
        $this->post('/dompet/harian');

        $this->travelTo(now('Asia/Jakarta')->setTime(23, 59, 59));
        $this->post('/dompet/harian');
        $this->assertSame(1050, $member->fresh()->coins);

        $this->travel(2)->seconds();
        $this->post('/dompet/harian');
        $this->assertSame(1050 + 60, $member->fresh()->coins);
    }

    public function test_the_weekly_bonus_is_once_per_week_from_monday(): void
    {
        $member = $this->member();

        $this->post('/dompet/mingguan');
        $this->post('/dompet/mingguan');
        $this->assertSame(1300, $member->fresh()->coins);

        // Next Monday it is available again.
        $this->travelTo(now('Asia/Jakarta')->next('Monday')->setTime(9, 0));
        $this->post('/dompet/mingguan');
        $this->assertSame(1600, $member->fresh()->coins);
    }

    public function test_points_of_the_linked_player_turn_into_coins_once(): void
    {
        $player = $this->makePlayer('Dewi');
        $other = $this->makePlayer('Other');
        $member = $this->member($player->id);

        GuessPlay::create(['player_id' => $player->id, 'play_date' => '2026-12-08', 'mode' => 'skill', 'guesses' => [], 'solved' => true, 'finished' => true, 'points' => 100]);
        GuessPlay::create(['player_id' => $player->id, 'play_date' => '2026-12-09', 'mode' => 'quiz', 'guesses' => [], 'solved' => true, 'finished' => true, 'points' => 20]);
        GuessPlay::create(['player_id' => $player->id, 'play_date' => '2026-12-09', 'mode' => 'splash', 'guesses' => [], 'solved' => false, 'finished' => true, 'points' => 0]);
        GuessPlay::create(['player_id' => $other->id, 'play_date' => '2026-12-09', 'mode' => 'skill', 'guesses' => [], 'solved' => true, 'finished' => true, 'points' => 80]);

        $this->get('/dompet')->assertSee('Tukar 120 poin');

        $this->post('/dompet/poin');
        $this->post('/dompet/poin');

        $this->assertSame(1120, $member->fresh()->coins);
        $this->assertSame(2, CoinTransaction::where('type', 'points')->count());

        // A new play later can be exchanged on its own.
        GuessPlay::create(['player_id' => $player->id, 'play_date' => '2026-12-10', 'mode' => 'hints', 'guesses' => [], 'solved' => true, 'finished' => true, 'points' => 60]);
        $this->post('/dompet/poin');
        $this->assertSame(1180, $member->fresh()->coins);
    }

    public function test_an_unlinked_member_cannot_exchange_points(): void
    {
        $player = $this->makePlayer('Dewi');
        $member = $this->member();
        GuessPlay::create(['player_id' => $player->id, 'play_date' => '2026-12-09', 'mode' => 'skill', 'guesses' => [], 'solved' => true, 'finished' => true, 'points' => 100]);

        $this->get('/dompet')->assertSee('Bisa setelah admin menautkan');
        $this->post('/dompet/poin');

        $this->assertSame(1000, $member->fresh()->coins);
    }

    public function test_the_emergency_fund_only_works_when_nearly_broke_and_once_a_week(): void
    {
        $member = $this->member();
        $this->get('/dompet');

        $this->post('/dompet/darurat');
        $this->assertSame(1000, $member->fresh()->coins);

        $member->forceFill(['coins' => 12])->save();
        $this->get('/dompet')->assertSee('Dana darurat tersedia');

        $this->post('/dompet/darurat');
        $this->assertSame(212, $member->fresh()->coins);

        // Spent again: not claimable twice in the same week.
        $member->forceFill(['coins' => 5])->save();
        $this->post('/dompet/darurat');
        $this->assertSame(5, $member->fresh()->coins);
    }

    public function test_every_balance_change_is_in_the_ledger(): void
    {
        $member = $this->member();

        $this->post('/dompet/harian');
        $this->post('/dompet/mingguan');

        $rows = CoinTransaction::where('member_id', $member->id)->orderBy('id')->get();
        $this->assertSame([1000, 50, 300], $rows->pluck('amount')->all());
        $this->assertSame([1000, 1050, 1350], $rows->pluck('balance_after')->all());
        $this->assertSame($rows->sum('amount'), $member->fresh()->coins);
    }

    public function test_the_header_shows_the_balance_of_a_logged_in_member(): void
    {
        $member = $this->member();
        $member->forceFill(['coins' => 1240])->save();

        $this->get('/leaderboard')->assertSee('1.240');
    }
}
