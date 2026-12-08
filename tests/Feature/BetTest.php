<?php

namespace Tests\Feature;

use App\Models\Bet;
use App\Models\GameMatch;
use App\Models\LiveGame;
use App\Models\Member;
use App\Models\Player;
use App\Services\Betting\Bets;
use App\Services\Betting\Odds;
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

    /** Gives the friend a recent record, which the odds are made from. */
    private function record(Player $friend, int $wins, int $losses): void
    {
        foreach (range(1, $wins + $losses) as $i) {
            $this->addGame($friend, ['win' => $i <= $wins], startedAt: now()->subDays($i));
        }
    }

    public function test_odds_follow_the_recent_winrate_within_their_limits(): void
    {
        $this->assertSame(1.9, Odds::price(0.5));
        $this->assertSame(1.2, Odds::price(0.9));
        $this->assertSame(4.0, Odds::price(0.1));

        // 13 wins in 20: (13 + 5) / 30 = 60%.
        $friend = $this->makePlayer('Budi');
        $this->record($friend, 13, 7);
        $chance = app(Odds::class)->chance([$friend->id]);

        $this->assertEqualsWithDelta(0.6, $chance, 0.0001);
        $this->assertSame([1.58, 2.38], [Odds::price($chance), Odds::price(1 - $chance)]);
        // A friend without games is a coin flip; against Budi the other side is the underdog.
        $new = $this->makePlayer('Baru');
        $this->assertEqualsWithDelta(0.5, app(Odds::class)->chance([$new->id]), 0.0001);
        $this->assertGreaterThan(0.5, app(Odds::class)->chance([$friend->id], [$new->id]));
    }

    public function test_the_odds_are_locked_when_the_bet_is_placed(): void
    {
        $friend = $this->makePlayer('Budi');
        $this->record($friend, 13, 7);
        $live = $this->live($friend);
        $member = $this->member();

        $this->bet($member, $live, 'lose', 100);
        $this->assertSame(2.38, Bet::first()->odds);

        $this->travel(7)->minutes();
        $this->finish($friend, win: false);
        app(Bets::class)->settle();

        $this->assertSame(238, Bet::first()->payout);
        $this->assertSame(1138, $member->fresh()->coins);
    }

    public function test_friends_in_the_same_game_share_one_market(): void
    {
        $ridho = $this->makePlayer('Ridho');
        $viktor = $this->makePlayer('Viktor');
        $team = [['puuid' => $ridho->puuid, 'team_id' => 100, 'champion_id' => 1, 'riot_id' => 'Teman#SG2', 'spells' => [], 'perks' => []], ['puuid' => $viktor->puuid, 'team_id' => 100, 'champion_id' => 1, 'riot_id' => 'Teman#SG2', 'spells' => [], 'perks' => []]];
        $first = $this->live($ridho, participants: $team);
        $second = $this->live($viktor, participants: $team);

        $this->bet($this->member('satu'), $first, 'win', 300)->assertSessionHas('bet_status');
        $this->bet($this->member('dua'), $second, 'lose', 100)->assertSessionHas('bet_status');

        // Both bets sit in one pool, stored against the same friend.
        $this->assertSame([$ridho->id, $ridho->id], Bet::orderBy('id')->pluck('player_id')->all());

        $games = app(Bets::class)->panel(null)['games'];
        $this->assertCount(1, $games);
        $this->assertSame([300, 100], [$games[0]['win'], $games[0]['lose']]);

        $this->actingAs($this->member('tiga'), 'member')->get('/live')->assertOk()
            ->assertSeeInOrder(['Ridho', 'Viktor', 'Tebak MENANG']);
    }

    public function test_friends_on_opposite_teams_share_one_market_with_mirrored_sides(): void
    {
        $ridho = $this->makePlayer('Ridho');
        $viktor = $this->makePlayer('Viktor');
        $teams = [['puuid' => $ridho->puuid, 'team_id' => 100, 'champion_id' => 1, 'riot_id' => 'Teman#SG2', 'spells' => [], 'perks' => []], ['puuid' => $viktor->puuid, 'team_id' => 200, 'champion_id' => 1, 'riot_id' => 'Teman#SG2', 'spells' => [], 'perks' => []]];
        $this->live($ridho, participants: $teams);
        $other = $this->live($viktor, participants: $teams);

        // "Viktor wins" is the same as "Ridho loses".
        $this->bet($this->member('satu'), $other, 'win', 200)->assertSessionHas('bet_status');

        $this->assertSame([$ridho->id, 'lose'], [Bet::first()->player_id, Bet::first()->side]);

        $games = app(Bets::class)->panel(null)['games'];
        $this->assertCount(1, $games);
        $this->assertSame(200, $games[0]['lose']);

        $this->actingAs($this->member('dua'), 'member')->get('/live')->assertOk()
            ->assertSee('Tebak Ridho MENANG')->assertSee('Tebak Viktor MENANG');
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

    public function test_aram_mayhem_takes_no_bets_and_is_not_offered(): void
    {
        $live = $this->live($this->makePlayer('Budi'));
        $live->update(['queue_id' => 2400]);
        $member = $this->member();

        $this->bet($member, $live, 'win', 100)->assertSessionHasErrors('stake');

        $this->assertSame(0, Bet::count());
        $this->assertSame([], app(Bets::class)->panel($member)['games']);
    }

    public function test_betting_needs_a_member_login(): void
    {
        $live = $this->live($this->makePlayer('Budi'));

        $this->post('/taruhan', ['live_game' => $live->id, 'side' => 'win', 'stake' => 100])->assertRedirect(route('member.login'));
    }

    public function test_a_lone_bettor_plays_the_system_with_the_whole_stake_and_no_limit(): void
    {
        $friend = $this->makePlayer('Budi');
        $live = $this->live($friend);
        $member = $this->member(coins: 90000);

        $this->bet($member, $live, 'win', 90000)->assertSessionHasNoErrors();
        $this->travel(7)->minutes();
        app(Bets::class)->lockDue();

        $bet = Bet::first();
        $this->assertSame(Bet::LOCKED, $bet->status);
        $this->assertSame(90000, $bet->matched);
        $this->assertSame(0, $member->fresh()->coins);
    }

    public function test_a_won_bet_pays_stake_times_odds_once(): void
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
        $this->assertSame(1900, $bet->payout);
        $this->assertSame(2400, $member->fresh()->coins);

        $this->artisan('bets:settle');
        $this->assertSame(2400, $member->fresh()->coins);
    }

    public function test_a_lost_bet_loses_the_stake(): void
    {
        $friend = $this->makePlayer('Budi');
        $live = $this->live($friend);
        $member = $this->member(coins: 1500);
        $this->bet($member, $live, 'win', 1000);
        $this->travel(7)->minutes();

        $this->finish($friend, win: false);
        app(Bets::class)->settle();

        $this->assertSame('lost', Bet::first()->outcome);
        $this->assertSame(500, $member->fresh()->coins);
    }

    public function test_one_side_does_not_change_what_the_other_side_gets(): void
    {
        $friend = $this->makePlayer('Budi');
        $live = $this->live($friend);
        $dewi = $this->member('dewi', coins: 3000);
        $siti = $this->member('siti', coins: 1000);
        $this->bet($dewi, $live, 'win', 3000);
        $this->bet($siti, $live, 'lose', 100);
        $this->travel(7)->minutes();

        $this->finish($friend, win: false);
        app(Bets::class)->settle();

        // Siti gets 1.9x of 100, not Dewi's 3000.
        $this->assertSame(1090, $siti->fresh()->coins);
        $this->assertSame(0, $dewi->fresh()->coins);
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

    public function test_the_popup_explains_odds_and_rules_even_without_running_games(): void
    {
        $this->actingAs($this->member(), 'member');

        $this->get('/live')->assertOk()
            ->assertSee('Cara main')
            ->assertSee('Apa itu odds?')
            ->assertSee('1,90x')
            ->assertSee('Odds paling kecil 1,20x, paling besar 4,00x')
            ->assertSee('menit ke-<b>8</b>', false)
            ->assertSee('menang <b>+300</b>, kalah <b>+100</b>', false);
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

        $this->assertSame([['name' => 'Dewi', 'net' => 90, 'me' => true]], $ranking);
    }
}
