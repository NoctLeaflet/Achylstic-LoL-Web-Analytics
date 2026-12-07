<?php

namespace Tests\Feature;

use App\Models\CoinTransaction;
use App\Models\Member;
use App\Models\MissionClaim;
use App\Services\Missions\Missions;
use App\Services\Wallet\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class MissionTest extends TestCase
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
        // Monday 7 Dec 2026, mid-morning.
        $this->travelTo(Carbon::parse('2026-12-07 10:00', self::TZ));

        // A small pool so every mission is picked and the tests do not depend on the rotation.
        config([
            'missions.per_day' => 3,
            'missions.per_week' => 3,
            'missions.daily' => [
                'daily_bonus' => ['icon' => '🔥', 'title' => 'Ambil bonus harian', 'metric' => 'daily_bonus', 'target' => 1, 'reward' => 20],
                'win_game' => ['icon' => '🏆', 'title' => 'Menang 1 game', 'metric' => 'wins', 'target' => 1, 'reward' => 60, 'needs_player' => true],
            ],
            'missions.weekly' => [
                'play_2' => ['icon' => '🎮', 'title' => 'Main 2 game', 'metric' => 'games', 'target' => 2, 'reward' => 150, 'needs_player' => true],
            ],
            'missions.chest' => ['daily' => 50, 'weekly' => 200],
            // The weekly event has its own test (EventTest); here no event runs.
            'events.events' => [],
        ]);
    }

    private function member(string $name, bool $linked = false): Member
    {
        $member = Member::create(['username' => $name, 'display_name' => ucfirst($name), 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => Member::APPROVED, 'player_id' => $linked ? $this->makePlayer(ucfirst($name))->id : null])->save();
        app(Wallet::class)->ensureStart($member);

        return $member->fresh();
    }

    private function claim(Member $member, string $scope, string $mission)
    {
        return $this->actingAs($member, 'member')->from('/akun')->post('/misi/klaim', ['scope' => $scope, 'mission' => $mission]);
    }

    public function test_game_missions_are_left_out_for_a_member_without_a_linked_player(): void
    {
        $panel = app(Missions::class)->panel($this->member('tamu'));

        $this->assertSame(['daily_bonus'], array_column($panel['daily']['missions'], 'key'));
        $this->assertSame([], $panel['weekly']['missions']);
    }

    public function test_a_reward_cannot_be_claimed_before_the_mission_is_done(): void
    {
        $member = $this->member('dewi', true);

        $this->claim($member, 'daily', 'win_game')->assertSessionHasErrors('mission');
        $this->assertSame(0, MissionClaim::count());
    }

    public function test_a_finished_mission_pays_once(): void
    {
        $member = $this->member('dewi', true);
        $coins = $member->coins;
        $this->addGame($member->player, ['win' => true], startedAt: now()->utc());

        $this->claim($member, 'daily', 'win_game')->assertSessionHas('mission_status')->assertSessionHasNoErrors();
        $this->assertSame($coins + 60, $member->fresh()->coins);

        $this->claim($member, 'daily', 'win_game')->assertSessionHasErrors('mission');
        $this->assertSame($coins + 60, $member->fresh()->coins);
        $this->assertSame(1, CoinTransaction::where(['member_id' => $member->id, 'type' => 'mission'])->count());
    }

    public function test_a_lost_game_does_not_count_as_a_win_but_counts_as_played(): void
    {
        $member = $this->member('dewi', true);
        $this->addGame($member->player, ['win' => false], startedAt: now()->utc());

        $panel = app(Missions::class)->panel($member);

        $this->assertSame(0, collect($panel['daily']['missions'])->firstWhere('key', 'win_game')['progress']);
        $this->assertSame(1, $panel['weekly']['missions'][0]['progress']);
    }

    public function test_a_remake_or_an_unlisted_queue_is_not_counted(): void
    {
        $member = $this->member('dewi', true);
        $this->addGame($member->player, ['win' => true], duration: 200, startedAt: now()->utc());
        $this->addGame($member->player, ['win' => true], queueId: 450, startedAt: now()->utc());

        $this->assertSame(0, app(Missions::class)->panel($member)['weekly']['missions'][0]['progress']);
    }

    public function test_the_chest_opens_when_every_mission_of_the_day_is_done(): void
    {
        $member = $this->member('dewi', true);
        $this->addGame($member->player, ['win' => true], startedAt: now()->utc());

        $this->claim($member, 'daily', 'chest')->assertSessionHasErrors('mission');

        app(Wallet::class)->claimDaily($member);
        $coins = $member->fresh()->coins;
        $this->claim($member, 'daily', 'chest')->assertSessionHasNoErrors();
        $this->assertSame($coins + 50, $member->fresh()->coins);
        $this->claim($member, 'daily', 'chest')->assertSessionHasErrors('mission');
    }

    public function test_a_new_day_brings_fresh_progress_and_the_old_reward_is_lost(): void
    {
        $member = $this->member('dewi', true);
        $this->addGame($member->player, ['win' => true], startedAt: now()->utc());

        $this->travelTo(Carbon::parse('2026-12-08 00:05', self::TZ));

        $this->claim($member, 'daily', 'win_game')->assertSessionHasErrors('mission');
        // The game still counts for the week.
        $this->assertSame(1, app(Missions::class)->panel($member)['weekly']['missions'][0]['progress']);
    }

    public function test_the_week_runs_from_monday_to_sunday(): void
    {
        $member = $this->member('dewi', true);
        $this->addGame($member->player, startedAt: Carbon::parse('2026-12-06 22:00', self::TZ)->utc());
        $this->addGame($member->player, startedAt: Carbon::parse('2026-12-07 08:00', self::TZ)->utc());

        $this->assertSame(1, app(Missions::class)->panel($member)['weekly']['missions'][0]['progress']);
    }

    public function test_the_daily_bonus_counts_and_the_dashboard_shows_the_badge(): void
    {
        $member = $this->member('dewi');
        app(Wallet::class)->claimDaily($member);

        $this->actingAs($member, 'member')->get('/akun')->assertOk()->assertSee('Misi hari ini')->assertSee('Klaim +20');
    }

    public function test_guests_are_sent_to_the_member_login_and_bad_input_is_refused(): void
    {
        $this->post('/misi/klaim', ['scope' => 'daily', 'mission' => 'win_game'])->assertRedirect(route('member.login'));

        $member = $this->member('dewi');
        $this->actingAs($member, 'member')->post('/misi/klaim', ['scope' => 'yearly', 'mission' => 'x'])->assertSessionHasErrors('scope');
        $this->claim($member, 'daily', 'nope')->assertSessionHasErrors('mission');
    }
}
