<?php

namespace Tests\Feature;

use App\Models\Bet;
use App\Models\CoinTransaction;
use App\Models\Member;
use App\Models\MemberBadge;
use App\Models\Player;
use App\Services\Member\Badges;
use App\Services\Wallet\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class BadgeTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake(['*' => Http::response([], 500)]);
        $this->travelTo(Carbon::parse('2026-12-07 10:00', 'Asia/Jakarta'));
    }

    private function member(string $name, bool $linked = false): Member
    {
        $member = Member::create(['username' => $name, 'display_name' => ucfirst($name), 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => Member::APPROVED, 'player_id' => $linked ? $this->makePlayer(ucfirst($name))->id : null])->save();
        app(Wallet::class)->ensureStart($member);

        return $member->fresh();
    }

    private function wonBets(Member $member, int $count): void
    {
        $player = $member->player ?? Player::where('game_name', 'Bettor'.$member->id)->first() ?? $this->makePlayer('Bettor'.$member->id);
        $offset = Bet::where('member_id', $member->id)->count();

        for ($i = 0; $i < $count; $i++) {
            Bet::create([
                'member_id' => $member->id, 'player_id' => $player->id, 'game_id' => $offset + $i, 'match_id' => 'SG2_'.$member->id.'_'.($offset + $i), 'side' => 'win', 'stake' => 10,
                'status' => 'settled', 'outcome' => 'won', 'payout' => 20, 'game_started_at' => now(), 'closes_at' => now(), 'settled_at' => now(),
            ]);
        }
    }

    private function badge(array $panel, string $key): array
    {
        return collect($panel['items'])->firstWhere('key', $key);
    }

    public function test_a_badge_is_awarded_once_when_its_target_is_reached(): void
    {
        $member = $this->member('dewi');
        $this->wonBets($member, 9);

        $panel = app(Badges::class)->sync($member);
        $this->assertFalse($this->badge($panel, 'bet_wins')['got']);
        $this->assertSame(9, $this->badge($panel, 'bet_wins')['progress']);
        $this->assertSame([], $panel['fresh']);

        $this->wonBets($member, 1);
        $panel = app(Badges::class)->sync($member);
        $this->assertTrue($this->badge($panel, 'bet_wins')['got']);
        $this->assertCount(1, $panel['fresh']);

        $again = app(Badges::class)->sync($member);
        $this->assertSame([], $again['fresh']);
        $this->assertSame(1, MemberBadge::where('member_id', $member->id)->count());
    }

    public function test_a_badge_stays_when_the_number_drops_later(): void
    {
        $member = $this->member('dewi');
        $this->wonBets($member, 10);
        app(Badges::class)->sync($member);

        Bet::where('member_id', $member->id)->delete();

        $this->assertTrue($this->badge(app(Badges::class)->sync($member), 'bet_wins')['got']);
    }

    public function test_the_longest_daily_bonus_run_counts_even_when_it_is_over(): void
    {
        $member = $this->member('dewi');

        foreach (['2026-11-01', '2026-11-02', '2026-11-03', '2026-11-04', '2026-11-05', '2026-11-06', '2026-11-07', '2026-11-20'] as $day) {
            CoinTransaction::create(['member_id' => $member->id, 'amount' => 50, 'balance_after' => 1050, 'type' => 'daily', 'label' => 'Bonus', 'ref' => 'daily:'.$day, 'created_at' => now()]);
        }

        $this->assertTrue($this->badge(app(Badges::class)->sync($member), 'streak')['got']);
    }

    public function test_a_gap_breaks_the_run(): void
    {
        $member = $this->member('dewi');

        foreach (['2026-11-01', '2026-11-02', '2026-11-03', '2026-11-05', '2026-11-06', '2026-11-07', '2026-11-08'] as $day) {
            CoinTransaction::create(['member_id' => $member->id, 'amount' => 50, 'balance_after' => 1050, 'type' => 'daily', 'label' => 'Bonus', 'ref' => 'daily:'.$day, 'created_at' => now()]);
        }

        $item = $this->badge(app(Badges::class)->sync($member), 'streak');
        $this->assertFalse($item['got']);
        $this->assertSame(4, $item['progress']);
    }

    public function test_games_come_from_the_linked_player_and_an_unlinked_member_has_none(): void
    {
        $linked = $this->member('dewi', true);
        $this->addGame($linked->player);
        $this->addGame($linked->player);

        $this->assertSame(2, $this->badge(app(Badges::class)->sync($linked), 'veteran')['progress']);
        $this->assertSame(0, $this->badge(app(Badges::class)->sync($this->member('tamu')), 'veteran')['progress']);
    }

    public function test_the_dashboard_shows_the_badges_and_the_banner_only_once(): void
    {
        $member = $this->member('dewi');
        $this->wonBets($member, 10);

        $this->actingAs($member, 'member')->get('/akun')->assertOk()->assertSee('Lencana baru: Penaruh Jitu')->assertSee('1 dari 8');
        $this->actingAs($member, 'member')->get('/akun')->assertOk()->assertDontSee('Lencana baru')->assertSee('Penaruh Jitu')->assertSee('1 dari 8');
    }

    public function test_the_counts_for_the_prediction_board(): void
    {
        $member = $this->member('dewi');
        $this->wonBets($member, 10);
        app(Badges::class)->sync($member);

        $this->assertSame([$member->id => 1], app(Badges::class)->counts([$member->id, 9999]));
    }
}
