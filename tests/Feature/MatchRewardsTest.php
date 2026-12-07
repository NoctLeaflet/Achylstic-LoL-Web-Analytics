<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Services\Wallet\MatchRewards;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class MatchRewardsTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    private function member(?int $playerId, string $status = Member::APPROVED, string $username = 'raka'): Member
    {
        $member = Member::create(['username' => $username, 'display_name' => 'Raka', 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => $status, 'player_id' => $playerId, 'coins' => 0])->save();

        return $member;
    }

    public function test_a_win_pays_play_plus_win_and_a_loss_pays_play_plus_loss_once(): void
    {
        $player = $this->makePlayer('Dewi');
        $member = $this->member($player->id);
        $this->addGame($player, ['win' => true], startedAt: now()->subHour());
        $this->addGame($player, ['win' => false], startedAt: now()->subHours(2));

        $this->assertSame(2, app(MatchRewards::class)->settle());
        $this->assertSame(300 + 100, $member->fresh()->coins);

        // Running again pays nothing more.
        $this->assertSame(0, app(MatchRewards::class)->settle());
        $this->assertSame(400, $member->fresh()->coins);
        $this->assertDatabaseHas('coin_transactions', ['member_id' => $member->id, 'type' => 'match', 'amount' => 300]);
    }

    public function test_old_games_remakes_and_unapproved_members_get_nothing(): void
    {
        $player = $this->makePlayer('Dewi');
        $other = $this->makePlayer('Bima');
        $member = $this->member($player->id);
        $waiting = $this->member($other->id, Member::WAITING, 'wait');

        $this->addGame($player, ['win' => true], startedAt: now()->subDays(3));
        $this->addGame($player, ['win' => true], duration: 200, startedAt: now()->subHour());
        $this->addGame($other, ['win' => true], startedAt: now()->subHour());

        $this->assertSame(0, app(MatchRewards::class)->settle());
        $this->assertSame(0, $member->fresh()->coins);
        $this->assertSame(0, $waiting->fresh()->coins);
    }

    public function test_extra_accounts_pay_too(): void
    {
        $main = $this->makePlayer('Main');
        $smurf = $this->makePlayer('Smurf');
        $member = $this->member($main->id);
        $smurf->forceFill(['owner_member_id' => $member->id])->save();
        $this->addGame($smurf, ['win' => false], startedAt: now()->subHour());

        $this->artisan('coins:match-rewards')->assertSuccessful();
        $this->assertSame(100, $member->fresh()->coins);
    }
}
