<?php

namespace Tests\Feature;

use App\Models\Bet;
use App\Models\Member;
use App\Services\Missions\Missions;
use App\Services\Wallet\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class EventTest extends TestCase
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
        $this->travelTo(Carbon::parse('2026-12-07 10:00', self::TZ));

        config([
            'missions.per_day' => 3,
            'missions.daily' => [
                'win_game' => ['icon' => '🏆', 'title' => 'Menang 1 game', 'metric' => 'wins', 'target' => 1, 'reward' => 60, 'needs_player' => true],
            ],
            'missions.weekly' => [],
            'missions.chest' => ['daily' => 50, 'weekly' => 200],
            'events.always' => [],
            'events.events' => [
                'aram' => [
                    'icon' => '🌀', 'title' => 'Minggu ARAM Mayhem', 'text' => 'Main ARAM.', 'multiplier' => 2, 'needs_player' => true,
                    'missions' => [
                        'play' => ['icon' => '🌀', 'title' => 'Mainkan 2 game ARAM / Mayhem', 'metric' => 'games', 'target' => 2, 'reward' => 120, 'queues' => [450, 2400]],
                    ],
                ],
            ],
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

    public function test_the_dashboard_shows_the_event_banner_and_tab(): void
    {
        $member = $this->member('dewi', true);

        $this->actingAs($member, 'member')->get('/akun')->assertOk()
            ->assertSee('Event minggu ini: Minggu ARAM Mayhem')->assertSee('Hadiah misi ×2')->assertSee('Mainkan 2 game ARAM / Mayhem');
    }

    public function test_the_reward_of_daily_missions_is_multiplied_but_the_chest_is_not(): void
    {
        $member = $this->member('dewi', true);
        $this->addGame($member->player, ['win' => true], startedAt: now()->utc());

        $panel = app(Missions::class)->panel($member);

        $this->assertSame(120, $panel['daily']['missions'][0]['reward']);
        $this->assertSame(50, $panel['daily']['chest']['reward']);

        $coins = $member->coins;
        $this->claim($member, 'daily', 'win_game')->assertSessionHasNoErrors();
        $this->assertSame($coins + 120, $member->fresh()->coins);
    }

    public function test_event_missions_count_aram_and_mayhem_and_pay_a_fixed_reward_once(): void
    {
        $member = $this->member('dewi', true);
        $this->addGame($member->player, queueId: 450, startedAt: now()->utc());
        $this->claim($member, 'event', 'ev:play')->assertSessionHasErrors('mission');

        $this->addGame($member->player, queueId: 2400, startedAt: now()->utc());
        $this->addGame($member->player, queueId: 420, startedAt: now()->utc()); // ranked does not count

        $event = app(Missions::class)->event($member);
        $this->assertSame(2, $event['missions'][0]['progress']);
        $this->assertSame(1, $event['ready']);

        $coins = $member->coins;
        $this->claim($member, 'event', 'ev:play')->assertSessionHasNoErrors()->assertSessionHas('mission_tab', 'event');
        $this->assertSame($coins + 120, $member->fresh()->coins);
        $this->claim($member, 'event', 'ev:play')->assertSessionHasErrors('mission');
        $this->assertSame($coins + 120, $member->fresh()->coins);
    }

    /** The real champion and lane missions of config/events.php. */
    private function usePersonalMissions(): void
    {
        // The theme of the week brings no missions of its own here.
        config(['events.always' => (require config_path('events.php'))['always'], 'events.events.aram.missions' => []]);
    }

    /** What Data Dragon would say, so the draw has champions to pick from. */
    private function knowChampions(array $names): void
    {
        Cache::put('ddragon.champion-names.16.1.1', $names);
    }

    public function test_the_champion_and_lane_missions_count_only_wins_with_that_champion_or_lane(): void
    {
        $this->usePersonalMissions();
        $member = $this->member('dewi', true);
        $this->knowChampions([62 => 'Wukong']);

        [$champion, $role] = app(Missions::class)->event($member)['missions'];
        $this->assertSame('Menangkan 2 game dengan Wukong', $champion['title']);
        $lane = $role['lane'];
        $other = $lane === 'TOP' ? 'JUNGLE' : 'TOP';

        $this->addGame($member->player, ['champion_id' => 103, 'team_position' => $other, 'win' => true], startedAt: now()->utc());
        $this->addGame($member->player, ['champion_id' => 62, 'team_position' => $lane, 'win' => false], startedAt: now()->utc());
        $this->addGame($member->player, ['champion_id' => 62, 'team_position' => $lane, 'win' => true], queueId: 450, startedAt: now()->utc()); // ARAM does not count
        $this->assertSame([0, 0], array_column(app(Missions::class)->event($member)['missions'], 'progress'));

        foreach ([62, 62, 103, 103] as $championId) {
            $this->addGame($member->player, ['champion_id' => $championId, 'team_position' => $lane, 'win' => true], startedAt: now()->utc());
        }
        $this->assertSame([2, 4], array_column(app(Missions::class)->event($member)['missions'], 'progress'));
        $this->claim($member, 'event', 'ev:role')->assertSessionHasErrors('mission');

        $this->addGame($member->player, ['champion_id' => 103, 'team_position' => $lane, 'win' => true], startedAt: now()->utc());

        $coins = $member->coins;
        $this->claim($member, 'event', 'ev:champion')->assertSessionHasNoErrors();
        $this->claim($member, 'event', 'ev:role')->assertSessionHasNoErrors();
        $this->assertSame($coins + 400, $member->fresh()->coins);
    }

    public function test_members_get_different_tasks_and_the_champion_stays_for_the_whole_week(): void
    {
        $this->usePersonalMissions();
        $this->knowChampions(array_combine(range(1, 150), array_map(fn (int $i) => "Champion {$i}", range(1, 150))));
        $dewi = $this->member('dewi', true);
        $budi = $this->member('budi', true);

        $first = app(Missions::class)->event($dewi)['missions'];
        $second = app(Missions::class)->event($budi)['missions'];
        $this->assertNotSame($first[0]['title'], $second[0]['title']);
        $this->assertNotSame($first[1]['lane'], $second[1]['lane']);

        // A new champion during the week must not swap the one asked for.
        $this->knowChampions(array_combine(range(1, 151), array_map(fn (int $i) => "Champion {$i}", range(1, 151))));
        $this->travelTo(Carbon::parse('2026-12-12 20:00', self::TZ));
        $this->assertSame($first[0]['champion_id'], app(Missions::class)->event($dewi)['missions'][0]['champion_id']);

        $this->actingAs($dewi, 'member')->get('/akun')->assertOk()->assertSee('Minggu ARAM Mayhem')->assertSee($first[0]['title'])->assertSee('Khusus untukmu');
    }

    public function test_without_champion_data_only_the_lane_mission_is_offered(): void
    {
        $this->usePersonalMissions();
        $member = $this->member('dewi', true); // Data Dragon is down

        $this->assertSame(['ev:role'], array_column(app(Missions::class)->event($member)['missions'], 'key'));
    }

    public function test_game_missions_count_the_second_account_too_and_a_shared_game_once(): void
    {
        $member = $this->member('dewi', true);
        $smurf = $this->makePlayer('Smurf');
        $smurf->update(['owner_member_id' => $member->id]);

        $this->addGame($smurf, ['win' => true], startedAt: now()->utc());
        $this->assertSame(1, app(Missions::class)->panel($member->fresh())['daily']['missions'][0]['progress']);

        // Both accounts in one match is still one game.
        config(['missions.daily' => ['play' => ['icon' => '🎮', 'title' => 'Mainkan 5 game', 'metric' => 'games', 'target' => 5, 'reward' => 10, 'needs_player' => true]]]);
        $this->addTeamGame([$member->player, $smurf], [], true, startedAt: now()->utc());
        $this->assertSame(2, app(Missions::class)->panel($member->fresh())['daily']['missions'][0]['progress']);
    }

    public function test_the_champion_and_lane_missions_stay_while_the_theme_rotates(): void
    {
        config(['events' => require config_path('events.php')]);
        $this->knowChampions([62 => 'Wukong']);
        $member = $this->member('dewi', true);

        $thisWeek = app(Missions::class)->event($member);
        $this->travelTo(Carbon::parse('2026-12-14 10:00', self::TZ));
        $nextWeek = app(Missions::class)->event($member);

        $this->assertSame('Minggu Tebak', $thisWeek['title']);
        $this->assertSame('Minggu Penaruh', $nextWeek['title']);
        $this->assertSame(['ev:champion', 'ev:role', 'ev:days', 'ev:quiz'], array_column($thisWeek['missions'], 'key'));
        $this->assertSame(['ev:champion', 'ev:role', 'ev:bet', 'ev:win'], array_column($nextWeek['missions'], 'key'));
        // A new week brings a new lane.
        $this->assertNotSame($thisWeek['missions'][1]['lane'], $nextWeek['missions'][1]['lane']);
    }

    public function test_an_unknown_event_mission_is_refused(): void
    {
        $member = $this->member('dewi', true);

        $this->claim($member, 'event', 'ev:nope')->assertSessionHasErrors('mission');
    }

    public function test_a_game_event_needs_a_linked_player_but_the_multiplier_still_applies(): void
    {
        $member = $this->member('tamu');

        $event = app(Missions::class)->event($member);

        $this->assertSame([], $event['missions']);
        $this->assertTrue($event['needs_link']);
        $this->actingAs($member, 'member')->get('/akun')->assertOk()->assertSee('Minggu ARAM Mayhem');
    }

    public function test_an_event_without_game_missions_works_for_an_unlinked_member(): void
    {
        config(['events.events' => ['bets' => [
            'icon' => '🎯', 'title' => 'Minggu Penaruh', 'text' => 'Taruhan.', 'multiplier' => 2, 'needs_player' => false,
            'missions' => ['win' => ['icon' => '💰', 'title' => 'Menangkan 1 taruhan', 'metric' => 'bet_wins', 'target' => 1, 'reward' => 200]],
        ]]]);
        $member = $this->member('tamu');
        $player = $this->makePlayer('Target');
        Bet::create(['member_id' => $member->id, 'player_id' => $player->id, 'game_id' => 1, 'match_id' => 'SG2_1', 'side' => 'win', 'stake' => 10, 'status' => 'settled', 'outcome' => 'won', 'payout' => 20, 'game_started_at' => now(), 'closes_at' => now(), 'settled_at' => now()]);

        $this->claim($member, 'event', 'ev:win')->assertSessionHasNoErrors();
        $this->assertSame(1200, $member->fresh()->coins);
    }

    public function test_events_rotate_week_by_week_and_announce_the_next_one(): void
    {
        config(['events.events' => [
            'a' => ['icon' => '🅰️', 'title' => 'Event A', 'text' => '', 'multiplier' => 2, 'needs_player' => false, 'missions' => []],
            'b' => ['icon' => '🅱️', 'title' => 'Event B', 'text' => '', 'multiplier' => 2, 'needs_player' => false, 'missions' => []],
        ]]);
        $member = $this->member('dewi');

        $this_week = app(Missions::class)->event($member);
        $this->travelTo(Carbon::parse('2026-12-14 10:00', self::TZ));
        $next_week = app(Missions::class)->event($member);

        $this->assertNotSame($this_week['key'], $next_week['key']);
        $this->assertStringContainsString($next_week['title'], $this_week['next']);
        $this->assertStringContainsString($this_week['title'], $next_week['next']);
    }

    public function test_without_events_there_is_no_banner_and_no_multiplier(): void
    {
        config(['events.events' => []]);
        $member = $this->member('dewi', true);
        $this->addGame($member->player, ['win' => true], startedAt: now()->utc());

        $this->assertNull(app(Missions::class)->event($member));
        $this->assertSame(60, app(Missions::class)->panel($member)['daily']['missions'][0]['reward']);
        $this->actingAs($member, 'member')->get('/akun')->assertOk()->assertDontSee('Event minggu ini');
    }
}
