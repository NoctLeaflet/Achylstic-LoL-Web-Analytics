<?php

namespace Tests\Feature;

use App\Models\Bet;
use App\Models\GameMatch;
use App\Models\LiveGame;
use App\Models\Member;
use App\Models\Player;
use App\Services\Betting\Bets;
use App\Services\Wallet\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class BetTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    private int $gameId = 555;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake(['*' => Http::response([], 500)]);
    }

    private function member(string $name = 'raka_mid', ?Player $linked = null, int $coins = 1000): Member
    {
        $member = Member::create(['username' => $name, 'display_name' => ucfirst($name), 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => Member::APPROVED, 'player_id' => $linked?->id])->save();
        app(Wallet::class)->ensureStart($member);
        $member->forceFill(['coins' => $coins])->save();

        return $member;
    }

    /** A friend who is in a game right now, started $minutes ago. */
    private function live(Player $friend, int $minutes = 2, array $participants = []): LiveGame
    {
        return LiveGame::create([
            'player_id' => $friend->id, 'game_id' => $this->gameId, 'queue_id' => 420, 'champion_id' => 103,
            'participants' => $participants, 'bans' => [], 'started_at' => now()->subMinutes($minutes),
            'last_seen_at' => now(), 'announced_at' => now(),
        ]);
    }

    private function bet(Member $member, LiveGame $live, string $side, int $stake)
    {
        return $this->actingAs($member, 'member')->post('/taruhan', ['live_game' => $live->id, 'side' => $side, 'stake' => $stake]);
    }

    /** Stores the finished match of the game, in which $friend won or lost. */
    private function finish(Player $friend, bool $win, int $duration = 1800): GameMatch
    {
        $match = $this->addGame($friend, ['win' => $win], $duration);
        $match->update(['match_id' => 'SG2_'.$this->gameId]);

        return $match;
    }

    public function test_the_pairing_arithmetic(): void
    {
        // Nobody on the other side: the system plays opponent up to the cover, the rest is unmatched.
        $this->assertSame(['matched' => 500, 'system' => 500, 'win_ratio' => 0.5, 'lose_ratio' => 0.0], Bets::match(1000, 0, 500));
        // Both sides, the lighter one is topped up by the system.
        $pairing = Bets::match(1200, 480, 500);
        $this->assertSame(980, $pairing['matched']);
        $this->assertSame(500, $pairing['system']);
        $this->assertEqualsWithDelta(980 / 1200, $pairing['win_ratio'], 0.0001);
        $this->assertSame(1.0, $pairing['lose_ratio']);
        // Equal sides need no system; a small lone bet is fully covered.
        $this->assertSame(0, Bets::match(300, 300, 500)['system']);
        $this->assertSame(1.0, Bets::match(100, 0, 500)['win_ratio']);
        $this->assertSame(0, Bets::match(0, 0, 500)['matched']);
    }

    public function test_placing_a_bet_takes_the_stake_and_records_the_ledger(): void
    {
        $friend = $this->makePlayer('Budi');
        $live = $this->live($friend);
        $member = $this->member();

        $this->bet($member, $live, 'win', 300)->assertRedirect(route('live'))->assertSessionHas('bet_status');

        $bet = Bet::first();
        $this->assertSame('SG2_555', $bet->match_id);
        $this->assertSame(300, $bet->stake);
        $this->assertSame(Bet::OPEN, $bet->status);
        $this->assertSame(700, $member->fresh()->coins);
        $this->assertDatabaseHas('coin_transactions', ['member_id' => $member->id, 'type' => 'bet', 'amount' => -300]);
    }

    public function test_a_bet_is_refused_when_closed_too_small_too_big_or_repeated(): void
    {
        $friend = $this->makePlayer('Budi');
        $member = $this->member(coins: 400);

        // Past the 8th minute.
        $late = $this->live($friend, minutes: 9);
        $this->bet($member, $late, 'win', 100)->assertSessionHasErrors('stake');
        $late->delete();

        $live = $this->live($friend, minutes: 2);
        $this->bet($member, $live, 'win', 10)->assertSessionHasErrors('stake');
        $this->bet($member, $live, 'win', 401)->assertSessionHasErrors('stake');
        $this->assertSame(0, Bet::count());

        $this->bet($member, $live, 'win', 400)->assertSessionHasNoErrors();
        $this->bet($member, $live, 'lose', 50)->assertSessionHasErrors('stake');
        $this->assertSame(1, Bet::count());
        $this->assertSame(0, $member->fresh()->coins);
    }

    public function test_betting_needs_a_member_login(): void
    {
        $live = $this->live($this->makePlayer('Budi'));

        $this->post('/taruhan', ['live_game' => $live->id, 'side' => 'win', 'stake' => 100])->assertRedirect(route('member.login'));
    }

    public function test_a_lone_bettor_is_matched_by_the_system_and_the_rest_comes_back(): void
    {
        $friend = $this->makePlayer('Budi');
        $live = $this->live($friend);
        $member = $this->member(coins: 1500);

        $this->bet($member, $live, 'win', 1000);
        $this->assertSame(500, $member->fresh()->coins);

        $this->travel(7)->minutes();
        app(Bets::class)->lockDue();

        $bet = Bet::first();
        $this->assertSame(Bet::LOCKED, $bet->status);
        $this->assertSame(500, $bet->matched);
        $this->assertSame(1000, $member->fresh()->coins);

        // Locking twice changes nothing.
        app(Bets::class)->lockDue();
        $this->assertSame(1000, $member->fresh()->coins);
    }

    public function test_a_won_bet_pays_twice_the_matched_part(): void
    {
        $friend = $this->makePlayer('Budi');
        $live = $this->live($friend);
        $member = $this->member(coins: 1500);
        $this->bet($member, $live, 'win', 1000);
        $this->travel(7)->minutes();

        $this->finish($friend, win: true);
        $this->artisan('bets:settle')->assertSuccessful();

        $bet = Bet::first();
        $this->assertSame('won', $bet->outcome);
        $this->assertSame(1000, $bet->payout);
        // 1500 - 1000 stake + 500 unmatched back + 1000 payout = 2000: a profit of 500.
        $this->assertSame(2000, $member->fresh()->coins);

        $this->artisan('bets:settle');
        $this->assertSame(2000, $member->fresh()->coins);
    }

    public function test_a_lost_bet_keeps_only_the_unmatched_part(): void
    {
        $friend = $this->makePlayer('Budi');
        $live = $this->live($friend);
        $member = $this->member(coins: 1500);
        $this->bet($member, $live, 'win', 1000);
        $this->travel(7)->minutes();

        $this->finish($friend, win: false);
        app(Bets::class)->settle();

        $this->assertSame('lost', Bet::first()->outcome);
        $this->assertSame(1000, $member->fresh()->coins);
    }

    public function test_two_sides_are_paired_and_the_winner_side_is_paid_by_the_loser_side(): void
    {
        $friend = $this->makePlayer('Budi');
        $live = $this->live($friend);
        $dewi = $this->member('dewi', coins: 1000);
        $siti = $this->member('siti', coins: 1000);
        $this->bet($dewi, $live, 'win', 800);
        $this->bet($siti, $live, 'lose', 300);
        $this->travel(7)->minutes();

        $this->finish($friend, win: true);
        app(Bets::class)->settle();

        // lose side 300 + system 500 = 800 matched on both sides.
        $this->assertSame(1000 + 800, $dewi->fresh()->coins);
        $this->assertSame(700, $siti->fresh()->coins);
    }

    public function test_a_remake_and_a_missing_match_refund_the_matched_part(): void
    {
        $friend = $this->makePlayer('Budi');
        $live = $this->live($friend);
        $member = $this->member();
        $this->bet($member, $live, 'win', 200);
        $this->travel(7)->minutes();
        app(Bets::class)->lockDue();

        // The match is not stored yet: the bet waits.
        app(Bets::class)->settle();
        $this->assertSame(Bet::LOCKED, Bet::first()->status);
        $this->assertSame(800, $member->fresh()->coins);

        // A day later it is refunded.
        $this->travel(25)->hours();
        app(Bets::class)->settle();
        $this->assertSame('refunded', Bet::first()->outcome);
        $this->assertSame(1000, $member->fresh()->coins);

        // A remake is refunded as well.
        $this->gameId = 556;
        $live->delete();
        $live2 = $this->live($friend);
        $other = $this->member('other');
        $this->bet($other, $live2, 'lose', 200);
        $this->travel(7)->minutes();
        $this->finish($friend, win: false, duration: 200);
        app(Bets::class)->settle();
        $this->assertSame('refunded', Bet::where('member_id', $other->id)->first()->outcome);
        $this->assertSame(1000, $other->fresh()->coins);
    }

    public function test_a_linked_member_cannot_bet_against_their_own_team(): void
    {
        $budi = $this->makePlayer('Budi');
        $raka = $this->makePlayer('Raka');
        $enemy = $this->makePlayer('Enemy');
        $participants = [
            ['puuid' => $budi->puuid, 'team_id' => 100],
            ['puuid' => $raka->puuid, 'team_id' => 100],
            ['puuid' => $enemy->puuid, 'team_id' => 200],
        ];
        $live = $this->live($budi, participants: $participants);
        $member = $this->member('rakamember', $raka);

        // Same team as the friend: "lose" would be betting against myself.
        $this->bet($member, $live, 'lose', 100)->assertSessionHasErrors('stake');
        $this->assertSame(0, Bet::count());

        // The friend's enemy is in my team? Here Raka is on the friend's team, so "win" is fine.
        $this->bet($member, $live, 'win', 100)->assertSessionHasNoErrors();

        // Another member linked to the enemy team may not bet on the friend winning.
        $live->update(['participants' => $participants]);
        $other = $this->member('enemymember', $enemy);
        $this->bet($other, $live, 'win', 100)->assertSessionHasErrors('stake');
        $this->bet($other, $live, 'lose', 100)->assertSessionHasNoErrors();
    }

    public function test_a_member_linked_to_the_friend_can_bet_on_winning_but_not_on_losing(): void
    {
        $budi = $this->makePlayer('Budi');
        $live = $this->live($budi);
        $member = $this->member('budimember', $budi);

        $this->bet($member, $live, 'lose', 100)->assertSessionHasErrors('stake');
        $this->bet($member, $live, 'win', 100)->assertSessionHasNoErrors();
    }

    public function test_the_live_page_shows_the_button_and_the_popup(): void
    {
        $friend = $this->makePlayer('Budi');
        $live = $this->live($friend);
        $member = $this->member();

        $this->get('/live')->assertOk()->assertSee('Masuk untuk bertaruh');

        $this->actingAs($member, 'member');
        $this->get('/live')->assertOk()->assertSee('Taruhan teman')->assertSee('Tebak MENANG')->assertSee('game dibuka');

        $this->bet($member, $live, 'win', 100);
        $this->get('/live')->assertSee('Taruhanmu: Budi menang');
    }

    public function test_the_button_is_grey_without_running_games(): void
    {
        $this->actingAs($this->member(), 'member');

        $this->get('/live')->assertOk()->assertSee('Belum ada game untuk ditebak');
    }

    public function test_the_weekly_ranking_counts_settled_bets(): void
    {
        $friend = $this->makePlayer('Budi');
        $live = $this->live($friend);
        $dewi = $this->member('dewi');
        $this->bet($dewi, $live, 'win', 100);
        $this->travel(7)->minutes();
        $this->finish($friend, win: true);
        app(Bets::class)->settle();

        $ranking = app(Bets::class)->ranking($dewi);

        $this->assertSame([['name' => 'Dewi', 'net' => 100, 'me' => true]], $ranking);
    }
}
